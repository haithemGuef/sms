@extends('layouts.blankLayout')

@section('title', 'Sign in')

@section('page-style')
    <link rel="stylesheet" href="{{ asset('assets/vendor/css/pages/page-auth.css') }}">
@endsection

@section('content')
    <div class="container-xxl">
        <div class="authentication-wrapper authentication-basic container-p-y">
            <div class="authentication-inner">
                <div class="card">
                    <div class="card-body">
                        <div class="app-brand justify-content-center">
                            <a href="{{ route('sign-in') }}" class="app-brand-link gap-2">
                                <span class="app-brand-logo demo">
                                    <img src="{{ asset('assets/img/logo/logo.png') }}" alt="School" width="40" height="40">
                                </span>
                                <span class="app-brand-text demo text-body fw-bold">School</span>
                            </a>
                        </div>
                        <h4 class="mb-2">Welcome to School Management</h4>
                        <p class="mb-4">Sign in to your school account.</p>
                        @if (session('status'))
                            <div class="alert alert-primary" role="alert">{{ session('status') }}</div>
                        @endif
                        <form id="formAuthentication" method="post" action="{{ route('sign-in.store') }}">
                            @csrf
                            <div class="mb-3">
                                <label class="form-label" for="login_name">Email</label>
                                <input class="form-control" id="login_name" name="login_name" type="email" value="{{ old('login_name') }}" placeholder="Enter your email" autofocus required>
                            </div>
                            <div class="mb-3 form-password-toggle">
                                <label class="form-label" for="password">Password</label>
                                <div class="input-group input-group-merge">
                                    <input class="form-control" id="password" name="password" type="password" placeholder="············" required>
                                    <span class="input-group-text cursor-pointer"><i class="bx bx-hide"></i></span>
                                </div>
                            </div>
                            @error('login_name')
                                <div class="alert alert-danger">{{ $message }}</div>
                            @enderror
                            <div class="mb-3">
                                <button class="btn btn-primary d-grid w-100" type="submit">Sign in</button>
                            </div>
                        </form>
                        <p class="text-center mb-0">
                            <a href="{{ route('recover') }}"><span>Forgot password</span></a>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
