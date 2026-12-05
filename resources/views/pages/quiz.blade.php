@extends('layouts.sms')

@section('title', $title)

@section('content')
    <p class="text-xs tracking-wide text-muted uppercase">{{ $role }}</p>
    <h2 class="mt-2 text-3xl font-semibold">{{ $title }}</h2>
    <p class="mt-2 text-muted">{{ $lead }}</p>

    @foreach ($quiz->questions as $question)
        <fieldset class="mt-6">
            <legend class="font-semibold">{{ $question->prompt }}</legend>
            <div class="mt-3 grid gap-2">
                @foreach ($question->options as $option)
                    <label class="flex items-center gap-2">
                        <input type="radio" name="question_{{ $question->question_id }}" disabled>
                        <span>{{ $option->label }}</span>
                        @if ($showKey)
                            <span class="text-sm text-muted">{{ $option->is_correct ? 'Correct' : '—' }}</span>
                        @endif
                    </label>
                @endforeach
            </div>
        </fieldset>
    @endforeach

    @unless ($showKey)
        <p class="mt-6 border-l-4 border-navy bg-panel px-3 py-2">Answers are recorded when quiz participation is connected. This screen shows the published question.</p>
    @endunless
@endsection
