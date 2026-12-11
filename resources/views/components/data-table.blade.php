@props(['headers', 'rows' => [], 'forms' => [], 'title' => null, 'note' => null])
@php
    $hasLinks = collect($rows)->contains(fn ($row) => is_array($row) && ! empty($row['links']));
    $hasActions = count($forms) || $hasLinks;
@endphp

<div class="card mb-4">
    @if ($title || $note)
        <div class="card-header border-bottom">
            @if ($title)
                <h5 class="card-title mb-0">{{ __($title) }}</h5>
            @endif
            @if ($note)
                <p class="mb-0 mt-1 text-muted">{{ __($note) }}</p>
            @endif
        </div>
    @endif
    <div class="card-datatable table-responsive">
        <table class="table table-hover sms-datatable" data-actions="{{ $hasActions ? '1' : '0' }}">
            <thead>
                <tr>
                    @foreach ($headers as $header)
                        <th>{{ __($header) }}</th>
                    @endforeach
                    @if ($hasActions)
                        <th class="text-end">{{ __('Actions') }}</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @foreach ($rows as $row)
                    @php
                        $cells = is_array($row) && array_key_exists('cells', $row) ? $row['cells'] : $row;
                        $bind = is_array($row) && isset($row['bind']) ? $row['bind'] : [];
                        $links = is_array($row) && isset($row['links']) ? $row['links'] : [];
                        $rowForms = collect($forms)->filter(function ($form) use ($bind) {
                            if (! isset($bind[$form['bind']]) || $bind[$form['bind']] === '') {
                                return false;
                            }
                            foreach ($form['fields'] as $field) {
                                if (empty($field['choices'])) {
                                    continue;
                                }
                                $choices = $bind[$field['choices']] ?? [];
                                if (count(is_array($choices) ? $choices : []) === 0) {
                                    return false;
                                }
                            }

                            return true;
                        });
                    @endphp
                    <tr>
                        @foreach ($cells as $cell)
                            <td>
                                @if (is_array($cell) && isset($cell['url']))
                                    <a class="fw-medium" href="{{ $cell['url'] }}" @if (! empty($cell['target'])) target="{{ $cell['target'] }}" rel="noopener" @endif>{{ __($cell['label']) }}</a>
                                @else
                                    @php
                                        $text = \App\Helpers\Helpers::moment($cell);
                                        $badge = is_scalar($text) ? \App\Helpers\Helpers::badge((string) $text) : null;
                                    @endphp
                                    @if ($badge)
                                        <span class="badge {{ $badge }}">{{ __((string) $text) }}</span>
                                    @else
                                        {{ $text }}
                                    @endif
                                @endif
                            </td>
                        @endforeach
                        @if ($hasActions)
                            <td class="text-end text-nowrap">
                                <div class="dropdown">
                                    <button class="btn p-0 dropdown-toggle hide-arrow" type="button" data-bs-toggle="dropdown" data-bs-popper-config='@json(['strategy' => 'fixed'])' aria-expanded="false">
                                        <i class="bx bx-dots-vertical-rounded"></i>
                                    </button>
                                    <div class="dropdown-menu dropdown-menu-end">
                                        @foreach ($links as $link)
                                            <a class="dropdown-item" href="{{ $link['url'] }}" @if (! empty($link['target'])) target="{{ $link['target'] }}" rel="noopener" @endif>{{ __($link['label']) }}</a>
                                        @endforeach
                                        @forelse ($rowForms as $form)
                                            <button
                                                class="dropdown-item"
                                                type="button"
                                                data-open-modal="{{ \App\School\Ui::modalId($form) }}"
                                                data-fill="{{ json_encode($bind) }}"
                                            >{{ __($form['label'] ?? $form['title']) }}</button>
                                        @empty
                                            @if ($links === [])
                                                <span class="dropdown-item-text text-muted">{{ __('No actions') }}</span>
                                            @endif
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
