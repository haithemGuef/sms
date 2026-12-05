@extends('layouts.blankLayout')

@section('title', __('Sign in'))

@section('page-style')
    <link rel="stylesheet" href="{{ asset('assets/vendor/css/pages/page-auth.css') }}">
@endsection

@section('content')
    <div class="container-xxl">
        <div class="authentication-wrapper authentication-basic container-p-y">
            <div class="authentication-inner">
                <div class="card">
                    <div class="card-body">
                        <div class="d-flex justify-content-end">
                            <x-language-switch />
                        </div>
                        <div class="app-brand justify-content-center">
                            <a href="{{ route('sign-in') }}" class="app-brand-link gap-2">
                                <span class="app-brand-logo demo">
                                    <img src="{{ asset('assets/img/logo/logo.png') }}" alt="{{ config('app.name') }}" width="40" height="40">
                                </span>
                                <span class="app-brand-text demo text-body fw-bold">{{ config('app.name') }}</span>
                            </a>
                        </div>
                        <h4 class="mb-2">{{ __('Welcome') }}</h4>
                        <p class="mb-4">{{ __('Sign in to your school account.') }}</p>
                        @if (session('status'))
                            <div class="alert alert-primary" role="alert">{{ __(session('status')) }}</div>
                        @endif
                        <form id="formAuthentication" method="post" action="{{ route('sign-in.store') }}">
                            @csrf
                            <div class="mb-3">
                                <label class="form-label" for="login_name">{{ __('Email') }}</label>
                                <input class="form-control" id="login_name" name="login_name" type="email" value="{{ old('login_name') }}" placeholder="{{ __('Enter your email') }}" autofocus required>
                            </div>
                            <div class="mb-3 form-password-toggle">
                                <label class="form-label" for="password">{{ __('Password') }}</label>
                                <div class="input-group input-group-merge">
                                    <input class="form-control" id="password" name="password" type="password" placeholder="············" required>
                                    <span class="input-group-text cursor-pointer"><i class="bx bx-hide"></i></span>
                                </div>
                            </div>
                            @error('login_name')
                                <div class="alert alert-danger">{{ __($message) }}</div>
                            @enderror
                            <div class="mb-3">
                                <button class="btn btn-primary d-grid w-100" type="submit">{{ __('Sign in') }}</button>
                            </div>
                        </form>
                        <p class="text-center mb-0">
                            <a href="{{ route('recover') }}"><span>{{ __('Forgot password') }}</span></a>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
