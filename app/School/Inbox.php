<?php

namespace App\School;

use App\Models\Account;
use App\Models\Announcement;
use App\Models\Enrollment;
use App\Models\GuardianLink;
use App\Models\Notification;
use App\Models\TeachingAssignment;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class Inbox
{
    public static function read(Account $account, string $kind, string $id): bool
    {
        if ($kind === 'notification') {
            $visible = self::alerts($account)->where('notification_id', $id);
            if (! $visible->exists()) {
                return false;
            }
            $visible->whereNull('read_at')->update(['read_at' => now()]);

            return true;
        }

        $visible = Announcement::query()
            ->where('announcement_id', $id)
            ->where('published', 1)
            ->whereIn('audience', self::audiences($account))
            ->exists();
        if (! $visible) {
            return false;
        }
        self::rememberAnnouncement($account->account_id, $id);

        return true;
    }

    public static function readAll(Account $account): void
    {
        self::alerts($account)->whereNull('read_at')->update(['read_at' => now()]);

        $ids = Announcement::query()
            ->where('published', 1)
            ->whereIn('audience', self::audiences($account))
            ->pluck('announcement_id');
        foreach ($ids as $id) {
            self::rememberAnnouncement($account->account_id, $id);
        }
    }

    /**
     * Latest unread announcements for this account's audience, then unread alerts.
     *
     * @return list<array{id: string, kind: string, title: string, body: string, when: string, icon: string, tone: string, translate: bool}>
     */
    public static function for(Account $account): array
    {
        $readAnnouncements = self::readAnnouncements($account->account_id);
        $announcements = Announcement::query()
            ->where('published', 1)
            ->whereIn('audience', self::audiences($account))
            ->when($readAnnouncements !== [], fn ($query) => $query->whereNotIn('announcement_id', $readAnnouncements))
            ->orderByDesc('published_at')
            ->limit(8)
            ->get(['announcement_id', 'title', 'body', 'published_at']);

        $alerts = self::alerts($account)
            ->whereNull('read_at')
            ->orderByDesc('created_at')
            ->limit(8)
            ->get(['notification_id', 'notification_type', 'created_at']);

        $items = [];
        foreach ($announcements as $row) {
            $items[] = [
                'id' => $row->announcement_id,
                'kind' => 'announcement',
                'title' => $row->title,
                'body' => Str::limit(trim((string) preg_replace('/\s+/', ' ', (string) $row->body)), 120),
                'when' => self::when($row->published_at),
                'sort' => (string) $row->published_at,
                'icon' => 'bxs-megaphone',
                'tone' => 'primary',
                'translate' => false,
            ];
        }
        foreach ($alerts as $row) {
            $items[] = [
                'id' => $row->notification_id,
                'kind' => 'notification',
                'title' => match ($row->notification_type) {
                    'absence' => 'Absent',
                    'lateness' => 'Late',
                    default => 'Notice',
                },
                'body' => '',
                'when' => self::when($row->created_at),
                'sort' => (string) $row->created_at,
                'icon' => 'bx-bell',
                'tone' => 'warning',
                'translate' => true,
            ];
        }

        usort($items, fn (array $left, array $right) => strcmp($right['sort'], $left['sort']));

        return array_map(function (array $item) {
            unset($item['sort']);

            return $item;
        }, array_slice($items, 0, 8));
    }

    public static function alerts(Account $account)
    {
        $studentIds = self::guardianStudentIds($account);

        return Notification::query()
            ->where('account_id', $account->account_id)
            ->where('superseded', 0)
            ->where(function ($query) use ($studentIds) {
                $query->where('notification_type', 'general')
                    ->orWhereHas('attendance', fn ($attendance) => $attendance->whereIn('student_id', $studentIds));
            });
    }

    /**
     * @return list<string>
     */
    private static function guardianStudentIds(Account $account)
    {
        $guardianIds = $account->profiles->where('profile_kind', 'parent_guardian')->pluck('profile_id');
        if ($guardianIds->isEmpty()) {
            return collect();
        }

        return GuardianLink::query()
            ->where('active', 1)
            ->whereIn('guardian_profile_id', $guardianIds)
            ->pluck('student_profile_id');
    }

    /**
     * @return list<string>
     */
    private static function audiences(Account $account): array
    {
        $keys = ['school'];
        $roles = $account->roles->pluck('role_name');
        if ($roles->contains('Teacher')) {
            $keys[] = 'teachers';
        }
        if ($roles->contains('Student')) {
            $keys[] = 'students';
        }
        if ($roles->contains('Parent/Guardian')) {
            $keys[] = 'guardians';
        }
        if ($roles->intersect(['Teacher', 'School Principal', 'Administrative Staff', 'Financial Staff', 'Digital Library Manager'])->isNotEmpty()) {
            $keys[] = 'staff';
        }

        $classIds = collect();
        $studentIds = $account->profiles->where('profile_kind', 'student')->pluck('profile_id');
        if ($studentIds->isNotEmpty()) {
            $classIds = $classIds->merge(
                Enrollment::query()->where('status', 'active')->whereIn('student_id', $studentIds)->pluck('class_id')
            );
        }
        $teacherIds = $account->profiles->where('profile_kind', 'teacher')->pluck('profile_id');
        if ($teacherIds->isNotEmpty()) {
            $classIds = $classIds->merge(
                TeachingAssignment::query()->whereIn('teacher_id', $teacherIds)->pluck('class_id')
            );
        }
        $guardianIds = $account->profiles->where('profile_kind', 'parent_guardian')->pluck('profile_id');
        if ($guardianIds->isNotEmpty()) {
            $linkedStudents = GuardianLink::query()
                ->where('active', 1)
                ->whereIn('guardian_profile_id', $guardianIds)
                ->pluck('student_profile_id');
            if ($linkedStudents->isNotEmpty()) {
                $classIds = $classIds->merge(
                    Enrollment::query()->where('status', 'active')->whereIn('student_id', $linkedStudents)->pluck('class_id')
                );
            }
        }
        foreach ($classIds->unique()->filter() as $classId) {
            $keys[] = 'class:'.$classId;
        }

        return $keys;
    }

    private static function cacheKey(string $accountId): string
    {
        return 'sms.inbox.'.$accountId;
    }

    /**
     * @return list<string>
     */
    private static function readAnnouncements(string $accountId): array
    {
        $ids = Cache::store('file')->get(self::cacheKey($accountId), []);

        return is_array($ids) ? array_values($ids) : [];
    }

    private static function rememberAnnouncement(string $accountId, string $id): void
    {
        $ids = self::readAnnouncements($accountId);
        if (! in_array($id, $ids, true)) {
            $ids[] = $id;
            Cache::store('file')->forever(self::cacheKey($accountId), $ids);
        }
    }

    private static function when(mixed $value): string
    {
        return (string) \App\Helpers\Helpers::moment($value);
    }
}
