<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Volume data for the current year, on top of the staff accounts.
 * Students sign in as s201@example.test through s310@example.test with Student-2026.
 * Class guardians sign in as parent.1am1@example.test (and 2am1, 2am2, 3am1, 4am1) with Parent-2026.
 * Samira B. is linked to the first four students in 1AM1. Amina S. is linked to the first four in 2AM1.
 */
class SchoolVolumeSeeder extends Seeder
{
    private const YEAR = '60000000-0000-4000-8000-000000000002';

    private const STUDENT_ROLE = '40000000-0000-4000-8000-000000000006';

    private const GUARDIAN_ROLE = '40000000-0000-4000-8000-000000000007';

    private const PRINCIPAL_ACCOUNT = '20000000-0000-4000-8000-000000000002';

    private const SAMIRA = '30000000-0000-4000-8000-00000000000b';

    private const AMINA_GUARDIAN = '30000000-0000-4000-8000-000000000017';

    public function run(): void
    {
        $marker = $this->id('a1500000', 1);
        if (DB::table('school_class')->where('class_id', $marker)->where('class_name', '1AM1')->exists()) {
            return;
        }
        if (DB::table('school_class')->where('class_id', $marker)->where('class_name', '1A')->exists()) {
            DB::transaction(fn () => $this->renameVolume());

            return;
        }

        $password = Hash::make('Student-2026');
        $guardianPassword = Hash::make('Parent-2026');

        DB::transaction(function () use ($password, $guardianPassword) {
            $this->levels();
            $classes = $this->classes();
            $students = $this->students($classes, $password);
            $this->enroll($students);
            $assignments = $this->assignments($classes);
            $lessons = $this->lessons($assignments);
            $this->attendance($students, $lessons, $assignments);
            $this->grades($students, $assignments);
            $this->learning($students, $assignments);
            $this->quizzes($students, $assignments);
            $this->guardians($students, $classes, $guardianPassword);
        });
    }

    private function levels(): void
    {
        $subjects = [
            '62000000-0000-4000-8000-000000000001',
            '62000000-0000-4000-8000-000000000002',
            '62000000-0000-4000-8000-000000000003',
        ];
        $coefficients = [];
        $weights = [];
        $n = 1;
        foreach (['1AM', '2AM', '3AM', '4AM'] as $level) {
            foreach ($subjects as $subject) {
                $coefficients[] = [
                    'coefficient_id' => $this->id('a2b00000', $n),
                    'education_level' => $level,
                    'subject_id' => $subject,
                    'weight' => $subject === $subjects[0] ? 3 : 2,
                    'effective_from' => '2026-09-01',
                ];
                foreach (['exam' => 2, 'test' => 1, 'continuous' => 1] as $type => $weight) {
                    $weights[] = [
                        'rule_id' => $this->id('a2c00000', count($weights) + 1),
                        'education_level' => $level,
                        'subject_id' => $subject,
                        'assessment_type' => $type,
                        'weight' => $weight,
                        'effective_from' => '2026-09-01',
                    ];
                }
                $n++;
            }
        }
        $this->insert('subject_coefficient', $coefficients);
        $this->insert('assessment_weight_rule', $weights);
    }

    private function classes(): array
    {
        $plan = [
            ['1AM1', '1AM'],
            ['2AM1', '2AM'],
            ['2AM2', '2AM'],
            ['3AM1', '3AM'],
            ['4AM1', '4AM'],
        ];
        $classes = [];
        foreach ($plan as $index => [$name, $level]) {
            $classes[] = [
                'class_id' => $this->id('a1500000', $index + 1),
                'academic_year_id' => self::YEAR,
                'education_level' => $level,
                'class_name' => $name,
            ];
        }
        $this->insert('school_class', $classes);

        return $classes;
    }

