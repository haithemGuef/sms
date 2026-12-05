@extends('layouts.sms')

@section('title', $title)

@section('content')
    <p class="text-xs tracking-wide text-muted uppercase">{{ $role }}</p>
    <h2 class="mt-2 text-3xl font-semibold">{{ $title }}</h2>
    <p class="mt-2 max-w-2xl text-muted">{{ $lead }}</p>

    @if (! empty($note))
        <p class="mt-4 border-l-4 border-navy bg-panel px-3 py-2">{{ $note }}</p>
    @endif

    @if (! empty($exportUrl))
        <p class="mt-4"><a class="font-semibold text-navy underline" href="{{ $exportUrl }}">Export this report</a></p>
    @endif

    @if (! empty($workspaces))
        <div class="mt-6 grid gap-3">
            @foreach ($workspaces as $item)
                <a class="flex items-center justify-between rounded border border-line bg-white px-4 py-3 font-semibold" href="{{ $item['url'] }}">
                    {{ $item['label'] }}
                    <span class="text-sm font-normal text-navy">Open</span>
                </a>
            @endforeach
        </div>
    @endif

    @if (! empty($headers))
        @include('pages.table', ['headers' => $headers, 'rows' => $rows])
    @endif

    @foreach ($sections ?? [] as $section)
        <h3 class="mt-8 text-xl font-semibold">{{ $section['title'] }}</h3>
        @if (! empty($section['note']))
            <p class="mt-2 text-muted">{{ $section['note'] }}</p>
        @endif
        @include('pages.table', ['headers' => $section['headers'], 'rows' => $section['rows']])
    @endforeach

    @include('pages.forms')
@endsection
