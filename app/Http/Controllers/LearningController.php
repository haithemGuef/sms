<?php

namespace App\Http\Controllers;

use App\Models\Assignment;
use App\Models\DigitalResource;
use App\Models\Enrollment;
use App\Models\LessonContent;
use App\Models\MinistryResourceCheck;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\QuizOption;
use App\Models\QuizQuestion;
use App\Models\QuizResult;
use App\Models\ResourceCategory;
use App\Models\ResourceRightsCheck;
use App\Models\StudentSubmission;
use App\Models\TeachingAssignment;
use App\School\AiQuiz;
use App\School\Auditor;
use App\School\Forms;
use App\School\Save;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LearningController extends Controller
{
    public function storeResource(Request $request)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'file' => ['required', 'file', 'max:20480'],
            'visibility' => ['required', 'string', function (string $attribute, mixed $value, \Closure $fail) {
                if (! is_string($value) || ! Forms::allowedAudience($value)) {
                    $fail('Choose an authorized audience.');
                }
            }],
            'rights_metadata' => ['nullable', 'string'],
            'category_id' => ['nullable', 'exists:resource_category,category_id'],
        ]);

        $path = $request->file('file')->store('library');
        $resource = DigitalResource::query()->create([
            'resource_id' => (string) Str::uuid(),
            'title' => $data['title'],
            'file_reference' => $path,
            'rights_metadata' => $data['rights_metadata'] ?: null,
            'visibility' => $data['visibility'],
            'status' => 'draft',
        ]);

        if (! empty($data['category_id'])) {
            DB::table('digital_resource_category')->insert([
                'resource_id' => $resource->resource_id,
                'category_id' => $data['category_id'],
            ]);
        }

        return back()->with('status', 'Draft resource uploaded.');
    }

    public function storeCategory(Request $request)
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:128']]);
        ResourceCategory::query()->create([
            'category_id' => (string) Str::uuid(),
            'name' => $data['name'],
        ]);

        return back()->with('status', 'Category saved.');
    }

    public function storeMinistryCheck(Request $request)
    {
        $data = $request->validate([
            'resource_id' => ['required', 'exists:digital_resource,resource_id'],
            'official_reference' => ['required', 'string', 'max:255'],
            'check_status' => ['required', 'in:pending,passed,failed'],
        ]);

        MinistryResourceCheck::query()->create([
            'check_id' => (string) Str::uuid(),
            'resource_id' => $data['resource_id'],
            'official_reference' => $data['official_reference'],
            'verified_by_profile_id' => $this->libraryProfile(),
            'check_status' => $data['check_status'],
        ]);

        if ($data['check_status'] === 'passed') {
            DigitalResource::query()->find($data['resource_id'])->update(['ministry_verified_at' => now()]);
        }

        return back()->with('status', 'Ministry check recorded.');
    }

    public function storeRightsCheck(Request $request)
    {
        $data = $request->validate([
            'resource_id' => ['required', 'exists:digital_resource,resource_id'],
            'check_status' => ['required', 'in:pending,passed,failed'],
        ]);

        ResourceRightsCheck::query()->create([
            'rights_check_id' => (string) Str::uuid(),
            'resource_id' => $data['resource_id'],
            'verified_by_profile_id' => $this->libraryProfile(),
            'check_status' => $data['check_status'],
        ]);

        if ($data['check_status'] === 'passed') {
            DigitalResource::query()->find($data['resource_id'])->update(['rights_verified_at' => now()]);
        }

        return back()->with('status', 'Distribution-rights check recorded.');
    }

    public function publishResource(Request $request)
    {
        $data = $request->validate([
            'resource_id' => ['required', 'exists:digital_resource,resource_id'],
        ]);

        $ministry = MinistryResourceCheck::query()
            ->where('resource_id', $data['resource_id'])->where('check_status', 'passed')->exists();
        $rights = ResourceRightsCheck::query()
            ->where('resource_id', $data['resource_id'])->where('check_status', 'passed')->exists();

        if (! $ministry || ! $rights) {
            throw ValidationException::withMessages([
                'form' => 'Publish stays unavailable until both the ministry check and the rights check have passed.',
            ]);
        }

        Save::run(fn () => DigitalResource::query()->findOrFail($data['resource_id'])->update([
            'status' => 'published',
            'published_at' => now(),
        ]));

        return back()->with('status', 'Resource published. Principal approval is not required.');
    }

    public function open(DigitalResource $resource)
    {
        $roles = Auditor::account()->roles->pluck('role_name');
        $manager = $roles->contains('Digital Library Manager');
        abort_unless($manager || $resource->status === 'published', 403);
        abort_unless(Storage::exists($resource->file_reference), 404);

        return Storage::response($resource->file_reference, $this->browserName($resource));
    }

    private function browserName(DigitalResource $resource): string
    {
        $name = $resource->title;
        $extension = pathinfo((string) $resource->file_reference, PATHINFO_EXTENSION);
        if ($extension !== '' && ! str_ends_with(strtolower($name), '.'.strtolower($extension))) {
            $name .= '.'.$extension;
        }

        return $name;
    }

    public function storeLessonContent(Request $request)
    {
        $data = $request->validate([
            'teaching_assignment_id' => ['required', 'exists:teaching_assignment,assignment_id'],
            'title' => ['required', 'string', 'max:255'],
            'resource_id' => ['nullable', 'exists:digital_resource,resource_id'],
        ]);
        $this->ownAssignment($data['teaching_assignment_id']);

        Save::run(function () use ($data) {
            $lesson = LessonContent::query()->create([
                'content_id' => (string) Str::uuid(),
                'teaching_assignment_id' => $data['teaching_assignment_id'],
                'title' => $data['title'],
                'published' => 0,
            ]);
            if (! empty($data['resource_id'])) {
                $this->linkLessonResource($lesson, $data['resource_id']);
            }
        });

        return back()->with('status', 'Lesson saved.');
    }

    public function linkResource(Request $request)
    {
        $data = $request->validate([
            'content_id' => ['required', 'exists:lesson_content,content_id'],
            'resource_id' => ['required', 'exists:digital_resource,resource_id'],
        ]);

        $lesson = LessonContent::query()->findOrFail($data['content_id']);
        $this->ownAssignment($lesson->teaching_assignment_id);
        Save::run(fn () => $this->linkLessonResource($lesson, $data['resource_id']));

        return back()->with('status', 'Resource linked to the lesson.');
    }

    public function publishLesson(Request $request)
    {
        $data = $request->validate([
            'content_id' => ['required', 'exists:lesson_content,content_id'],
        ]);

        $lesson = LessonContent::query()->findOrFail($data['content_id']);
        $this->ownAssignment($lesson->teaching_assignment_id);
        if ($lesson->published) {
            throw ValidationException::withMessages(['form' => 'This lesson is already published.']);
        }
        $lesson->update(['published' => 1]);

        return back()->with('status', 'Lesson published.');
    }

    public function storeAssignment(Request $request)
    {
        $data = $request->validate([
            'teaching_assignment_id' => ['required', 'exists:teaching_assignment,assignment_id'],
            'title' => ['required', 'string', 'max:255'],
            'deadline' => ['required', 'string'],
            'resource_id' => ['nullable', 'exists:digital_resource,resource_id'],
        ]);
        $this->ownAssignment($data['teaching_assignment_id']);

        Save::run(function () use ($data) {
            $assignment = Assignment::query()->create([
                'assignment_id' => (string) Str::uuid(),
                'teaching_assignment_id' => $data['teaching_assignment_id'],
                'title' => $data['title'],
                'deadline' => $this->stamp($data['deadline']),
                'published' => 0,
            ]);
            if (! empty($data['resource_id'])) {
                $this->linkAssignmentResourceRow($assignment, $data['resource_id']);
            }
        });

        return back()->with('status', 'Assignment saved.');
    }

    public function linkAssignmentResource(Request $request)
    {
        $data = $request->validate([
            'assignment_id' => ['required', 'exists:assignment,assignment_id'],
            'resource_id' => ['required', 'exists:digital_resource,resource_id'],
        ]);

        $assignment = Assignment::query()->findOrFail($data['assignment_id']);
        $this->ownAssignment($assignment->teaching_assignment_id);
        Save::run(fn () => $this->linkAssignmentResourceRow($assignment, $data['resource_id']));

        return back()->with('status', 'Resource linked to the assignment.');
    }

    public function publishAssignment(Request $request)
    {
        $data = $request->validate([
            'assignment_id' => ['required', 'exists:assignment,assignment_id'],
        ]);

        $assignment = Assignment::query()->findOrFail($data['assignment_id']);
        $this->ownAssignment($assignment->teaching_assignment_id);
        if ($assignment->published) {
            throw ValidationException::withMessages(['form' => 'This assignment is already published.']);
        }
        $assignment->update(['published' => 1]);

        return back()->with('status', 'Assignment published.');
    }

    public function saveFeedback(Request $request)
    {
        $data = $request->validate([
            'submission_id' => ['required', 'exists:student_submission,submission_id'],
            'feedback' => ['required', 'string'],
        ]);

        $submission = StudentSubmission::query()->with('assignment')->findOrFail($data['submission_id']);
        $this->ownAssignment($submission->assignment->teaching_assignment_id);
        $submission->update(['feedback' => $data['feedback']]);

        return back()->with('status', 'Feedback released to the student.');
    }

    public function submitWork(Request $request)
    {
        $data = $request->validate([
            'assignment_id' => ['required', 'exists:assignment,assignment_id'],
            'answer' => ['required', 'file', 'max:20480', 'mimes:'.config('sms.submission_mimes')],
        ]);

        $assignment = Assignment::query()->with('teachingAssignment')->findOrFail($data['assignment_id']);
        if (! $assignment->published) {
            throw ValidationException::withMessages(['form' => 'This assignment is not published.']);
        }
        $teaching = $assignment->teachingAssignment;
        $studentId = $this->studentId();
        $enrolled = Enrollment::query()
            ->where('student_id', $studentId)
            ->where('class_id', $teaching->class_id)
            ->where('academic_year_id', $teaching->academic_year_id)
            ->where('status', 'active')
            ->where('start_date', '<=', now()->toDateString())
            ->where(fn ($query) => $query->whereNull('end_date')->orWhere('end_date', '>=', now()->toDateString()))
            ->exists();
        if (! $enrolled) {
            throw ValidationException::withMessages(['form' => 'This student is not enrolled in that class on this date.']);
        }
        if (config('sms.late_submission') === 'reject' && $assignment->deadline !== null && now()->gt($assignment->deadline)) {
            throw ValidationException::withMessages(['form' => 'This assignment no longer accepts answers.']);
        }

        $upload = $request->file('answer');
        $extension = $upload->getClientOriginalExtension();
        $stored = $upload->storeAs('answers', (string) Str::uuid().($extension !== '' ? '.'.$extension : ''));
        Save::run(fn () => StudentSubmission::query()->create([
            'submission_id' => (string) Str::uuid(),
            'assignment_id' => $assignment->assignment_id,
            'student_id' => $studentId,
            'submitted_at' => now(),
            'answer_file' => $stored,
        ]));

        return back()->with('status', 'Homework submitted.');
    }

    public function openSubmission(StudentSubmission $submission)
    {
        $account = Auditor::account();
        $studentId = $account->profiles->firstWhere('profile_kind', 'student')?->profile_id;
        $teacherId = $account->profiles->firstWhere('profile_kind', 'teacher')?->profile_id;
        $owns = $studentId !== null && $submission->student_id === $studentId;
        $teaches = $teacherId !== null && TeachingAssignment::query()
            ->where('teacher_id', $teacherId)
            ->whereIn('assignment_id', Assignment::query()->where('assignment_id', $submission->assignment_id)->select('teaching_assignment_id'))
            ->exists();
        abort_unless($owns || $teaches, 403);
        abort_unless($submission->answer_file && Storage::exists($submission->answer_file), 404);

        return Storage::response($submission->answer_file, basename($submission->answer_file));
    }

    public function storeQuiz(Request $request)
    {
        $data = $request->validate([
            'teaching_assignment_id' => ['required', 'exists:teaching_assignment,assignment_id'],
            'title' => ['required', 'string', 'max:255'],
            'origin' => ['required', 'in:manual,ai_draft'],
        ]);
        $this->ownAssignment($data['teaching_assignment_id']);

        if ($data['origin'] === 'ai_draft') {
            $assignment = TeachingAssignment::query()->with(['subject', 'schoolClass'])->findOrFail($data['teaching_assignment_id']);
            $questions = AiQuiz::questions($data['title'], $assignment->subject->name, $assignment->schoolClass->class_name);

            Save::run(function () use ($data, $questions) {
                $quiz = Quiz::query()->create([
                    'quiz_id' => (string) Str::uuid(),
                    'teaching_assignment_id' => $data['teaching_assignment_id'],
                    'title' => $data['title'],
                    'origin' => 'ai_draft',
                    'lifecycle_state' => 'unreviewed',
                    'question_count' => 0,
                ]);
                foreach ($questions as $index => $question) {
                    $row = QuizQuestion::query()->create([
                        'question_id' => (string) Str::uuid(),
                        'quiz_id' => $quiz->quiz_id,
                        'question_no' => $index + 1,
                        'prompt' => $question['prompt'],
                    ]);
                    foreach (['a' => $question['option_a'], 'b' => $question['option_b']] as $key => $label) {
                        QuizOption::query()->create([
                            'option_id' => (string) Str::uuid(),
                            'question_id' => $row->question_id,
                            'label' => $label,
                            'is_correct' => $question['correct'] === $key ? 1 : 0,
                        ]);
                    }
                }
            });

            return back()->with('status', 'AI quiz draft saved. Review it before publishing.');
        }

        Quiz::query()->create([
            'quiz_id' => (string) Str::uuid(),
            'teaching_assignment_id' => $data['teaching_assignment_id'],
            'title' => $data['title'],
            'origin' => 'manual',
            'lifecycle_state' => 'draft',
            'question_count' => 0,
        ]);

        return back()->with('status', 'Manual quiz draft saved.');
    }

    public function addQuestion(Request $request, Quiz $quiz)
    {
        $this->ownAssignment($quiz->teaching_assignment_id);
        $data = $request->validate([
            'prompt' => ['required', 'string'],
            'option_a' => ['required', 'string', 'max:500'],
            'option_b' => ['required', 'string', 'max:500'],
            'correct' => ['required', 'in:a,b'],
        ]);

        Save::run(function () use ($quiz, $data) {
            $number = (int) QuizQuestion::query()->where('quiz_id', $quiz->quiz_id)->max('question_no') + 1;
            $question = QuizQuestion::query()->create([
                'question_id' => (string) Str::uuid(),
                'quiz_id' => $quiz->quiz_id,
                'question_no' => $number,
                'prompt' => $data['prompt'],
            ]);
            foreach (['a' => $data['option_a'], 'b' => $data['option_b']] as $key => $label) {
                QuizOption::query()->create([
                    'option_id' => (string) Str::uuid(),
                    'question_id' => $question->question_id,
                    'label' => $label,
                    'is_correct' => $data['correct'] === $key ? 1 : 0,
                ]);
            }
        });

        return back()->with('status', 'Question saved.');
    }

    public function editQuestion(Request $request, Quiz $quiz)
    {
        $this->ownAssignment($quiz->teaching_assignment_id);
        $data = $request->validate([
            'question_id' => ['required', 'exists:quiz_question,question_id'],
            'prompt' => ['required', 'string'],
        ]);

        $question = QuizQuestion::query()->where('quiz_id', $quiz->quiz_id)->findOrFail($data['question_id']);
        $question->update(['prompt' => $data['prompt']]);

        return back()->with('status', 'Question updated.');
    }

    public function decideQuiz(Request $request, Quiz $quiz)
    {
        $this->ownAssignment($quiz->teaching_assignment_id);
        $data = $request->validate(['decision' => ['required', 'in:approved,rejected']]);

        if ($quiz->origin !== 'ai_draft') {
            throw ValidationException::withMessages(['form' => 'Approval applies to an AI draft. A manual quiz is published by the teacher.']);
        }
        if ($quiz->lifecycle_state === 'rejected') {
            throw ValidationException::withMessages(['form' => 'A rejected quiz stays rejected.']);
        }
        if ($quiz->lifecycle_state === 'published') {
            throw ValidationException::withMessages(['form' => 'A published quiz cannot be approved or rejected again.']);
        }

        $payload = ['lifecycle_state' => $data['decision']];
        if ($data['decision'] === 'approved') {
            $payload['approved_by_account_id'] = Auditor::account()->account_id;
            $payload['approved_at'] = now();
        }
        $quiz->update($payload);

        return back()->with('status', 'Quiz '.$data['decision'].'.');
    }

    public function publishQuiz(Request $request, Quiz $quiz)
    {
        $this->ownAssignment($quiz->teaching_assignment_id);

        if ($quiz->origin === 'ai_draft' && $quiz->lifecycle_state !== 'approved') {
            throw ValidationException::withMessages([
                'form' => 'Publish stays blocked until this AI quiz is approved.',
            ]);
        }

        Save::run(fn () => $quiz->update(['lifecycle_state' => 'published']));

        return back()->with('status', 'Quiz published.');
    }

    public function attempt(Request $request, Quiz $quiz)
    {
        abort_unless($quiz->lifecycle_state === 'published', 403);
        $quiz->load('questions.options', 'assignment');
        $studentId = $this->studentId();
        $teaching = $quiz->assignment;
        $enrolled = Enrollment::query()
            ->where('student_id', $studentId)
            ->where('class_id', $teaching->class_id)
            ->where('academic_year_id', $teaching->academic_year_id)
            ->where('status', 'active')
            ->where('start_date', '<=', now()->toDateString())
            ->where(fn ($query) => $query->whereNull('end_date')->orWhere('end_date', '>=', now()->toDateString()))
            ->exists();
        if (! $enrolled) {
            throw ValidationException::withMessages(['form' => 'This student is not enrolled for this quiz.']);
        }

        Save::run(function () use ($request, $quiz, $studentId) {
            $attempt = QuizAttempt::query()->create([
                'attempt_id' => (string) Str::uuid(),
                'quiz_id' => $quiz->quiz_id,
                'student_id' => $studentId,
                'submitted_at' => now(),
            ]);
            $correct = 0;
            foreach ($quiz->questions as $question) {
                $optionId = $request->input('question_'.$question->question_id);
                $option = $optionId ? $question->options->firstWhere('option_id', $optionId) : null;
                if ($optionId && $option === null) {
                    throw ValidationException::withMessages(['form' => 'That answer is not one of this question\'s options.']);
                }
                DB::table('quiz_response')->insert([
                    'attempt_id' => $attempt->attempt_id,
                    'question_id' => $question->question_id,
                    'option_id' => $option?->option_id,
                ]);
                if ($option?->is_correct) {
                    $correct++;
                }
            }
            $total = max(1, $quiz->questions->count());
            QuizResult::query()->create([
                'result_id' => (string) Str::uuid(),
                'attempt_id' => $attempt->attempt_id,
                'score' => round($correct / $total * 20, 2),
                'released' => 0,
            ]);
        });

        return back()->with('status', 'Quiz submitted. The score stays hidden until it is released.');
    }

    public function releaseQuizResult(Request $request, Quiz $quiz)
    {
        $this->ownAssignment($quiz->teaching_assignment_id);
        $data = $request->validate(['result_id' => ['required', 'exists:quiz_result,result_id']]);
        $result = QuizResult::query()
            ->where('result_id', $data['result_id'])
            ->whereHas('attempt', fn ($query) => $query->where('quiz_id', $quiz->quiz_id))
            ->first();
        if ($result === null) {
            throw ValidationException::withMessages(['form' => 'That result is not for this quiz.']);
        }
        $result->update(['released' => 1]);

        return back()->with('status', 'Quiz result released.');
    }

    private function linkLessonResource(LessonContent $lesson, string $resourceId): void
    {
        $this->publishedResource($resourceId);
        $taken = DB::table('lesson_resource')
            ->where('content_id', $lesson->content_id)
            ->where('resource_id', $resourceId)
            ->exists();
        if ($taken) {
            throw ValidationException::withMessages(['form' => 'That resource is already linked to this lesson.']);
        }
        DB::table('lesson_resource')->insert([
            'content_id' => $lesson->content_id,
            'resource_id' => $resourceId,
        ]);
    }

    private function linkAssignmentResourceRow(Assignment $assignment, string $resourceId): void
    {
        $this->publishedResource($resourceId);
        $taken = DB::table('assignment_resource')
            ->where('assignment_id', $assignment->assignment_id)
            ->where('resource_id', $resourceId)
            ->exists();
        if ($taken) {
            throw ValidationException::withMessages(['form' => 'That resource is already linked to this assignment.']);
        }
        DB::table('assignment_resource')->insert([
            'assignment_id' => $assignment->assignment_id,
            'resource_id' => $resourceId,
        ]);
    }

    private function publishedResource(string $resourceId): void
    {
        $published = DigitalResource::query()->where('resource_id', $resourceId)->where('status', 'published')->exists();
        if (! $published) {
            throw ValidationException::withMessages(['form' => 'Only a published resource can be linked.']);
        }
    }

    private function libraryProfile(): string
    {
        $profile = Auditor::account()->profiles->firstWhere('profile_kind', 'library_manager');
        abort_if($profile === null, 403);

        return $profile->profile_id;
    }

    private function ownAssignment(string $assignmentId): void
    {
        $teacherId = Auditor::account()->profiles->firstWhere('profile_kind', 'teacher')?->profile_id;
        $assignment = TeachingAssignment::query()->findOrFail($assignmentId);
        abort_unless($teacherId !== null && $assignment->teacher_id === $teacherId, 403);
    }

    private function studentId(): string
    {
        $profile = Auditor::account()->profiles->firstWhere('profile_kind', 'student');
        abort_if($profile === null, 403);

        return $profile->profile_id;
    }

    private function stamp(string $value): string
    {
        $value = str_replace('T', ' ', trim($value));

        return strlen($value) === 16 ? $value.':00' : $value;
    }
}
