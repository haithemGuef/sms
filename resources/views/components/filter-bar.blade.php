@props(['forms'])

@if (count($forms))
<div class="mb-5 grid gap-3">
    @foreach ($forms as $form)
        <form class="flex flex-wrap items-end gap-3 rounded-2xl border border-line bg-paper p-4" method="get" action="{{ $form['action'] }}">
            @foreach ($form['fields'] as $field)
                <x-field :field="$field" :disabled="! empty($form['disabled'])" compact />
            @endforeach
            <button class="rounded-lg bg-navy px-3 py-2 text-sm font-semibold text-white" type="submit">{{ $form['submit'] }}</button>
        </form>
    @endforeach
</div>
@endif
