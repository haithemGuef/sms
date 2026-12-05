@props(['field', 'disabled' => false, 'compact' => false])
@php $fieldId = 'field-'.$field['name'].'-'.substr(uniqid(), -8); @endphp

@if ($field['type'] === 'checkbox')
    <div class="form-check {{ $compact ? '' : 'mb-3' }}">
        <input class="form-check-input" id="{{ $fieldId }}" name="{{ $field['name'] }}" type="checkbox" value="1" @checked(old($field['name'])) @disabled($disabled)>
        <label class="form-check-label" for="{{ $fieldId }}">{{ $field['label'] }}</label>
    </div>
@else
    <div class="{{ $compact ? 'flex-grow-1' : 'mb-3' }}">
        <label class="form-label" for="{{ $fieldId }}">{{ $field['label'] }}</label>
        @if ($field['type'] === 'select')
            <select class="form-select" id="{{ $fieldId }}" name="{{ $field['name'] }}" @required($field['required'] && ! $disabled) @disabled($disabled)>
                @unless ($field['required'])
                    <option value="">Select</option>
                @endunless
                @foreach ($field['options'] as $value => $label)
                    <option value="{{ $value }}" @selected((string) old($field['name'], request($field['name'])) === (string) $value)>{{ $label }}</option>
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
