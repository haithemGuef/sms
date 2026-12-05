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
                        <td class="border-b border-line px-3 py-2">
                            @if (is_array($cell) && isset($cell['url']))
                                <a class="text-navy underline" href="{{ $cell['url'] }}">{{ $cell['label'] }}</a>
                            @else
                                {{ $cell }}
                            @endif
                        </td>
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
