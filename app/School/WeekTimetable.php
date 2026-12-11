<?php

namespace App\School;

use App\Models\ScheduledLesson;
use Illuminate\Support\Carbon;

class WeekTimetable
{
    /**
     * One weekly grid for the whole year. Repeated weeks collapse into the same day and hour.
     *
     * @param  iterable<ScheduledLesson>  $lessons
     * @return array{days: list<string>, hours: list<array{time: string, break: bool}>, cells: array<string, array<string, list<array{text: string, state: ?string, bind: array<string, mixed>}>>>}
     */
    public static function make(iterable $lessons, bool $withClass, bool $withTeacher, bool $withState): array
    {
        $days = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday'];
        $hours = ['08:00', '09:00', '10:00', '11:00', '12:00', '13:00', '14:00', '15:00', '16:00'];
        $grouped = [];

        foreach ($lessons as $lesson) {
            $start = Carbon::parse($lesson->starts_at);
            if ($start->dayOfWeek > 4 || $start->hour < 8 || $start->hour > 16 || $start->hour === 12) {
                continue;
            }
            $day = $days[$start->dayOfWeek];
            $time = $start->format('H:00');
            $key = $lesson->assignment_id;
            $slot = $grouped[$day][$time][$key] ?? null;
            if ($slot === null) {
                $grouped[$day][$time][$key] = [
                    'lesson' => $lesson,
                    'published' => (bool) $lesson->published,
                ];
                continue;
            }
            $slot['published'] = $slot['published'] && (bool) $lesson->published;
            if (! $lesson->published) {
                $slot['lesson'] = $lesson;
            }
            $grouped[$day][$time][$key] = $slot;
        }

        $cells = [];
        foreach ($grouped as $day => $times) {
            foreach ($times as $time => $slots) {
                $entries = [];
                foreach ($slots as $slot) {
                    $lesson = $slot['lesson'];
                    $assignment = $lesson->assignment;
                    $parts = [];
                    if ($withClass) {
                        $parts[] = $assignment->schoolClass->class_name;
                    }
                    $parts[] = $assignment->subject->name;
                    if ($withTeacher) {
                        $parts[] = $assignment->teacher->staff->profile->person->preferred_name;
                    }
                    $entries[] = [
                        'text' => implode(' · ', $parts),
                        'state' => $withState ? ($slot['published'] ? 'Published' : 'Draft') : null,
                        'bind' => $withState ? self::bind($lesson) : [],
                    ];
                }
                usort($entries, fn (array $left, array $right) => strcmp($left['text'], $right['text']));
                $cells[$day][$time] = $entries;
            }
        }

        return [
            'days' => $days,
            'hours' => array_map(fn (string $time) => ['time' => $time, 'break' => $time === '12:00'], $hours),
            'cells' => $cells,
        ];
    }

    /**
     * @param  array{cells?: array<string, array<string, list<array{bind?: array<string, mixed>}>>>}  $timetable
     * @return list<array{bind: array<string, mixed>}>
     */
    public static function binds(array $timetable): array
    {
        $rows = [];
        foreach ($timetable['cells'] ?? [] as $times) {
            foreach ($times as $entries) {
                foreach ($entries as $entry) {
                    if (! empty($entry['bind'])) {
                        $rows[] = ['bind' => $entry['bind']];
                    }
                }
            }
        }

        return $rows;
    }

    /**
     * @return array<string, mixed>
     */
    private static function bind(ScheduledLesson $lesson): array
    {
        $bind = [
            'lesson_id' => $lesson->lesson_id,
            'summary' => $lesson->assignment->schoolClass->class_name.' · '.$lesson->assignment->subject->name,
            'starts_at' => str_replace(' ', 'T', substr((string) $lesson->starts_at, 0, 16)),
            'ends_at' => str_replace(' ', 'T', substr((string) $lesson->ends_at, 0, 16)),
        ];
        if (! $lesson->published) {
            $bind['draft_lesson_id'] = $lesson->lesson_id;
        }

        return $bind;
    }
}
