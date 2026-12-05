@props(['headers', 'rows' => [], 'forms' => [], 'title' => null, 'note' => null])

<section class="mb-6 overflow-hidden rounded-2xl border border-line bg-paper">
    @if ($title || $note)
        <div class="border-b border-line px-4 py-4">
            @if ($title)
                <h2 class="text-lg font-semibold">{{ $title }}</h2>
            @endif
            @if ($note)
                <p class="mt-1 text-sm text-muted">{{ $note }}</p>
            @endif
        </div>
    @endif
    <div class="overflow-x-auto">
        <table class="w-full border-collapse text-sm">
            <thead>
                <tr>
                    @foreach ($headers as $header)
                        <th class="border-b border-line bg-panel px-4 py-3 text-left text-xs font-semibold tracking-wide text-muted uppercase">{{ $header }}</th>
                    @endforeach
                    @if (count($forms))
                        <th class="border-b border-line bg-panel px-4 py-3 text-right text-xs font-semibold tracking-wide text-muted uppercase">Actions</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @forelse ($rows as $row)
                    @php
                        $cells = is_array($row) && array_key_exists('cells', $row) ? $row['cells'] : $row;
                        $bind = is_array($row) && isset($row['bind']) ? $row['bind'] : [];
                        $rowForms = collect($forms)->filter(fn ($form) => isset($bind[$form['bind']]) && $bind[$form['bind']] !== '');
                    @endphp
                    <tr class="hover:bg-panel/60">
                        @foreach ($cells as $cell)
                            <td class="border-b border-line px-4 py-3 align-middle">
                                @if (is_array($cell) && isset($cell['url']))
                                    <a class="font-semibold text-navy underline decoration-line underline-offset-2" href="{{ $cell['url'] }}">{{ $cell['label'] }}</a>
                                @else
                                    {{ $cell }}
                                @endif
                            </td>
                        @endforeach
                        @if (count($forms))
                            <td class="border-b border-line px-4 py-3 text-right whitespace-nowrap">
                                @forelse ($rowForms as $form)
                                    <button
                                        class="ml-1 rounded-lg border border-line bg-white px-2.5 py-1.5 text-xs font-semibold text-navy hover:bg-panel {{ ! empty($form['disabled']) ? 'opacity-60' : '' }}"
                                        type="button"
                                        data-open-modal="{{ \App\School\Ui::modalId($form) }}"
                                        data-fill="{{ e(json_encode($bind)) }}"
                                        @if (! empty($form['reason'])) title="{{ $form['reason'] }}" @endif
                                    >{{ $form['label'] ?? $form['title'] }}</button>
                                @empty
                                    <span class="text-muted">—</span>
                                @endforelse
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr>
                        <td class="px-4 py-8 text-center text-muted" colspan="{{ count($headers) + (count($forms) ? 1 : 0) }}">No rows yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
