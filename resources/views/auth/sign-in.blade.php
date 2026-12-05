@extends('layouts.guest')

@section('title', 'Sign in')

@section('content')
    <h1 class="text-2xl font-semibold">Sign in</h1>
    <p class="mt-2 text-sm text-muted">Access your school account.</p>
    @if (session('status'))
        <p class="mt-4 rounded-xl border border-line border-l-4 border-l-navy bg-panel px-3 py-2 text-sm">{{ session('status') }}</p>
    @endif

    <form class="mt-6 grid gap-4" method="post" action="{{ route('sign-in.store') }}">
        @csrf
        <label class="grid gap-1 text-sm font-medium">
            Email
            <input class="rounded-lg border border-line bg-white px-3 py-2 font-normal" name="login_name" type="email" value="{{ old('login_name') }}" required autofocus>
        </label>
        <label class="grid gap-1 text-sm font-medium">
            Password
            <input class="rounded-lg border border-line bg-white px-3 py-2 font-normal" name="password" type="password" required>
        </label>
        @error('login_name')
            <p class="text-sm text-[#8d2f2f]">{{ $message }}</p>
        @enderror
        <div class="flex flex-wrap items-center gap-3">
            <button class="rounded-lg bg-navy px-4 py-2 text-sm font-semibold text-white" type="submit">Sign in</button>
            <a class="text-sm font-semibold text-navy underline" href="{{ route('recover') }}">Forgot password</a>
        </div>
    </form>
@endsection