    private function students(array $classes, string $password): array
    {
        $first = ['Yanis', 'Sara', 'Adam', 'Nora', 'Omar', 'Ines', 'Rayan', 'Nour', 'Anis', 'Yasmine', 'Mehdi', 'Amira', 'Karim', 'Hana', 'Bilal', 'Rim', 'Tarek', 'Salma', 'Idris', 'Meriem', 'Walid', 'Farah'];
        $letter = ['A.', 'B.', 'C.', 'D.', 'E.'];
        $people = [];
        $accounts = [];
        $profiles = [];
        $students = [];
        $roles = [];
        $rows = [];
        $number = 201;
        foreach ($classes as $classIndex => $class) {
            foreach ($first as $nameIndex => $given) {
                $n = ($classIndex * 22) + $nameIndex + 1;
                $person = $this->id('a1100000', $n);
                $account = $this->id('a1200000', $n);
                $profile = $this->id('a1300000', $n);
                $people[] = ['person_id' => $person, 'preferred_name' => $given.' '.$letter[$classIndex]];
                $accounts[] = [
                    'account_id' => $account,
                    'person_id' => $person,
                    'login_name' => 's'.$number.'@example.test',
                    'credential_reference' => $password,
                    'account_status' => 'active',
                ];
                $profiles[] = [
                    'profile_id' => $profile,
                    'person_id' => $person,
                    'account_id' => $account,
                    'profile_kind' => 'student',
                    'profile_status' => 'active',
                ];
                $students[] = [
                    'profile_id' => $profile,
                    'student_number' => 'S-'.$number,
                    'student_status' => 'active',
                ];
                $roles[] = [
                    'user_role_id' => $this->id('a1400000', $n),
                    'account_id' => $account,
                    'role_id' => self::STUDENT_ROLE,
                    'assigned_at' => '2026-09-01 08:00:00',
                ];
                $rows[] = [
                    'n' => $n,
                    'profile_id' => $profile,
                    'class_index' => $classIndex,
                    'class_id' => $class['class_id'],
                    'name_index' => $nameIndex,
                ];
                $number++;
            }
        }
        $this->insert('person', $people);
        $this->insert('account', $accounts);
        $this->insert('user_profile', $profiles);
        $this->insert('student', $students);
        $this->insert('user_role', $roles);

        return $rows;
    }

    private function enroll(array $students): void
    {
        $rows = [];
        foreach ($students as $student) {
            $rows[] = [
                'enrollment_id' => $this->id('a1600000', $student['n']),
                'student_id' => $student['profile_id'],
                'class_id' => $student['class_id'],
                'academic_year_id' => self::YEAR,
                'status' => 'active',
                'start_date' => '2026-09-06',
                'end_date' => null,
            ];
        }
        $this->insert('enrollment', $rows);
    }

    private function assignments(array $classes): array
    {
        $subjects = [
            ['62000000-0000-4000-8000-000000000001', '30000000-0000-4000-8000-000000000005', '20000000-0000-4000-8000-000000000005', 'Mathematics', 0],
            ['62000000-0000-4000-8000-000000000002', '30000000-0000-4000-8000-000000000006', '20000000-0000-4000-8000-000000000006', 'Science', 1],
            ['62000000-0000-4000-8000-000000000003', '30000000-0000-4000-8000-000000000007', '20000000-0000-4000-8000-000000000007', 'Arabic', 2],
        ];
        $rows = [];
        $map = [];
        $n = 1;
        foreach ($classes as $classIndex => $class) {
            foreach ($subjects as [$subject, $teacher, $account, $label, $day]) {
                $id = $this->id('a1700000', $n);
                $rows[] = [
                    'assignment_id' => $id,
                    'teacher_id' => $teacher,
                    'subject_id' => $subject,
                    'class_id' => $class['class_id'],
                    'academic_year_id' => self::YEAR,
                ];
                $map[] = [
                    'id' => $id,
                    'class_index' => $classIndex,
                    'class_name' => $class['class_name'],
                    'level' => $class['education_level'],
                    'subject' => $label,
                    'teacher_account' => $account,
                    'day' => $day,
                    'n' => $n,
                ];
                $n++;
            }
        }
        $this->insert('teaching_assignment', $rows);

        return $map;
    }

