<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700&family=Public+Sans:ital,wght@0,300;0,400;0,500;0,600;0,700;1,300;1,400;1,500;1,600;1,700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('assets/vendor/fonts/boxicons.css') }}">
<link rel="stylesheet" href="{{ asset('assets/vendor/fonts/fontawesome.css') }}">
<link rel="stylesheet" href="{{ asset('assets/vendor/fonts/flag-icons.css') }}">
<link rel="stylesheet" href="{{ asset('assets/vendor/css'.$configData['rtlSupport'].'/core.css') }}" class="template-customizer-core-css">
<link rel="stylesheet" href="{{ asset('assets/vendor/css'.$configData['rtlSupport'].'/'.$configData['theme'].'.css') }}" class="template-customizer-theme-css">
<link rel="stylesheet" href="{{ asset('assets/css/demo.css') }}">
<link rel="stylesheet" href="{{ asset('assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.css') }}">
<link rel="stylesheet" href="{{ asset('assets/vendor/libs/typeahead-js/typeahead.css') }}">
<link rel="stylesheet" href="{{ asset('assets/vendor/libs/datatables-bs5/datatables.bootstrap5.css') }}">
<link rel="stylesheet" href="{{ asset('assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.css') }}">
<link rel="stylesheet" href="{{ asset('assets/vendor/libs/datatables-buttons-bs5/buttons.bootstrap5.css') }}">
<link rel="stylesheet" href="{{ asset('assets/vendor/libs/select2/select2.css') }}">
<link rel="stylesheet" href="{{ asset('assets/vendor/libs/sweetalert2/sweetalert2.css') }}">
<link rel="stylesheet" href="{{ asset('assets/css/app.css') }}">
@if (file_exists(public_path('assets/css/colors.css')))
    <link rel="stylesheet" href="{{ asset('assets/css/colors.css') }}">
@endif
@yield('vendor-style')
@yield('page-style')
