<?php

namespace App\School;

use App\Models\AssessmentWeightRule;
use App\Models\Grade;
use App\Models\SubjectCoefficient;

class Averages
{
    /**
     * @return array{rows: list<array{0: string, 1: string, 2: string}>, note: string}
     */
    public static function forStudent(string $studentId, bool $releasedOnly): array
    {
        $grades = Grade::query()
            ->with(['assessment.assignment.subject', 'assessment.assignment.schoolClass', 'release'])
            ->where('student_id', $studentId)
            ->get()
            ->filter(function (Grade $grade) use ($releasedOnly) {
                if ($grade->assessment === null || $grade->assessment->assignment === null) {
                    return false;
                }

                return ! $releasedOnly || $grade->release?->status === 'released';
            });

        $bySubject = [];
        foreach ($grades as $grade) {
            $subject = $grade->assessment->assignment->subject;
            $class = $grade->assessment->assignment->schoolClass;
            $key = $subject->subject_id;
            $bySubject[$key]['name'] = $subject->name;
            $bySubject[$key]['level'] = $class->education_level;
            $bySubject[$key]['grades'][] = $grade;
        }

        $rows = [];
        $overallWeighted = 0.0;
        $overallWeight = 0.0;
        $missing = false;

        foreach ($bySubject as $subjectId => $bucket) {
            $weighted = 0.0;
            $weightSum = 0.0;
            foreach ($bucket['grades'] as $grade) {
                $rule = AssessmentWeightRule::query()
                    ->where('subject_id', $subjectId)
                    ->where('education_level', $bucket['level'])
                    ->where('assessment_type', $grade->assessment->assessment_type)
                    ->where('effective_from', '<=', now()->toDateString())
                    ->orderByDesc('effective_from')
                    ->first();
                if ($rule === null) {
                    $missing = true;
                    $rows[] = [$bucket['name'], 'Subject average', 'No configured weight'];
                    continue 2;
                }
                $weighted += (float) $grade->value * (float) $rule->weight;
                $weightSum += (float) $rule->weight;
            }

            $average = $weightSum > 0 ? round($weighted / $weightSum, 2) : null;
            $rows[] = [$bucket['name'], 'Subject average', $average === null ? '—' : (string) $average];

            $coefficient = SubjectCoefficient::query()
                ->where('subject_id', $subjectId)
                ->where('education_level', $bucket['level'])
                ->where('effective_from', '<=', now()->toDateString())
                ->orderByDesc('effective_from')
                ->first();
            if ($coefficient === null || $average === null) {
                $missing = true;
                continue;
            }
            $overallWeighted += $average * (float) $coefficient->weight;
            $overallWeight += (float) $coefficient->weight;
        }

        if ($overallWeight > 0) {
            $rows[] = ['All subjects', 'Overall average', (string) round($overallWeighted / $overallWeight, 2)];
        }

        $note = config('sms.official_coefficients')
            ? 'Subject averages use the configured assessment weights. The overall average is the coefficient-weighted mean.'
            : 'Subject averages use the configured assessment weights. The overall average is the coefficient-weighted mean. These sample coefficients and weights are not school policy.';
        if ($missing) {
            $note .= ' A missing weight or coefficient is left blank.';
        }

        return ['rows' => $rows, 'note' => $note];
    }
}