    private function lessons(array $assignments): array
    {
        $weeks = ['2026-10-05', '2026-10-12', '2026-10-19', '2027-01-11'];
        $slots = ['08:00:00', '09:00:00', '10:00:00', '11:00:00', '13:00:00'];
        $rows = [];
        $map = [];
        $n = 1;
        foreach ($weeks as $weekIndex => $monday) {
            foreach ($assignments as $assignment) {
                $day = date('Y-m-d', strtotime($monday.' +'.$assignment['day'].' day'));
                $start = $day.' '.$slots[$assignment['class_index']];
                $end = date('Y-m-d H:i:s', strtotime($start.' +1 hour'));
                $id = $this->id('a1800000', $n);
                $rows[] = [
                    'lesson_id' => $id,
                    'assignment_id' => $assignment['id'],
                    'starts_at' => $start,
                    'ends_at' => $end,
                    'published' => 1,
                    'revision' => 1,
                ];
                $map[] = [
                    'id' => $id,
                    'assignment_n' => $assignment['n'],
                    'class_index' => $assignment['class_index'],
                    'starts_at' => $start,
                    'teacher_account' => $assignment['teacher_account'],
                    'past' => $weekIndex < 3,
                ];
                $n++;
            }
        }
        $this->insert('scheduled_lesson', $rows);

        return $map;
    }

    private function attendance(array $students, array $lessons, array $assignments): void
    {
        $byClass = [];
        foreach ($students as $student) {
            $byClass[$student['class_index']][] = $student;
        }
        $teacherByAssignment = [];
        foreach ($assignments as $assignment) {
            $teacherByAssignment[$assignment['n']] = $assignment['teacher_account'];
        }
        $rows = [];
        $n = 1;
        foreach ($lessons as $lesson) {
            if (! $lesson['past']) {
                continue;
            }
            foreach ($byClass[$lesson['class_index']] as $student) {
                $status = 'present';
                $arrival = $lesson['starts_at'];
                if ($student['name_index'] % 11 === 0) {
                    $status = 'late';
                    $arrival = date('Y-m-d H:i:s', strtotime($lesson['starts_at'].' +5 minutes'));
                } elseif ($student['name_index'] % 7 === 0) {
                    $status = 'absent';
                    $arrival = null;
                }
                $rows[] = [
                    'record_id' => $this->id('a1900000', $n),
                    'student_id' => $student['profile_id'],
                    'scheduled_lesson_id' => $lesson['id'],
                    'status' => $status,
                    'validation_state' => 'finalized',
                    'classroom_arrival' => $arrival,
                    'lesson_start_snapshot' => $lesson['starts_at'],
                    'validated_by_account_id' => $teacherByAssignment[$lesson['assignment_n']],
                    'validated_at' => date('Y-m-d H:i:s', strtotime($lesson['starts_at'].' +50 minutes')),
                    'finalized_at' => date('Y-m-d H:i:s', strtotime($lesson['starts_at'].' +50 minutes')),
                ];
                $n++;
            }
        }
        $this->insert('attendance_record', $rows);
    }

    private function grades(array $students, array $assignments): void
    {
        $release = $this->id('a1c00000', 1);
        $this->insert('academic_result_release', [[
            'release_id' => $release,
            'verified_by_account_id' => self::PRINCIPAL_ACCOUNT,
            'verified_at' => '2026-10-25 10:00:00',
            'released_by_account_id' => self::PRINCIPAL_ACCOUNT,
            'released_at' => '2026-10-26 10:00:00',
            'status' => 'released',
        ]]);

        $assessments = [];
        $grades = [];
        $gradeN = 1;
        foreach ($assignments as $assignment) {
            $type = $assignment['subject'] === 'Mathematics' ? 'exam' : ($assignment['subject'] === 'Science' ? 'test' : 'continuous');
            $assessment = $this->id('a1a00000', $assignment['n']);
            $assessments[] = [
                'assessment_id' => $assessment,
                'teaching_assignment_id' => $assignment['id'],
                'assessment_type' => $type,
                'name' => $assignment['class_name'].' '.$assignment['subject'],
            ];
            foreach ($students as $student) {
                if ($student['class_index'] !== $assignment['class_index']) {
                    continue;
                }
                $grades[] = [
                    'grade_id' => $this->id('a1b00000', $gradeN),
                    'student_id' => $student['profile_id'],
                    'assessment_id' => $assessment,
                    'value' => 10 + ($student['name_index'] % 11),
                    'recorded_by_account_id' => $assignment['teacher_account'],
                    'release_id' => $assignment['subject'] === 'Mathematics' ? $release : null,
                ];
                $gradeN++;
            }
        }
        $this->insert('assessment', $assessments);
        $this->insert('grade', $grades);
    }

