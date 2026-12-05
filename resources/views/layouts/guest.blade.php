<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'School Management System')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="grid min-h-screen place-items-center bg-desk px-4 py-10 text-ink">
    <main class="w-full max-w-md">
        <p class="text-xs font-semibold tracking-[0.16em] text-muted uppercase">School Management System</p>
        <div class="mt-4 rounded-2xl border border-line bg-paper p-6 shadow-sm md:p-8">
            @yield('content')
        </div>
    </main>
</body>
</html>
