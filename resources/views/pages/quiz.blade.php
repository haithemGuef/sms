@extends('layouts.contentNavbarLayout')

@section('title', __($title))

@section('content')
    @if ($showKey)
        @php
            $questionRows = $quiz->questions->map(fn ($question) => [
                'cells' => [
                    $question->prompt,
                    $question->options->map(fn ($option) => $option->label.($option->is_correct ? ' (correct)' : ''))->join(' · '),
                ],
                'bind' => [
                    'question_id' => $question->question_id,
                    'prompt' => $question->prompt,
                ],
            ]);
            $ui = \App\School\Ui::present($forms ?? [], [$questionRows]);
        @endphp

        <x-page-header :title="$title" :role="$role ?? null" :lead="$lead ?? null" :actions="$ui['pageForms']" />
        <div class="alert alert-primary" role="alert">{{ __('AI output stays unpublished until you approve it. A manual quiz can be published by the teacher. Publish stays blocked for an AI quiz that is not approved.') }}</div>
        <x-data-table :headers="['Question', 'Options']" :rows="$questionRows" :forms="$ui['rowForms']" />
        <x-modal-forms :forms="$ui['writes']" />
    @else
        <x-page-header :title="$title" :role="$role ?? null" :lead="$lead ?? null" />
        <form method="post" action="{{ route('student.quiz.attempt', $quiz) }}">
            @csrf
            @foreach ($quiz->questions as $question)
                <div class="card mb-4">
                    <div class="card-header"><h5 class="mb-0">{{ $question->prompt }}</h5></div>
                    <div class="card-body">
                        @foreach ($question->options as $option)
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="radio" name="question_{{ $question->question_id }}" id="option-{{ $option->option_id }}" value="{{ $option->option_id }}" required>
                                <label class="form-check-label" for="option-{{ $option->option_id }}">{{ $option->label }}</label>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach
            <button class="btn btn-primary" type="submit">{{ __('Submit quiz') }}</button>
        </form>
        @if (! empty($score))
            <div class="alert alert-success mt-4" role="alert">{{ __('Released score') }}: {{ $score }} / 20</div>
        @endif
    @endif
@endsection