    private function learning(array $students, array $assignments): void
    {
        $contents = [];
        $homeworks = [];
        $submissions = [];
        $submissionN = 1;
        foreach ($assignments as $assignment) {
            if ($assignment['subject'] !== 'Mathematics') {
                continue;
            }
            $contents[] = [
                'content_id' => $this->id('a1d00000', $assignment['n']),
                'teaching_assignment_id' => $assignment['id'],
                'title' => $assignment['class_name'].' place value',
                'published' => 1,
            ];
            $homework = $this->id('a1e00000', $assignment['n']);
            $homeworks[] = [
                'assignment_id' => $homework,
                'teaching_assignment_id' => $assignment['id'],
                'title' => $assignment['class_name'].' homework',
                'deadline' => '2026-10-30 18:00:00',
                'published' => 1,
            ];
            foreach ($students as $student) {
                if ($student['class_index'] !== $assignment['class_index'] || $student['name_index'] > 3) {
                    continue;
                }
                $submissions[] = [
                    'submission_id' => $this->id('a1f00000', $submissionN),
                    'assignment_id' => $homework,
                    'student_id' => $student['profile_id'],
                    'submitted_at' => '2026-10-28 16:00:00',
                    'feedback' => $student['name_index'] === 0 ? 'Clear working.' : null,
                ];
                $submissionN++;
            }
        }
        $this->insert('lesson_content', $contents);
        $this->insert('assignment', $homeworks);
        $this->insert('student_submission', $submissions);
    }

    private function quizzes(array $students, array $assignments): void
    {
        $quizzes = [];
        $questions = [];
        $options = [];
        $published = [];
        $questionN = 1;
        $optionN = 1;
        $bank = [
            ['Which number is even?', '3', '4', 'b'],
            ['What is 10 - 4?', '6', '5', 'a'],
            ['Which fraction equals 1/2?', '1/3', '2/4', 'b'],
            ['What is 3 × 3?', '6', '9', 'b'],
        ];
        $review = [
            ['Which number is odd?', '8', '7', 'b'],
            ['What is 5 + 5?', '10', '11', 'a'],
            ['Which fraction equals 1/4?', '2/8', '1/3', 'a'],
        ];
        foreach ($assignments as $assignment) {
            if ($assignment['subject'] !== 'Mathematics') {
                continue;
            }
            $manual = $this->id('a2100000', $assignment['n']);
            $draft = $this->id('a2100000', $assignment['n'] + 100);
            $quizzes[] = [
                'quiz_id' => $manual,
                'teaching_assignment_id' => $assignment['id'],
                'title' => $assignment['class_name'].' numbers quiz',
                'origin' => 'manual',
                'lifecycle_state' => 'draft',
                'question_count' => 0,
            ];
            $quizzes[] = [
                'quiz_id' => $draft,
                'teaching_assignment_id' => $assignment['id'],
                'title' => $assignment['class_name'].' numbers review',
                'origin' => 'ai_draft',
                'lifecycle_state' => 'unreviewed',
                'question_count' => 0,
            ];
            $published[$manual] = $assignment;
            foreach ([$manual => $bank, $draft => $review] as $quizId => $prompts) {
                foreach ($prompts as $index => [$prompt, $a, $b, $correct]) {
                    $question = $this->id('a2200000', $questionN);
                    $questions[] = [
                        'question_id' => $question,
                        'quiz_id' => $quizId,
                        'question_no' => $index + 1,
                        'prompt' => $assignment['class_name'].': '.$prompt,
                    ];
                    $options[] = [
                        'option_id' => $this->id('a2300000', $optionN),
                        'question_id' => $question,
                        'label' => $a,
                        'is_correct' => $correct === 'a' ? 1 : 0,
                    ];
                    $optionN++;
                    $options[] = [
                        'option_id' => $this->id('a2300000', $optionN),
                        'question_id' => $question,
                        'label' => $b,
                        'is_correct' => $correct === 'b' ? 1 : 0,
                    ];
                    $optionN++;
                    $questionN++;
                }
            }
        }
        $this->insert('quiz', $quizzes);
        $this->insert('quiz_question', $questions);
        $this->insert('quiz_option', $options);
        foreach (array_keys($published) as $quizId) {
            DB::table('quiz')->where('quiz_id', $quizId)->update(['lifecycle_state' => 'published']);
        }
        $this->attempts($students, $published);
    }

