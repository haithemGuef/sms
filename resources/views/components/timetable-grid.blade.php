@props(['timetable', 'forms' => [], 'title' => null, 'note' => null])

<div class="card mb-4">
    @if ($title || $note || ! empty($timetable['download']))
        <div class="card-header border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                @if ($title)
                    <h5 class="card-title mb-0">{{ __($title) }}</h5>
                @endif
                @if ($note)
                    <p class="mb-0 mt-1 text-muted">{{ __($note) }}</p>
                @endif
            </div>
            @if (! empty($timetable['download']))
                <a class="btn btn-primary" href="{{ $timetable['download'] }}">{{ __('Download PDF') }}</a>
            @endif
        </div>
    @endif
    <div class="table-responsive">
        <table class="table table-bordered align-middle mb-0 sms-timetable">
            <thead>
                <tr>
                    <th></th>
                    @foreach ($timetable['hours'] as $hour)
                        <th class="text-center" style="min-width: 7rem;">
                            @if ($hour['break'])
                                {{ __('Break') }}
                                <div class="fw-normal text-muted">{{ $hour['time'] }}</div>
                            @else
                                {{ $hour['time'] }}
                            @endif
                        </th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach ($timetable['days'] as $day)
                    <tr>
                        <th class="text-nowrap">{{ __($day) }}</th>
                        @foreach ($timetable['hours'] as $hour)
                            @php $entries = $timetable['cells'][$day][$hour['time']] ?? []; @endphp
                            <td @if ($hour['break']) style="background: rgba(67, 89, 113, 0.08);" @endif>
                                @foreach ($entries as $entry)
                                    @php
                                        $bind = $entry['bind'] ?? [];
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
                                    <div class="d-flex align-items-start justify-content-between gap-2 {{ $loop->last ? '' : 'mb-2' }}">
                                        <div>
                                            <div class="fw-medium">{{ $entry['text'] }}</div>
                                            @if (! empty($entry['state']))
                                                @php $badge = \App\Helpers\Helpers::badge($entry['state']); @endphp
                                                <span class="badge {{ $badge }}">{{ __($entry['state']) }}</span>
                                            @endif
                                        </div>
                                        @if ($rowForms->isNotEmpty())
                                            <div class="dropdown">
                                                <button class="btn p-0 dropdown-toggle hide-arrow" type="button" data-bs-toggle="dropdown" data-bs-popper-config='@json(['strategy' => 'fixed'])' aria-expanded="false">
                                                    <i class="bx bx-dots-vertical-rounded"></i>
                                                </button>
                                                <div class="dropdown-menu dropdown-menu-end">
                                                    @foreach ($rowForms as $form)
                                                        <button
                                                            class="dropdown-item"
                                                            type="button"
                                                            data-open-modal="{{ \App\School\Ui::modalId($form) }}"
                                                            data-fill="{{ json_encode($bind) }}"
                                                        >{{ __($form['label'] ?? $form['title']) }}</button>
                                                    @endforeach
                                                </div>
                                            </div>
                                        @endif
                                    </div>
                                @endforeach
                            </td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
