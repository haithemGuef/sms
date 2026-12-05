@php
    $sections = \App\School\Navigation::sections($account);
@endphp

<aside id="sidebar" class="fixed inset-y-0 left-0 z-40 flex w-64 max-md:-translate-x-full flex-col bg-navy text-white transition-transform">
    <a class="border-b border-white/10 px-5 py-5" href="{{ route('home') }}">
        <p class="text-[11px] font-semibold tracking-[0.18em] text-white/60 uppercase">School</p>
        <p class="mt-1 text-lg font-semibold leading-tight">Management</p>
    </a>
    <nav class="flex-1 overflow-y-auto px-3 py-4">
        <a
            class="mb-4 block rounded-lg px-3 py-2 text-sm {{ request()->routeIs('home') ? 'bg-white/15 font-semibold' : 'text-white/80 hover:bg-white/10' }}"
            href="{{ route('home') }}"
            @if (request()->routeIs('home')) aria-current="page" @endif
        >Home</a>

        @foreach ($sections as $section)
            <section class="mb-5">
                <a
                    class="block px-3 py-1 text-[11px] font-semibold tracking-[0.14em] uppercase {{ request()->routeIs($section['home']) ? 'text-white' : 'text-white/50 hover:text-white' }}"
                    href="{{ route($section['home']) }}"
                >{{ $section['title'] }}</a>
                <div class="mt-1 grid gap-0.5">
                    @foreach ($section['links'] as $link)
                        <a
                            class="rounded-lg px-3 py-2 text-sm {{ request()->routeIs($link['active']) ? 'bg-white/15 font-semibold' : 'text-white/80 hover:bg-white/10' }}"
                            href="{{ route($link['route']) }}"
                            @if (request()->routeIs($link['active'])) aria-current="page" @endif
                        >{{ $link['label'] }}</a>
                    @endforeach
                </div>
            </section>
        @endforeach
    </nav>
</aside>
<div id="sidebar-backdrop" class="fixed inset-0 z-30 hidden bg-ink/40 md:hidden"></div>