    private function attempts(array $students, array $published): void
    {
        $attempts = [];
        $responses = [];
        $results = [];
        $attemptN = 1;
        $resultN = 1;
        foreach ($published as $quizId => $assignment) {
            $questions = DB::table('quiz_question')->where('quiz_id', $quizId)->orderBy('question_no')->get();
            foreach ($students as $student) {
                if ($student['class_index'] !== $assignment['class_index'] || $student['name_index'] > 2) {
                    continue;
                }
                $attempt = $this->id('a2400000', $attemptN);
                $attempts[] = [
                    'attempt_id' => $attempt,
                    'quiz_id' => $quizId,
                    'student_id' => $student['profile_id'],
                    'submitted_at' => '2026-10-20 15:00:00',
                ];
                $correct = 0;
                foreach ($questions as $offset => $question) {
                    $options = DB::table('quiz_option')->where('question_id', $question->question_id)->orderBy('is_correct')->get();
                    $pick = ($offset === 3 && $student['name_index'] % 3 === 0) ? $options[0] : $options[1];
                    if ((int) $pick->is_correct === 1) {
                        $correct++;
                    }
                    $responses[] = [
                        'attempt_id' => $attempt,
                        'question_id' => $question->question_id,
                        'option_id' => $pick->option_id,
                    ];
                }
                $results[] = [
                    'result_id' => $this->id('a2600000', $resultN),
                    'attempt_id' => $attempt,
                    'score' => $correct * 5,
                    'released' => $student['name_index'] === 0 ? 1 : 0,
                ];
                $attemptN++;
                $resultN++;
            }
        }
        $this->insert('quiz_attempt', $attempts);
        $this->insert('quiz_response', $responses);
        $this->insert('quiz_result', $results);
    }

    private function guardians(array $students, array $classes, string $password): void
    {
        $people = [];
        $accounts = [];
        $profiles = [];
        $guardians = [];
        $roles = [];
        $links = [];
        $linkN = 1;
        foreach ($classes as $classIndex => $class) {
            $n = $classIndex + 1;
            $person = $this->id('a2700000', $n);
            $account = $this->id('a2800000', $n);
            $profile = $this->id('a2900000', $n);
            $slug = strtolower($class['class_name']);
            $people[] = ['person_id' => $person, 'preferred_name' => 'Parent '.$class['class_name']];
            $accounts[] = [
                'account_id' => $account,
                'person_id' => $person,
                'login_name' => 'parent.'.$slug.'@example.test',
                'credential_reference' => $password,
                'account_status' => 'active',
            ];
            $profiles[] = [
                'profile_id' => $profile,
                'person_id' => $person,
                'account_id' => $account,
                'profile_kind' => 'parent_guardian',
                'profile_status' => 'active',
            ];
            $guardians[] = ['profile_id' => $profile];
            $roles[] = [
                'user_role_id' => $this->id('a2a00000', $n),
                'account_id' => $account,
                'role_id' => self::GUARDIAN_ROLE,
                'assigned_at' => '2026-09-06 08:00:00',
            ];
            foreach ($students as $student) {
                if ($student['class_index'] !== $classIndex || $student['name_index'] > 3) {
                    continue;
                }
                $links[] = [
                    'link_id' => $this->id('a2d00000', $linkN),
                    'guardian_profile_id' => $profile,
                    'student_profile_id' => $student['profile_id'],
                    'verification_evidence_ref' => 'register:'.$class['class_name'],
                    'verified_by_account_id' => self::PRINCIPAL_ACCOUNT,
                    'verified_at' => '2026-09-06 09:00:00',
                    'active' => 1,
                    'revoked_at' => null,
                ];
                $linkN++;
            }
        }
        foreach ([self::SAMIRA => 0, self::AMINA_GUARDIAN => 1] as $guardian => $classIndex) {
            foreach ($students as $student) {
                if ($student['class_index'] !== $classIndex || $student['name_index'] > 3) {
                    continue;
                }
                $links[] = [
                    'link_id' => $this->id('a2d00000', $linkN),
                    'guardian_profile_id' => $guardian,
                    'student_profile_id' => $student['profile_id'],
                    'verification_evidence_ref' => 'register:'.$classes[$classIndex]['class_name'],
                    'verified_by_account_id' => self::PRINCIPAL_ACCOUNT,
                    'verified_at' => '2026-09-06 09:00:00',
                    'active' => 1,
                    'revoked_at' => null,
                ];
                $linkN++;
            }
        }
        $this->insert('person', $people);
        $this->insert('account', $accounts);
        $this->insert('user_profile', $profiles);
        $this->insert('parent_guardian', $guardians);
        $this->insert('user_role', $roles);
        $this->insert('guardian_link', $links);
    }

