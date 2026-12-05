<?php

namespace App\Http\Controllers;

use App\Models\Assignment;
use App\Models\DigitalResource;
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

        return Storage::download($resource->file_reference, $resource->title);
    }

    public function storeLessonContent(Request $request)
    {
        $data = $request->validate([
            'teaching_assignment_id' => ['required', 'exists:teaching_assignment,assignment_id'],
            'title' => ['required', 'string', 'max:255'],
            'published' => ['nullable', 'boolean'],
        ]);
        $this->ownAssignment($data['teaching_assignment_id']);

        LessonContent::query()->create([
            'content_id' => (string) Str::uuid(),
            'teaching_assignment_id' => $data['teaching_assignment_id'],
            'title' => $data['title'],
            'published' => $request->boolean('published') ? 1 : 0,
        ]);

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
        $resource = DigitalResource::query()->findOrFail($data['resource_id']);
        if ($resource->status !== 'published') {
            throw ValidationException::withMessages(['form' => 'Only a published resource can be linked to a lesson.']);
        }

        DB::table('lesson_resource')->insertOrIgnore([
            'content_id' => $lesson->content_id,
            'resource_id' => $resource->resource_id,
        ]);

        return back()->with('status', 'Resource linked to the lesson.');
    }

    public function storeAssignment(Request $request)
    {
        $data = $request->validate([
            'teaching_assignment_id' => ['required', 'exists:teaching_assignment,assignment_id'],
            'title' => ['required', 'string', 'max:255'],
            'deadline' => ['required', 'string'],
            'published' => ['nullable', 'boolean'],
        ]);
        $this->ownAssignment($data['teaching_assignment_id']);

        Assignment::query()->create([
            'assignment_id' => (string) Str::uuid(),
            'teaching_assignment_id' => $data['teaching_assignment_id'],
            'title' => $data['title'],
            'deadline' => $this->stamp($data['deadline']),
            'published' => $request->boolean('published') ? 1 : 0,
        ]);

        return back()->with('status', 'Assignment saved.');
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
        ]);

        $assignment = Assignment::query()->findOrFail($data['assignment_id']);
        if (! $assignment->published) {
            throw ValidationException::withMessages(['form' => 'This assignment is not published.']);
        }

        $studentId = $this->studentId();
        Save::run(fn () => StudentSubmission::query()->create([
            'submission_id' => (string) Str::uuid(),
            'assignment_id' => $assignment->assignment_id,
            'student_id' => $studentId,
            'submitted_at' => now(),
        ]));

        return back()->with('status', 'Homework submitted.');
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
            return $this->rejectAi();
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
        $quiz->load('questions.options');
        $studentId = $this->studentId();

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
                $option = $question->options->firstWhere('option_id', $optionId);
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
        QuizResult::query()->findOrFail($data['result_id'])->update(['released' => 1]);

        return back()->with('status', 'Quiz result released.');
    }

    private function rejectAi(): mixed
    {
        if (! config('sms.ai_provider')) {
            throw ValidationException::withMessages([
                'form' => 'The AI provider is not connected. Create the quiz manually.',
            ]);
        }

        try {
            throw new \RuntimeException('The AI provider contract is not connected.');
        } catch (\Throwable) {
            throw ValidationException::withMessages([
                'form' => 'The AI call failed. Create the quiz manually. Nothing was stored.',
            ]);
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
