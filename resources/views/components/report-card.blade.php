@props(['report'])

<div class="card mb-4">
    <div class="card-header border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
        <h5 class="card-title mb-0">{{ __('Report card') }}</h5>
        <a class="btn btn-primary" href="{{ $report['download'] }}">{{ __('Download PDF') }}</a>
    </div>
    <div class="card-body">
        <p class="mb-3 fw-medium">{{ $report['name'] }}</p>
        @forelse ($report['years'] as $year)
            <h6 class="mb-2">{{ $year['year'] }} · {{ $year['class'] }}</h6>
            <div class="table-responsive mb-4">
                <table class="table table-bordered mb-0">
                    <tbody>
                        @foreach ($year['rows'] as $row)
                            <tr>
                                @foreach ($row as $cell)
                                    <td>{{ in_array($cell, ['Subject average', 'Overall average', 'All subjects', 'No configured weight'], true) ? __($cell) : $cell }}</td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @empty
            <p class="mb-0 text-muted">—</p>
        @endforelse
    </div>
</div>
