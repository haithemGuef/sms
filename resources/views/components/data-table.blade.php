@props(['headers', 'rows' => [], 'forms' => [], 'title' => null, 'note' => null])

<div class="card mb-4">
    @if ($title || $note)
        <div class="card-header border-bottom">
            @if ($title)
                <h5 class="card-title mb-0">{{ $title }}</h5>
            @endif
            @if ($note)
                <p class="mb-0 mt-1 text-muted">{{ $note }}</p>
            @endif
        </div>
    @endif
    <div class="card-datatable table-responsive">
        <table class="table table-bordered sms-datatable" data-actions="{{ count($forms) ? '1' : '0' }}">
            <thead>
                <tr>
                    @foreach ($headers as $header)
                        <th>{{ $header }}</th>
                    @endforeach
                    @if (count($forms))
                        <th class="text-end">Actions</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @foreach ($rows as $row)
                    @php
                        $cells = is_array($row) && array_key_exists('cells', $row) ? $row['cells'] : $row;
                        $bind = is_array($row) && isset($row['bind']) ? $row['bind'] : [];
                        $rowForms = collect($forms)->filter(fn ($form) => isset($bind[$form['bind']]) && $bind[$form['bind']] !== '');
                    @endphp
                    <tr>
                        @foreach ($cells as $cell)
                            <td>
                                @if (is_array($cell) && isset($cell['url']))
                                    <a class="fw-medium" href="{{ $cell['url'] }}">{{ $cell['label'] }}</a>
                                @else
                                    @php $badge = is_scalar($cell) ? \App\Helpers\Helpers::badge((string) $cell) : null; @endphp
                                    @if ($badge)
                                        <span class="badge {{ $badge }}">{{ $cell }}</span>
                                    @else
                                        {{ $cell }}
                                    @endif
                                @endif
                            </td>
                        @endforeach
                        @if (count($forms))
                            <td class="text-end text-nowrap">
                                <div class="dropdown">
                                    <button class="btn p-0 dropdown-toggle hide-arrow" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                        <i class="bx bx-dots-vertical-rounded"></i>
                                    </button>
                                    <div class="dropdown-menu dropdown-menu-end">
                                        @forelse ($rowForms as $form)
                                            <button
                                                class="dropdown-item"
                                                type="button"
                                                data-open-modal="{{ \App\School\Ui::modalId($form) }}"
                                                data-fill="{{ e(json_encode($bind)) }}"
                                            >{{ $form['label'] ?? $form['title'] }}</button>
                                        @empty
                                            <span class="dropdown-item-text text-muted">No actions</span>
                                        @endforelse
                                    </div>
                                </div>
                            </td>
                        @endif
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
