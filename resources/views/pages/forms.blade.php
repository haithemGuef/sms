@foreach ($forms ?? [] as $form)
    <form class="mt-6 grid gap-3 border border-line bg-white p-4" method="{{ $form['method'] }}" action="{{ $form['action'] }}" @if (($form['method'] ?? 'post') !== 'get') @endif @if (collect($form['fields'])->contains(fn ($field) => $field['type'] === 'file')) enctype="multipart/form-data" @endif>
        @if (($form['method'] ?? 'post') !== 'get')
            @csrf
        @endif
        <h3 class="font-semibold">{{ $form['title'] }}</h3>
        @foreach ($form['fields'] as $field)
            <label class="grid gap-1 text-sm font-semibold">
                {{ $field['label'] }}
                @if ($field['type'] === 'select')
                    <select class="border border-[#c9c1b4] bg-white px-3 py-2 font-normal" name="{{ $field['name'] }}" @required($field['required'] && empty($form['disabled'])) @disabled(! empty($form['disabled']))>
                        @unless ($field['required'])
                            <option value="">—</option>
                        @endunless
                        @foreach ($field['options'] as $value => $label)
                            <option value="{{ $value }}" @selected((string) old($field['name'], request($field['name'])) === (string) $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                @elseif ($field['type'] === 'textarea')
                    <textarea class="border border-[#c9c1b4] bg-white px-3 py-2 font-normal" name="{{ $field['name'] }}" rows="4" @required($field['required'] && empty($form['disabled'])) @disabled(! empty($form['disabled']))>{{ old($field['name']) }}</textarea>
                @elseif ($field['type'] === 'checkbox')
                    <input class="h-4 w-4" name="{{ $field['name'] }}" type="checkbox" value="1" @checked(old($field['name'])) @disabled(! empty($form['disabled']))>
                @else
                    <input class="border border-[#c9c1b4] bg-white px-3 py-2 font-normal" name="{{ $field['name'] }}" type="{{ $field['type'] }}" value="{{ $field['type'] === 'password' || $field['type'] === 'file' ? '' : old($field['name'], request($field['name'])) }}" @if ($field['type'] === 'number') min="0" step="0.01" @endif @required($field['required'] && empty($form['disabled'])) @disabled(! empty($form['disabled']))>
                @endif
            </label>
        @endforeach
        @if (! empty($form['reason']))
            <p class="text-sm text-muted">{{ $form['reason'] }}</p>
        @endif
        <button class="w-fit bg-navy px-3 py-2 text-white disabled:opacity-50" type="submit" @disabled(! empty($form['disabled']))>{{ $form['submit'] }}</button>
    </form>
@endforeach
