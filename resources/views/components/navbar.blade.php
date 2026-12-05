@php
    $name = $account->person->preferred_name;
    $roles = $account->roles->pluck('role_name')->join(' · ');
    $initials = collect(preg_split('/\s+/', trim($name)) ?: [])
        ->filter()
        ->take(2)
        ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
        ->join('');
@endphp

<header class="sticky top-0 z-20 flex h-16 items-center justify-between gap-3 border-b border-line bg-paper/95 px-4 backdrop-blur md:px-8">
    <div class="flex items-center gap-3">
        <button id="sidebar-toggle" class="rounded-lg border border-line px-3 py-2 text-sm font-semibold md:hidden" type="button" aria-controls="sidebar" aria-expanded="false">
            Menu
        </button>
        <p class="hidden text-sm font-semibold text-navy sm:block">School Management System</p>
    </div>
    <div class="flex items-center gap-3">
        <div class="text-right">
            <p class="text-sm font-semibold leading-tight">{{ $name }}</p>
            <p class="max-w-48 truncate text-xs text-muted" title="{{ $roles }}">{{ $roles }}</p>
        </div>
        <span class="grid h-10 w-10 place-items-center rounded-full bg-navy text-sm font-semibold text-white" aria-hidden="true">{{ $initials }}</span>
        <form method="post" action="{{ route('sign-out') }}">
            @csrf
            <button class="rounded-lg border border-line bg-white px-3 py-2 text-sm font-semibold text-navy hover:bg-panel" type="submit">Sign out</button>
        </form>
    </div>
</header>
