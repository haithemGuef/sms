@php
    $name = $account->person->preferred_name ?? 'Account';
    $roles = $account->roles->pluck('role_name')->map(fn ($role) => __($role))->join(' · ');
    $initials = collect(preg_split('/\s+/', trim($name)) ?: [])->filter()->take(2)->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->join('');
    $sections = \App\School\Navigation::sections($account);
@endphp
<nav class="layout-navbar {{ $containerNav ?? 'container-xxl' }} navbar navbar-expand-xl {{ $navbarDetached ?? 'navbar-detached' }} align-items-center bg-navbar-theme" id="layout-navbar">
    <div class="layout-menu-toggle navbar-nav align-items-xl-center me-3 me-xl-0 d-xl-none">
        <a class="nav-item nav-link px-0 me-xl-4" href="javascript:void(0)">
            <i class="bx bx-menu bx-sm"></i>
        </a>
    </div>
    <div class="navbar-nav-right d-flex align-items-center" id="navbar-collapse">
        <div class="navbar-nav align-items-center">
            <div class="nav-item d-flex align-items-center">
                <i class="bx bx-search bx-sm"></i>
                <input id="menu-search" class="form-control border-0 shadow-none" type="search" placeholder="{{ __('Search pages') }}" aria-label="{{ __('Search pages') }}">
            </div>
        </div>
        <ul class="navbar-nav flex-row align-items-center ms-auto">
            @if (($configData['hasCustomizer'] ?? false) === true)
                <li class="nav-item dropdown-style-switcher dropdown me-2 me-xl-0">
                    <a class="nav-link dropdown-toggle hide-arrow" href="javascript:void(0);" data-bs-toggle="dropdown">
                        <i class="bx bx-sm"></i>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end dropdown-styles">
                        <li><a class="dropdown-item" href="javascript:void(0);" data-theme="light"><span class="align-middle"><i class="bx bx-sun me-2"></i>{{ __('Light') }}</span></a></li>
                        <li><a class="dropdown-item" href="javascript:void(0);" data-theme="dark"><span class="align-middle"><i class="bx bx-moon me-2"></i>{{ __('Dark') }}</span></a></li>
                        <li><a class="dropdown-item" href="javascript:void(0);" data-theme="system"><span class="align-middle"><i class="bx bx-desktop me-2"></i>{{ __('System') }}</span></a></li>
                    </ul>
                </li>
            @endif
            <li class="nav-item dropdown-shortcuts navbar-dropdown dropdown me-2 me-xl-0">
                <a class="nav-link dropdown-toggle hide-arrow" href="javascript:void(0);" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false">
                    <i class="bx bx-grid-alt bx-sm"></i>
                </a>
                <div class="dropdown-menu dropdown-menu-end py-0">
                    <div class="dropdown-menu-header border-bottom">
                        <div class="dropdown-header d-flex align-items-center py-3">
                            <h5 class="text-body mb-0 me-auto">{{ __('Shortcuts') }}</h5>
                        </div>
                    </div>
                    <div class="dropdown-shortcuts-list scrollable-container">
                        @foreach ($sections as $section)
                            <div class="row row-bordered overflow-visible g-0">
                                @foreach (array_slice($section['links'], 0, 2) as $link)
                                    <div class="dropdown-shortcuts-item col">
                                        <span class="dropdown-shortcuts-icon bg-label-secondary rounded-circle mb-2">
                                            <i class="bx {{ $link['icon'] }} fs-4"></i>
                                        </span>
                                        <a href="{{ route($link['route']) }}" class="stretched-link">{{ __($link['label']) }}</a>
                                        <small class="text-muted mb-0">{{ __($section['title']) }}</small>
                                    </div>
                                @endforeach
                            </div>
                        @endforeach
                    </div>
                </div>
            </li>
            @php $notices = \App\School\Inbox::for($account); @endphp
            <li class="nav-item dropdown-notifications navbar-dropdown dropdown me-2 me-xl-1">
                <a class="nav-link dropdown-toggle hide-arrow" href="javascript:void(0);" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false">
                    <i class="bx bx-bell bx-sm"></i>
                    @if (count($notices))
                        <span class="badge bg-danger rounded-pill badge-notifications">{{ count($notices) }}</span>
                    @endif
                </a>
                <ul class="dropdown-menu dropdown-menu-end py-0">
                    <li class="dropdown-menu-header border-bottom">
                        <div class="dropdown-header d-flex align-items-center py-3">
                            <h5 class="text-body mb-0 me-auto">{{ __('Notifications') }}</h5>
                            @if (count($notices))
                                <form method="post" action="{{ route('notifications.read-all') }}">
                                    @csrf
                                    <button class="btn btn-sm btn-label-primary" type="submit">{{ __('Read all') }}</button>
                                </form>
                            @else
                                <span class="badge rounded-pill bg-label-primary">0</span>
                            @endif
                        </div>
                    </li>
                    <li class="dropdown-notifications-list scrollable-container">
                        <ul class="list-group list-group-flush">
                            @forelse ($notices as $notice)
                                <li class="list-group-item list-group-item-action dropdown-notifications-item">
                                    <div class="d-flex">
                                        <div class="flex-shrink-0 me-3">
                                            <div class="avatar">
                                                <span class="avatar-initial rounded-circle bg-label-{{ $notice['tone'] }}">
                                                    <i class="bx {{ $notice['icon'] }}"></i>
                                                </span>
                                            </div>
                                        </div>
                                        <div class="flex-grow-1">
                                            <h6 class="mb-1">{{ $notice['translate'] ? __($notice['title']) : $notice['title'] }}</h6>
                                            @if ($notice['body'] !== '')
                                                <p class="mb-1">{{ $notice['body'] }}</p>
                                            @endif
                                            <small class="text-muted">{{ $notice['when'] }}</small>
                                        </div>
                                        <form method="post" action="{{ route('notifications.read') }}" class="ms-2">
                                            @csrf
                                            <input type="hidden" name="kind" value="{{ $notice['kind'] }}">
                                            <input type="hidden" name="id" value="{{ $notice['id'] }}">
                                            <button class="btn btn-sm btn-text-primary" type="submit">{{ __('Read') }}</button>
                                        </form>
                                    </div>
                                </li>
                            @empty
                                <li class="list-group-item text-muted">{{ __('No notifications') }}</li>
                            @endforelse
                        </ul>
                    </li>
                </ul>
            </li>
            <li class="nav-item me-2 me-xl-0">
                <x-language-switch />
            </li>
            <li class="nav-item navbar-dropdown dropdown-user dropdown">
                <a class="nav-link dropdown-toggle hide-arrow" href="javascript:void(0);" data-bs-toggle="dropdown">
                    <div class="avatar avatar-online">
                        <span class="avatar-initial rounded-circle bg-label-primary">{{ $initials }}</span>
                    </div>
                </a>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li>
                        <a class="dropdown-item" href="{{ route('home') }}">
                            <div class="d-flex">
                                <div class="flex-shrink-0 me-3">
                                    <div class="avatar avatar-online">
                                        <span class="avatar-initial rounded-circle bg-label-primary">{{ $initials }}</span>
                                    </div>
                                </div>
                                <div class="flex-grow-1">
                                    <span class="fw-medium d-block">{{ $name }}</span>
                                    <small class="text-muted">{{ $roles }}</small>
                                </div>
                            </div>
                        </a>
                    </li>
                    <li><div class="dropdown-divider"></div></li>
                    <li>
                        <form method="post" action="{{ route('sign-out') }}">
                            @csrf
                            <button class="dropdown-item text-danger" type="submit">
                                <i class="bx bx-power-off me-2"></i>
                                <span class="align-middle">{{ __('Sign out') }}</span>
                            </button>
                        </form>
                    </li>
                </ul>
            </li>
        </ul>
    </div>
</nav>
<script>
    document.getElementById('menu-search')?.addEventListener('input', (event) => {
        const query = event.target.value.trim().toLowerCase();
        document.querySelectorAll('#layout-menu .menu-item').forEach((item) => {
            if (item.querySelector('.menu-sub')) {
                return;
            }
            const label = item.textContent.trim().toLowerCase();
            item.classList.toggle('d-none', query !== '' && !label.includes(query));
        });
    });
</script>
