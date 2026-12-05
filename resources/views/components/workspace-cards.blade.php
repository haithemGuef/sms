@props(['items'])

<div class="grid gap-3 sm:grid-cols-2">
    @foreach ($items as $item)
        <a class="group flex items-center justify-between rounded-2xl border border-line bg-paper px-5 py-4 shadow-sm hover:border-navy" href="{{ $item['url'] }}">
            <span class="font-semibold">{{ $item['label'] }}</span>
            <span class="text-sm text-navy">Open</span>
        </a>
    @endforeach
</div>
