@php
    $sections = isset($account) ? \App\School\Navigation::sections($account) : [];
@endphp
<aside id="layout-menu" class="layout-menu menu-vertical menu bg-menu-theme">
    <div class="app-brand demo">
        <a href="{{ route('home') }}" class="app-brand-link">
            <span class="app-brand-logo demo">
                <img src="{{ asset('assets/img/logo/logo.png') }}" alt="School" width="32" height="32">
            </span>
            <span class="app-brand-text demo menu-text fw-bold ms-2">School</span>
        </a>
        <a href="javascript:void(0);" class="layout-menu-toggle menu-link text-large ms-auto">
            <i class="bx bx-chevron-left bx-sm d-flex align-items-center justify-content-center"></i>
        </a>
    </div>
    <div class="menu-inner-shadow"></div>
    <ul class="menu-inner py-1">
        <li class="menu-item {{ request()->routeIs('home') ? 'active' : '' }}">
            <a href="{{ route('home') }}" class="menu-link">
                <i class="menu-icon tf-icons bx bx-home-circle"></i>
                <div>Home</div>
            </a>
        </li>
        @foreach ($sections as $section)
            @php
                $sectionActive = request()->routeIs($section['home']) || collect($section['links'])->contains(fn ($link) => request()->routeIs($link['active']));
            @endphp
            <li class="menu-item {{ $sectionActive ? 'active open' : '' }}">
                <a href="javascript:void(0);" class="menu-link menu-toggle">
                    <i class="menu-icon tf-icons bx {{ $section['icon'] }}"></i>
                    <div>{{ $section['title'] }}</div>
                </a>
                <ul class="menu-sub">
                    <li class="menu-item {{ request()->routeIs($section['home']) ? 'active' : '' }}">
                        <a href="{{ route($section['home']) }}" class="menu-link">
                            <div>Overview</div>
                        </a>
                    </li>
                    @foreach ($section['links'] as $link)
                        <li class="menu-item {{ request()->routeIs($link['active']) ? 'active' : '' }}">
                            <a href="{{ route($link['route']) }}" class="menu-link">
                                <div>{{ $link['label'] }}</div>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </li>
        @endforeach
    </ul>
</aside>
