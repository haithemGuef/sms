<script src="{{ asset('assets/vendor/js/helpers.js') }}"></script>
<script src="{{ asset('assets/vendor/js/template-customizer.js') }}"></script>
<script src="{{ asset('assets/js/config.js') }}"></script>
@if ($configData['hasCustomizer'])
<script>
    window.templateCustomizer = new TemplateCustomizer({
        cssPath: '{{ asset('assets/vendor/css'.$configData['rtlSupport']) }}/',
        themesPath: '{{ asset('assets/vendor/css'.$configData['rtlSupport']) }}/',
        defaultStyle: '{{ $configData['styleOpt'] }}',
        defaultShowDropdownOnHover: '{{ $configData['showDropdownOnHover'] ? 'true' : 'false' }}',
        displayCustomizer: '{{ $configData['displayCustomizer'] ? 'true' : 'false' }}',
        lang: '{{ app()->getLocale() }}',
        controls: @json($configData['customizerControls'])
    });
</script>
@endif
