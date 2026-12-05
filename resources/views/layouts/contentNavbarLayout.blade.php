@php
    $configData = Helper::appClasses();
    $contentNavbar = true;
    $isNavbar = true;
    $isMenu = true;
    $isFooter = true;
    $container = $configData['contentLayout'] === 'compact' ? 'container-xxl' : 'container-fluid';
    $navbarDetached = 'navbar-detached';
    $menuFixed = $configData['menuFixed'];
    $navbarType = $configData['navbarType'];
    $footerFixed = $configData['footerFixed'];
    $menuCollapsed = $configData['menuCollapsed'];
@endphp
@extends('layouts.commonMaster')

@section('layoutContent')
    <div class="layout-wrapper layout-content-navbar">
        <div class="layout-container">
            @include('layouts.sections.menu.verticalMenu')
            <div class="layout-page">
                @include('layouts.sections.navbar.navbar')
                <div class="content-wrapper">
                    <div class="{{ $container }} flex-grow-1 container-p-y">
                        @yield('content')
                    </div>
                    @include('layouts.sections.footer.footer')
                    <div class="content-backdrop fade"></div>
                </div>
            </div>
        </div>
        <div class="layout-overlay layout-menu-toggle"></div>
        <div class="drag-target"></div>
    </div>
@endsection
