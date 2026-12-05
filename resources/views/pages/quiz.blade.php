@extends('layouts.sms')

@section('title', $title)

@section('content')
    <p class="text-xs tracking-wide text-muted uppercase">{{ $role }}</p>
    <h2 class="mt-2 text-3xl font-semibold">{{ $title }}</h2>
    <p class="mt-2 text-muted">{{ $lead }}</p>

    @if ($showKey)
        @foreach ($quiz->questions as $question)
            <fieldset class="mt-6">
                <legend class="font-semibold">{{ $question->prompt }}</legend>
                <div class="mt-3 grid gap-2">
                    @foreach ($question->options as $option)
                        <p>{{ $option->label }} <span class="text-sm text-muted">{{ $option->is_correct ? 'Correct' : '—' }}</span></p>
                    @endforeach
                </div>
            </fieldset>
        @endforeach
        <p class="mt-4 border-l-4 border-navy bg-panel px-3 py-2">AI output stays unpublished until you approve it. A manual quiz can be published by the teacher. Publish stays blocked for an AI quiz that is not approved.</p>
        @include('pages.forms')
    @else
        <form class="mt-6 grid gap-4" method="post" action="{{ route('student.quiz.attempt', $quiz) }}">
            @csrf
            @foreach ($quiz->questions as $question)
                <fieldset>
                    <legend class="font-semibold">{{ $question->prompt }}</legend>
                    <div class="mt-3 grid gap-2">
                        @foreach ($question->options as $option)
                            <label class="flex items-center gap-2">
                                <input type="radio" name="question_{{ $question->question_id }}" value="{{ $option->option_id }}" required>
                                <span>{{ $option->label }}</span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>
            @endforeach
            <button class="w-fit bg-navy px-3 py-2 text-white" type="submit">Submit quiz</button>
        </form>
        @if (! empty($score))
            <p class="mt-4 border-l-4 border-navy bg-panel px-3 py-2">Released score: {{ $score }} / 20</p>
        @endif
    @endif
@endsection
