@extends('layouts.app')

@section('title', $title)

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

        <x-page-header :title="$title" :role="$role" :lead="$lead" :actions="$ui['pageForms']" />
        <p class="mb-5 rounded-xl border border-line border-l-4 border-l-navy bg-paper px-4 py-3 text-sm">AI output stays unpublished until you approve it. A manual quiz can be published by the teacher. Publish stays blocked for an AI quiz that is not approved.</p>
        <x-data-table :headers="['Question', 'Options']" :rows="$questionRows" :forms="$ui['rowForms']" />
        <x-modal-forms :forms="$ui['writes']" />
    @else
        <x-page-header :title="$title" :role="$role" :lead="$lead" />
        <form class="grid gap-4 rounded-2xl border border-line bg-paper p-5" method="post" action="{{ route('student.quiz.attempt', $quiz) }}">
            @csrf
            @foreach ($quiz->questions as $question)
                <fieldset class="rounded-xl border border-line p-4">
                    <legend class="px-1 font-semibold">{{ $question->prompt }}</legend>
                    <div class="mt-3 grid gap-2">
                        @foreach ($question->options as $option)
                            <label class="flex items-center gap-2 rounded-lg px-2 py-1.5 hover:bg-panel">
                                <input type="radio" name="question_{{ $question->question_id }}" value="{{ $option->option_id }}" required>
                                <span>{{ $option->label }}</span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>
            @endforeach
            <button class="w-fit rounded-lg bg-navy px-3 py-2 text-sm font-semibold text-white" type="submit">Submit quiz</button>
        </form>
        @if (! empty($score))
            <p class="mt-4 rounded-xl border border-line border-l-4 border-l-navy bg-paper px-4 py-3 text-sm">Released score: {{ $score }} / 20</p>
        @endif
    @endif
@endsection
