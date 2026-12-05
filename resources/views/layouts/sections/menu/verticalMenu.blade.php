@php
    $sections = isset($account) ? \App\School\Navigation::sections($account) : [];
    $links = [];
    foreach ($sections as $section) {
        foreach ($section['links'] as $link) {
            $links[$link['route']] = $link;
        }
    }
    $roleNames = isset($account)
        ? $account->roles->pluck('role_name')->map(fn ($role) => __($role))->join(' · ')
        : '';
@endphp
<aside id="layout-menu" class="layout-menu menu-vertical menu bg-menu-theme">
    <div class="app-brand demo">
        <a href="{{ route('home') }}" class="app-brand-link">
            <span class="app-brand-logo demo">
                <img src="{{ asset('assets/img/logo/logo.png') }}" alt="{{ config('app.name') }}" width="32" height="32">
            </span>
            <span class="ms-2">
                <span class="app-brand-text demo menu-text fw-bold d-block">{{ config('app.name') }}</span>
                @if ($roleNames !== '')
                    <small class="app-brand-role">{{ $roleNames }}</small>
                @endif
            </span>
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
                <div>{{ __('Home') }}</div>
            </a>
        </li>
        @foreach ($links as $link)
            <li class="menu-item {{ request()->routeIs($link['active']) ? 'active' : '' }}">
                <a href="{{ route($link['route']) }}" class="menu-link">
                    <i class="menu-icon tf-icons bx {{ $link['icon'] }}"></i>
                    <div>{{ __($link['label']) }}</div>
                </a>
            </li>
        @endforeach
    </ul>
</aside>
