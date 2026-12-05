@props(['forms'])

@foreach ($forms as $form)
    @php
        $hasFile = collect($form['fields'])->contains(fn ($field) => $field['type'] === 'file');
    @endphp
    <dialog id="{{ \App\School\Ui::modalId($form) }}" class="w-[calc(100%-2rem)] max-w-lg rounded-2xl border-0 p-0 text-ink shadow-xl" aria-labelledby="{{ \App\School\Ui::modalId($form) }}-title">
        <form method="post" action="{{ $form['action'] }}" @if ($hasFile) enctype="multipart/form-data" @endif>
            @csrf
            <div class="flex items-start justify-between gap-4 border-b border-line px-5 py-4">
                <h2 id="{{ \App\School\Ui::modalId($form) }}-title" class="text-lg font-semibold">{{ $form['title'] }}</h2>
                <button class="rounded-lg px-2 py-1 text-sm text-muted hover:bg-panel" type="button" data-close-modal>Close</button>
            </div>
            <div class="grid gap-3 px-5 py-4">
                @foreach ($form['fields'] as $field)
                    <x-field :field="$field" :disabled="! empty($form['disabled'])" />
                @endforeach
                @if (! empty($form['reason']))
                    <p class="text-sm text-muted">{{ $form['reason'] }}</p>
                @endif
            </div>
            <div class="flex justify-end gap-2 border-t border-line px-5 py-4">
                <button class="rounded-lg border border-line bg-white px-3 py-2 text-sm font-semibold" type="button" data-close-modal>Cancel</button>
                <button class="rounded-lg bg-navy px-3 py-2 text-sm font-semibold text-white disabled:opacity-50" type="submit" @disabled(! empty($form['disabled']))>{{ $form['submit'] }}</button>
            </div>
        </form>
    </dialog>
@endforeach
