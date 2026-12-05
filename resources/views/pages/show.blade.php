@extends('layouts.sms')

@section('title', $title)

@section('content')
    <p class="text-xs tracking-wide text-muted uppercase">{{ $role }}</p>
    <h2 class="mt-2 text-3xl font-semibold">{{ $title }}</h2>
    <p class="mt-2 max-w-2xl text-muted">{{ $lead }}</p>

    @if (! empty($note))
        <p class="mt-4 border-l-4 border-navy bg-panel px-3 py-2">{{ $note }}</p>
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
        <div class="mt-6 overflow-x-auto">
            <table class="w-full border-collapse bg-white text-sm">
                <thead>
                    <tr>
                        @foreach ($headers as $header)
                            <th class="border-b border-line bg-panel px-3 py-2 text-left">{{ $header }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $row)
                        <tr>
                            @foreach ($row as $cell)
                                <td class="border-b border-line px-3 py-2">{{ $cell }}</td>
                            @endforeach
                        </tr>
                    @empty
                        <tr>
                            <td class="px-3 py-4 text-muted" colspan="{{ count($headers) }}">No rows yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @endif
@endsection
