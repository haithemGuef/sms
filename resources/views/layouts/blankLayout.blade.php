@php
    $pageConfigs = ['myLayout' => 'blank'];
    Helper::updatePageConfig($pageConfigs);
    $configData = Helper::appClasses();
    $configData['layout'] = 'blank';
    $customizerHidden = 'customizer-hide';
@endphp
@extends('layouts.commonMaster')

@section('layoutContent')
    @yield('content')
@endsection
