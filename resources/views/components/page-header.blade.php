@props(['title', 'role' => null, 'lead' => null, 'note' => null, 'exportUrl' => null, 'actions' => []])

<div class="mb-5 flex flex-wrap items-start justify-between gap-4">
    <div class="max-w-3xl">
        @if ($role)
            <p class="text-xs font-semibold tracking-[0.14em] text-muted uppercase">{{ $role }}</p>
        @endif
        <h1 class="mt-1 text-2xl font-semibold tracking-tight md:text-3xl">{{ $title }}</h1>
        @if ($lead)
            <p class="mt-2 text-sm text-muted">{{ $lead }}</p>
        @endif
    </div>
    @if (count($actions) || $exportUrl)
        <div class="flex flex-wrap items-center gap-2">
            @if ($exportUrl)
                <a class="rounded-lg border border-line bg-white px-3 py-2 text-sm font-semibold text-navy hover:bg-panel" href="{{ $exportUrl }}">Export</a>
            @endif
            @foreach ($actions as $form)
                <button
                    class="rounded-lg px-3 py-2 text-sm font-semibold {{ $loop->first && ! $exportUrl ? 'bg-navy text-white hover:bg-navy/90' : 'border border-line bg-white text-navy hover:bg-panel' }} {{ ! empty($form['disabled']) ? 'opacity-60' : '' }}"
                    type="button"
                    data-open-modal="{{ \App\School\Ui::modalId($form) }}"
                    @if (! empty($form['reason'])) title="{{ $form['reason'] }}" @endif
                >{{ $form['label'] ?? $form['title'] }}</button>
            @endforeach
        </div>
    @endif
</div>
@if (! empty($note))
    <p class="mb-5 rounded-xl border border-line border-l-4 border-l-navy bg-paper px-4 py-3 text-sm">{{ $note }}</p>
@endif
