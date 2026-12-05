<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'School Management System')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body
    class="min-h-screen bg-desk text-ink"
    data-has-errors="{{ $errors->any() ? '1' : '0' }}"
    data-old="{{ e(json_encode(collect(old())->except(['password'])->all())) }}"
>
    <x-sidebar />
    <div class="md:pl-64">
        <x-navbar />
        <main class="px-4 py-6 md:px-8">
            <x-flash />
            @yield('content')
        </main>
    </div>
</body>
</html>
