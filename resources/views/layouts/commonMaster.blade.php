@php
    $configData = $configData ?? Helper::appClasses();
    $menuFixed = ($configData['layout'] === 'vertical') ? ($menuFixed ?? '') : '';
    $navbarType = $configData['navbarType'] ?? '';
    $contentLayout = (isset($container) ? (($container === 'container-xxl') ? 'layout-compact' : 'layout-wide') : '');
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}"
    class="{{ $configData['style'] }}-style {{ $contentLayout }} {{ $navbarType }} {{ $menuFixed }} {{ $menuCollapsed ?? '' }} {{ $footerFixed ?? '' }} {{ $customizerHidden ?? '' }}"
    dir="{{ $configData['textDirection'] }}"
    data-theme="{{ $configData['theme'] }}"
    data-assets-path="{{ asset('assets') }}/"
    data-base-url="{{ url('/') }}"
    data-framework="laravel"
    data-template="{{ $configData['layout'] }}-menu-{{ $configData['theme'] }}-{{ $configData['style'] }}"
    data-has-errors="{{ $errors->any() ? '1' : '0' }}"
    data-old="{{ json_encode(collect(old())->except(['password'])->all()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no, minimum-scale=1.0, maximum-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', config('app.name')) | {{ config('app.name') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('assets/img/logo/logo.png') }}">
    @include('layouts.sections.styles')
    @include('layouts.sections.scriptsIncludes')
</head>
<body>
    @include('_partials.alert-message')
    @yield('layoutContent')
    @include('layouts.sections.scripts')
</body>
</html>
