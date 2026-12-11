@props(['field', 'disabled' => false, 'compact' => false])
@php $fieldId = 'field-'.$field['name'].'-'.substr(uniqid(), -8); @endphp

@if ($field['type'] === 'hidden')
    <input type="hidden" name="{{ $field['name'] }}" value="{{ old($field['name'], $field['value'] ?? '') }}">
@elseif ($field['type'] === 'summary')
    <div class="border rounded p-3 mb-3">
        <div class="row g-3">
            @foreach (['summary_student' => 'Student', 'summary_lesson' => 'Lesson', 'summary_when' => 'When', 'summary_status' => 'Status', 'summary_proposed' => 'Proposed status'] as $name => $label)
                <div class="col-sm-6 {{ $name === 'summary_proposed' ? 'd-none' : '' }}" data-summary-row="{{ $name }}">
                    <small class="text-muted d-block">{{ __($label) }}</small>
                    <div class="fw-medium" data-fill-text="{{ $name }}">—</div>
                </div>
            @endforeach
        </div>
    </div>
@elseif ($field['type'] === 'static')
    <div class="mb-3">
        <label class="form-label" for="{{ $fieldId }}">{{ __($field['label']) }}</label>
        <input class="form-control" id="{{ $fieldId }}" name="{{ $field['name'] }}" value="{{ old($field['name']) }}" readonly>
    </div>
@elseif ($field['type'] === 'checkbox')
    <div class="form-check {{ $compact ? '' : 'mb-3' }}">
        <input class="form-check-input" id="{{ $fieldId }}" name="{{ $field['name'] }}" type="checkbox" value="1" @checked(old($field['name'])) @disabled($disabled)>
        <label class="form-check-label" for="{{ $fieldId }}">{{ __($field['label']) }}</label>
    </div>
@else
    <div class="{{ $compact ? 'flex-grow-1' : 'mb-3' }}">
        <label class="form-label" for="{{ $fieldId }}">{{ __($field['label']) }}</label>
        @if ($field['type'] === 'select')
            @php
                $options = $field['options'] instanceof \Illuminate\Support\Collection ? $field['options']->all() : (array) $field['options'];
            @endphp
            <select class="form-select" id="{{ $fieldId }}" name="{{ $field['name'] }}{{ ! empty($field['multiple']) ? '[]' : '' }}" @if (! empty($field['multiple'])) multiple size="6" @endif @if (! empty($field['choices'])) data-choices="{{ $field['choices'] }}" @endif @if (! empty($field['search'])) data-search="1" @endif @required($field['required'] && ! $disabled) @disabled($disabled)>
                @unless ($field['required'] || array_key_exists('', $options))
                    <option value="">{{ __('Select') }}</option>
                @endunless
                @foreach ($options as $value => $label)
                    <option value="{{ $value }}" @selected((string) old($field['name'], request($field['name'])) === (string) $value)>{{ __($label) }}</option>
                @endforeach
            </select>
        @elseif ($field['type'] === 'textarea')
            <textarea class="form-control" id="{{ $fieldId }}" name="{{ $field['name'] }}" rows="4" @required($field['required'] && ! $disabled) @disabled($disabled)>{{ old($field['name']) }}</textarea>
        @elseif ($field['type'] === 'password')
            <div class="input-group input-group-merge form-password-toggle">
                <input class="form-control" id="{{ $fieldId }}" name="{{ $field['name'] }}" type="password" @required($field['required'] && ! $disabled) @disabled($disabled)>
                <span class="input-group-text cursor-pointer"><i class="bx bx-hide"></i></span>
            </div>
        @else
            <input
                class="form-control"
                id="{{ $fieldId }}"
                name="{{ $field['name'] }}"
                type="{{ $field['type'] }}"
                value="{{ $field['type'] === 'file' ? '' : old($field['name'], request($field['name'])) }}"
                @if ($field['type'] === 'number') min="0" step="0.01" @endif
                @required($field['required'] && ! $disabled)
                @disabled($disabled)
            >
        @endif
    </div>
@endif
