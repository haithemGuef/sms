@php
    $containerFooter = ($configData['contentLayout'] === 'compact') ? 'container-xxl' : 'container-fluid';
@endphp
<footer class="content-footer footer bg-footer-theme">
    <div class="{{ $containerFooter }} d-flex flex-wrap justify-content-center py-2">
        <div class="text-center">© {{ now()->year }} School Management System</div>
    </div>
</footer>
