@extends('layouts.guest')

@section('title', 'Account recovery')

@section('content')
    <h1 class="text-2xl font-semibold">Account recovery</h1>
    <p class="mt-2 text-sm text-muted">Request instructions to recover access to your account.</p>
    @if (session('status'))
        <p class="mt-4 rounded-xl border border-line border-l-4 border-l-navy bg-panel px-3 py-2 text-sm">{{ session('status') }}</p>
    @endif

    <form class="mt-6 grid gap-4" method="post" action="{{ route('recover.store') }}">
        @csrf
        <label class="grid gap-1 text-sm font-medium">
            Email
            <input class="rounded-lg border border-line bg-white px-3 py-2 font-normal" name="login_name" type="email" value="{{ old('login_name') }}" required autofocus>
        </label>
        <div class="flex flex-wrap items-center gap-3">
            <button class="rounded-lg bg-navy px-4 py-2 text-sm font-semibold text-white" type="submit">Send recovery instructions</button>
            <a class="text-sm font-semibold text-navy underline" href="{{ route('sign-in') }}">Back to sign in</a>
        </div>
    </form>
@endsection
