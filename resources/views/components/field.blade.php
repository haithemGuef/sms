@props(['field', 'disabled' => false, 'compact' => false])

@if ($field['type'] === 'checkbox')
    <label class="flex items-center gap-2 text-sm font-medium">
        <input class="h-4 w-4 rounded border-line" name="{{ $field['name'] }}" type="checkbox" value="1" @checked(old($field['name'])) @disabled($disabled)>
        {{ $field['label'] }}
    </label>
@else
    <label class="grid gap-1 text-sm font-medium {{ $compact ? 'min-w-40 flex-1' : '' }}">
        {{ $field['label'] }}
        @if ($field['type'] === 'select')
            <select class="rounded-lg border border-line bg-white px-3 py-2 font-normal" name="{{ $field['name'] }}" @required($field['required'] && ! $disabled) @disabled($disabled)>
                @unless ($field['required'])
                    <option value="">—</option>
                @endunless
                @foreach ($field['options'] as $value => $label)
                    <option value="{{ $value }}" @selected((string) old($field['name'], request($field['name'])) === (string) $value)>{{ $label }}</option>
                @endforeach
            </select>
        @elseif ($field['type'] === 'textarea')
            <textarea class="rounded-lg border border-line bg-white px-3 py-2 font-normal" name="{{ $field['name'] }}" rows="4" @required($field['required'] && ! $disabled) @disabled($disabled)>{{ old($field['name']) }}</textarea>
        @else
            <input
                class="rounded-lg border border-line bg-white px-3 py-2 font-normal"
                name="{{ $field['name'] }}"
                type="{{ $field['type'] }}"
                value="{{ $field['type'] === 'password' || $field['type'] === 'file' ? '' : old($field['name'], request($field['name'])) }}"
                @if ($field['type'] === 'number') min="0" step="0.01" @endif
                @required($field['required'] && ! $disabled)
                @disabled($disabled)
            >
        @endif
    </label>
@endif
