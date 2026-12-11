<?php

namespace App\Http\Controllers;

use App\Models\AttendanceRecord;
use App\Models\Enrollment;
use App\Models\Grade;
use App\Models\SchoolClass;
use App\Models\SchoolStaff;
use App\Models\StudentPayment;
use App\School\Auditor;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function show(Request $request): View
    {
        $forms = \App\School\Forms::for('reports');
        if (! $request->filled('type')) {
            return view('pages.show', [
                'title' => 'Reports',
                'lead' => 'Choose what to list, then the class and the dates.',
                'note' => 'Enrollment lists students in class. Released grades lists grades the school has released. Lesson attendance lists finalized attendance. Student payments lists recorded payments. Staff list lists employees.',
                'forms' => $forms,
            ]);
        }

        $report = $this->build($request);

        return view('pages.show', [
            'title' => $report['title'],
            'lead' => $report['lead'],
            'headers' => $report['headers'],
            'rows' => $report['rows'],
            'forms' => $forms,
            'stats' => $report['stats'],
            'exportUrl' => $this->canExport() ? route('reports.export', $request->query()) : null,
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $report = $this->build($request);
        $filename = $report['type'].'-'.$report['from'].'-'.$report['to'].'.csv';

        return response()->streamDownload(function () use ($report) {
            $out = fopen('php://output', 'w');
            fputcsv($out, [$report['header']]);
            fputcsv($out, $report['headers']);
            foreach ($report['rows'] as $row) {
                fputcsv($out, $row);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    /**
     * @return array{type: string, from: string, to: string, header: string, title: string, lead: string, headers: list<string>, rows: \Illuminate\Support\Collection, stats: list<array<string, mixed>>}
     */
    private function build(Request $request): array
    {
        $allowed = self::allowedReportTypes();
        $type = $request->string('type')->toString();
        if (! array_key_exists($type, $allowed)) {
            throw ValidationException::withMessages(['form' => 'That report is not available for this role.']);
        }
        $from = $request->string('from')->toString() ?: now()->startOfMonth()->toDateString();
        $to = $request->string('to')->toString() ?: now()->endOfMonth()->toDateString();
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $from) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $to) || $from > $to) {
            throw ValidationException::withMessages(['form' => 'The end date is before the start date.']);
        }
        $classId = $request->string('class_id')->toString();
        if ($classId !== '' && ! SchoolClass::query()->where('class_id', $classId)->exists()) {
            throw ValidationException::withMessages(['form' => 'That class is not in the school.']);
        }
        $usesClass = ! in_array($type, ['finance', 'staff'], true);
        $scope = __('Whole school');
        if ($usesClass && $classId !== '') {
            $class = SchoolClass::query()->with('year:year_id,label')->find($classId);
            if ($class !== null) {
                $scope = $class->class_name.' · '.$class->year->label;
            }
        }

        $rows = match ($type) {
            'academic' => Grade::query()->with(['student.profile.person', 'assessment', 'release'])
                ->whereHas('release', fn ($query) => $query->where('status', 'released')->whereBetween('released_at', [$from.' 00:00:00', $to.' 23:59:59']))
                ->when($classId !== '', fn ($query) => $query->whereHas('assessment.assignment', fn ($inner) => $inner->where('class_id', $classId)))
                ->get()->map(fn (Grade $row) => [
                    $row->student->profile->person->preferred_name,
                    $row->assessment->name,
                    $row->value,
                    'Released',
                ]),
            'attendance' => AttendanceRecord::query()->with(['student.profile.person', 'lesson.assignment'])
                ->where('validation_state', 'finalized')
                ->whereBetween('lesson_start_snapshot', [$from.' 00:00:00', $to.' 23:59:59'])
                ->when($classId !== '', fn ($query) => $query->whereHas('lesson.assignment', fn ($inner) => $inner->where('class_id', $classId)))
                ->get()->map(fn (AttendanceRecord $row) => [
                    $row->student->profile->person->preferred_name,
                    substr(str_replace('T', ' ', (string) $row->lesson_start_snapshot), 0, 16),
                    ucfirst($row->status),
                ]),
            'finance' => StudentPayment::query()->with(['student.profile.person', 'fee'])
                ->whereBetween('occurred_at', [$from, $to])
                ->get()->map(fn (StudentPayment $row) => [
                    $row->student->profile->person->preferred_name,
                    $row->fee->name,
                    $row->amount,
                    ucfirst(str_replace('_', ' ', (string) $row->method)),
                    $row->bank_reference ?? '—',
                ]),
            'staff' => SchoolStaff::query()->with('profile.person')
                ->get()->map(fn (SchoolStaff $row) => [
                    $row->profile->person->preferred_name,
                    $row->staff_number,
                    ucfirst(str_replace('_', ' ', (string) $row->profile->profile_kind)),
                    ucfirst((string) $row->employment_status),
                ]),
            'enrollment' => Enrollment::query()->with(['student.profile.person', 'schoolClass'])
                ->where('start_date', '<=', $to)
                ->where(fn ($query) => $query->whereNull('end_date')->orWhere('end_date', '>=', $from))
                ->when($classId !== '', fn ($query) => $query->where('class_id', $classId))
                ->get()->map(fn (Enrollment $row) => [
                    $row->student->profile->person->preferred_name,
                    $row->student->student_number,
                    $row->schoolClass->class_name,
                    ucfirst((string) $row->status),
                    $row->start_date,
                    $row->end_date ?? '—',
                ]),
        };

        $headers = match ($type) {
            'academic' => ['Student', 'Assessment', 'Grade / 20', 'State'],
            'attendance' => ['Student', 'When', 'Attendance'],
            'finance' => ['Student', 'Fee', 'Amount', 'Method', 'Bank reference'],
            'staff' => ['Name', 'Staff ID', 'Role', 'Employment'],
            'enrollment' => ['Student', 'Student ID', 'Class', 'Status', 'Started', 'Ended'],
        };
        $copy = match ($type) {
            'academic' => ['Released grades', 'Grades the school has released in the selected dates. Draft grades are excluded.'],
            'attendance' => ['Lesson attendance', 'Finalized lesson attendance in the selected dates. Drafts are excluded.'],
            'finance' => ['Student payments', 'Student payments recorded in the selected dates. The class filter is not used.'],
            'staff' => ['Staff list', 'Every staff record. The dates and the class filter are not used.'],
            'enrollment' => ['Enrollment — students in class', 'Students enrolled during the selected dates.'],
        };
        $stats = [
            ['label' => 'Rows', 'value' => $rows->count(), 'icon' => 'bx-list-ul', 'tone' => 'primary'],
            ['label' => 'Scope', 'value' => $scope, 'icon' => 'bx-buildings', 'tone' => 'info'],
        ];
        if ($type !== 'staff') {
            $stats[] = ['label' => 'From', 'value' => $from, 'icon' => 'bx-calendar', 'tone' => 'secondary'];
            $stats[] = ['label' => 'To', 'value' => $to, 'icon' => 'bx-calendar-check', 'tone' => 'warning'];
        }

        return [
            'type' => $type,
            'from' => $from,
            'to' => $to,
            'header' => $copy[0].' · '.$scope.($type === 'staff' ? '' : ' · '.$from.' to '.$to),
            'title' => $copy[0],
            'lead' => $copy[1],
            'headers' => $headers,
            'rows' => $rows,
            'stats' => $stats,
        ];
    }

    public static function allowedReportTypes(): array
    {
        $roles = Auditor::account()->roles->pluck('role_name');
        $types = [];
        if ($roles->intersect(['School Principal', 'Administrative Staff'])->isNotEmpty()) {
            $types['enrollment'] = 'Enrollment — students in class';
            $types['academic'] = 'Released grades';
            $types['attendance'] = 'Lesson attendance';
            $types['staff'] = 'Staff list';
        }
        if ($roles->intersect(['School Principal', 'Financial Staff'])->isNotEmpty()) {
            $types['finance'] = 'Student payments';
        }

        return $types;
    }

    private function canExport(): bool
    {
        $roleIds = \App\School\Auditor::account()->roles->pluck('role_id');

        return \Illuminate\Support\Facades\DB::table('role_permission')
            ->join('permission', 'permission.permission_id', '=', 'role_permission.permission_id')
            ->whereIn('role_permission.role_id', $roleIds)
            ->where('permission.action_code', 'report.export')
            ->exists();
    }
}