    private function renameVolume(): void
    {
        $plan = [
            1 => ['1AM1', '1AM'],
            2 => ['2AM1', '2AM'],
            3 => ['2AM2', '2AM'],
            4 => ['3AM1', '3AM'],
            5 => ['4AM1', '4AM'],
        ];
        foreach ($plan as $n => [$name, $level]) {
            DB::table('school_class')->where('class_id', $this->id('a1500000', $n))->update([
                'class_name' => $name,
                'education_level' => $level,
            ]);
        }

        DB::table('subject_coefficient')->where('coefficient_id', 'like', 'a2b00000%')->delete();
        DB::table('assessment_weight_rule')->where('rule_id', 'like', 'a2c00000%')->delete();
        $this->levels();

        $titled = [
            ['assessment', 'assessment_id', 'a1a00000%', 'name'],
            ['lesson_content', 'content_id', 'a1d00000%', 'title'],
            ['assignment', 'assignment_id', 'a1e00000%', 'title'],
            ['quiz', 'quiz_id', 'a2100000%', 'title'],
            ['quiz_question', 'question_id', 'a2200000%', 'prompt'],
        ];
        foreach ($titled as [$table, $key, $prefix, $column]) {
            DB::table($table)->where($key, 'like', $prefix)->orderBy($key)->get()->each(function ($row) use ($table, $key, $column) {
                $next = $this->retitle($row->{$column});
                if ($next !== $row->{$column}) {
                    DB::table($table)->where($key, $row->{$key})->update([$column => $next]);
                }
            });
        }

        DB::table('person')->where('person_id', 'like', 'a2700000%')->orderBy('person_id')->get()->each(function ($row) {
            DB::table('person')->where('person_id', $row->person_id)->update([
                'preferred_name' => $this->retitle($row->preferred_name),
            ]);
        });
        DB::table('account')->where('account_id', 'like', 'a2800000%')->orderBy('account_id')->get()->each(function ($row) {
            DB::table('account')->where('account_id', $row->account_id)->update([
                'login_name' => $this->retitle($row->login_name),
            ]);
        });
        DB::table('guardian_link')->where('link_id', 'like', 'a2d00000%')->orderBy('link_id')->get()->each(function ($row) {
            DB::table('guardian_link')->where('link_id', $row->link_id)->update([
                'verification_evidence_ref' => $this->retitle($row->verification_evidence_ref),
            ]);
        });
    }

    private function retitle(string $value): string
    {
        if (str_starts_with($value, 'Parent ')) {
            return 'Parent '.$this->retitle(substr($value, 7));
        }
        if (str_starts_with($value, 'register:')) {
            return 'register:'.$this->retitle(substr($value, 9));
        }
        if (str_starts_with($value, 'parent.') && str_ends_with($value, '@example.test')) {
            $slug = substr($value, 7, -strlen('@example.test'));

            return 'parent.'.strtolower($this->retitle(strtoupper($slug))).'@example.test';
        }
        foreach (['1S' => '4AM1', '4A' => '3AM1', '3A' => '2AM2', '2A' => '2AM1', '1A' => '1AM1'] as $old => $new) {
            if (str_starts_with($value, $old)) {
                return $new.substr($value, strlen($old));
            }
        }

        return $value;
    }

    private function insert(string $table, array $rows): void
    {
        foreach (array_chunk($rows, 100) as $chunk) {
            DB::table($table)->insert($chunk);
        }
    }

    private function id(string $prefix, int $n): string
    {
        return sprintf('%s-0000-4000-8000-%012d', $prefix, $n);
    }
}
