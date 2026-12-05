@extends('layouts.sms')

@section('title', 'Sign in')

@section('content')
    <p class="text-xs tracking-wide text-muted uppercase">All account holders</p>
    <h2 class="mt-2 text-3xl font-semibold">Sign in</h2>
    <p class="mt-2 max-w-xl text-muted">Access your school account.</p>
    @if (session('status'))
        <p class="mt-4 border-l-4 border-navy bg-panel px-3 py-2">{{ session('status') }}</p>
    @endif

    <form class="mt-6 grid max-w-md gap-4" method="post" action="{{ route('sign-in.store') }}">
        @csrf
        <label class="grid gap-1 text-sm font-semibold">
            Email
            <input class="border border-[#c9c1b4] bg-white px-3 py-2 font-normal" name="login_name" type="email" value="{{ old('login_name') }}" required autofocus>
        </label>
        <label class="grid gap-1 text-sm font-semibold">
            Password
            <input class="border border-[#c9c1b4] bg-white px-3 py-2 font-normal" name="password" type="password" required>
        </label>
        @error('login_name')
            <p class="text-sm text-[#8d2f2f]">{{ $message }}</p>
        @enderror
        <div class="flex flex-wrap gap-3">
            <button class="bg-navy px-3 py-2 text-white" type="submit">Sign in</button>
            <a class="px-3 py-2 text-navy underline" href="{{ route('recover') }}">Forgot password</a>
        </div>
    </form>
@endsection
