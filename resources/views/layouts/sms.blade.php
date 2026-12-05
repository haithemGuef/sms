<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'School Management System')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-desk text-ink">
    <div class="grid min-h-screen grid-cols-1 md:grid-cols-[280px_1fr]">
        <aside class="border-b border-line bg-[#f7f4ee] px-4 py-6 md:sticky md:top-0 md:h-screen md:overflow-auto md:border-r md:border-b-0">
            <p class="text-xs tracking-wide text-muted uppercase">School Management System</p>
            <h1 class="mt-2 text-xl font-semibold">{{ $account->person->preferred_name ?? 'Sign in' }}</h1>
            @isset($account)
                <p class="mt-1 text-sm text-muted">{{ $account->roles->pluck('role_name')->join(' · ') }}</p>
                <nav class="mt-6 grid gap-2 text-sm">
                    <a class="font-semibold text-navy" href="{{ route('home') }}">Workspaces</a>
                    <form method="post" action="{{ route('sign-out') }}">
                        @csrf
                        <button class="text-navy underline" type="submit">Sign out</button>
                    </form>
                </nav>
            @else
                <nav class="mt-6 grid gap-2 text-sm">
                    <a class="font-semibold text-navy" href="{{ route('sign-in') }}">Sign in</a>
                    <a class="text-navy underline" href="{{ route('recover') }}">Account recovery</a>
                </nav>
            @endisset
        </aside>
        <main class="px-4 py-8 md:px-10">
            <article class="mx-auto max-w-4xl bg-paper px-6 py-8 shadow-sm md:px-10">
                @if (session('status') && ! request()->routeIs('sign-in', 'recover'))
                    <p class="mb-4 border-l-4 border-navy bg-panel px-3 py-2">{{ session('status') }}</p>
                @endif
                @if ($errors->any())
                    <div class="mb-4 border-l-4 border-[#8d2f2f] bg-panel px-3 py-2 text-sm text-[#8d2f2f]">
                        @foreach ($errors->all() as $error)
                            <p>{{ $error }}</p>
                        @endforeach
                    </div>
                @endif
                @yield('content')
            </article>
        </main>
    </div>
</body>
</html>
