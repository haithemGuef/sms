@props(['items'])

<div class="row g-4">
    @foreach ($items as $item)
        <div class="col-sm-6 col-xl-4">
            <a class="card h-100" href="{{ $item['url'] }}">
                <div class="card-body d-flex align-items-center">
                    <span class="avatar-initial rounded bg-label-primary me-3">
                        <i class="bx bx-right-arrow-alt bx-sm"></i>
                    </span>
                    <div>
                        <h5 class="mb-0">{{ __($item['label']) }}</h5>
                        <small class="text-muted">{{ __('Open workspace') }}</small>
                    </div>
                </div>
            </a>
        </div>
    @endforeach
</div>
