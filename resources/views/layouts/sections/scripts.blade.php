<script src="{{ asset('assets/vendor/libs/jquery/jquery.js') }}"></script>
<script src="{{ asset('assets/vendor/libs/popper/popper.js') }}"></script>
<script src="{{ asset('assets/vendor/js/bootstrap.js') }}"></script>
@isset($isMenu)
<script src="{{ asset('assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.js') }}"></script>
<script src="{{ asset('assets/vendor/libs/hammer/hammer.js') }}"></script>
<script src="{{ asset('assets/vendor/js/menu.js') }}"></script>
<script src="{{ asset('assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js') }}"></script>
<script src="{{ asset('assets/vendor/libs/sweetalert2/sweetalert2.js') }}"></script>
<script src="{{ asset('assets/js/main.js') }}"></script>
@endisset
<script>
    document.querySelectorAll('.sms-datatable').forEach((table) => {
        if (!window.jQuery || !window.jQuery.fn.DataTable) {
            return;
        }
        const hasActions = table.dataset.actions === '1';
        window.jQuery(table).DataTable({
            responsive: true,
            order: [],
            columnDefs: hasActions ? [{ targets: -1, orderable: false, searchable: false }] : [],
            language: {
                search: '',
                searchPlaceholder: 'Search',
                lengthMenu: '_MENU_',
                emptyTable: 'No rows yet.'
            }
        });
    });

    function openSchoolModal(id, fill) {
        const modal = document.getElementById(id);
        const form = modal?.querySelector('form');
        if (!modal || !form || typeof bootstrap === 'undefined') {
            return;
        }
        form.reset();
        Object.entries(fill || {}).forEach(([name, value]) => {
            const field = form.querySelector(`[name="${CSS.escape(name)}"]`);
            if (!field || field.type === 'file') {
                return;
            }
            if (field.type === 'checkbox') {
                field.checked = value === true || value === 1 || value === '1';
                return;
            }
            field.value = value ?? '';
        });
        bootstrap.Modal.getOrCreateInstance(modal).show();
    }

    document.addEventListener('click', (event) => {
        const opener = event.target.closest('[data-open-modal]');
        if (opener) {
            const fill = opener.dataset.fill ? JSON.parse(opener.dataset.fill) : {};
            openSchoolModal(opener.dataset.openModal, fill);
            return;
        }
        const toggle = event.target.closest('.form-password-toggle .input-group-text');
        if (toggle) {
            const input = toggle.parentElement.querySelector('input');
            const icon = toggle.querySelector('i');
            if (!input) {
                return;
            }
            const hidden = input.type === 'password';
            input.type = hidden ? 'text' : 'password';
            icon?.classList.toggle('bx-hide', !hidden);
            icon?.classList.toggle('bx-show', hidden);
        }
    });

    const oldValues = JSON.parse(document.documentElement.dataset.old || '{}');
    if (document.documentElement.dataset.hasErrors === '1' && Object.keys(oldValues).length) {
        let best = null;
        let bestHits = 0;
        document.querySelectorAll('.modal').forEach((modal) => {
            const names = [...modal.querySelectorAll('[name]')].map((field) => field.name);
            const hits = names.filter((name) => oldValues[name] !== undefined && oldValues[name] !== '' && name !== 'password').length;
            if (hits > bestHits) {
                best = modal;
                bestHits = hits;
            }
        });
        if (best) {
            openSchoolModal(best.id, oldValues);
        }
    }
</script>
@yield('vendor-script')
@yield('page-script')
