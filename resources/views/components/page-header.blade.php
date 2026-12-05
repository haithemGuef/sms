@props(['title', 'role' => null, 'lead' => null, 'note' => null, 'exportUrl' => null, 'actions' => []])

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h4 class="py-3 mb-0">
            @if ($role)
                <span class="text-muted fw-light">{{ $role }} /</span>
            @endif
            {{ $title }}
        </h4>
        @if ($lead)
            <p class="mb-0 text-muted">{{ $lead }}</p>
        @endif
    </div>
    @if (count($actions) || $exportUrl)
        <div class="d-flex flex-wrap gap-2">
            @if ($exportUrl)
                <a class="btn btn-label-secondary" href="{{ $exportUrl }}"><i class="bx bx-export me-1"></i>Export</a>
            @endif
            @foreach ($actions as $form)
                <button
                    class="btn {{ $loop->first && ! $exportUrl ? 'btn-primary' : 'btn-label-primary' }}"
                    type="button"
                    data-open-modal="{{ \App\School\Ui::modalId($form) }}"
                    @if (! empty($form['reason'])) title="{{ $form['reason'] }}" @endif
                >
                    <i class="bx bx-plus me-1"></i>{{ $form['label'] ?? $form['title'] }}
                </button>
            @endforeach
        </div>
    @endif
</div>
@if (! empty($note))
    <div class="alert alert-primary" role="alert">{{ $note }}</div>
@endif
