@props(['stats'])

<div class="row g-4 mb-4">
    @foreach ($stats as $stat)
        <div class="col-sm-6 col-xl-3">
            <div class="card h-100">
                <div class="card-body">
                    <div class="d-flex align-items-start justify-content-between">
                        <div>
                            <span class="d-block mb-1">{{ __($stat['label']) }}</span>
                            <h4 class="mb-0">{{ $stat['value'] }}</h4>
                        </div>
                        <div class="avatar">
                            <span class="avatar-initial rounded bg-label-{{ $stat['tone'] }}">
                                <i class="bx {{ $stat['icon'] }} bx-sm"></i>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endforeach
</div>
