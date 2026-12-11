<script src="{{ asset('assets/vendor/libs/jquery/jquery.js') }}"></script>
<script src="{{ asset('assets/vendor/libs/select2/select2.js') }}"></script>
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
            columnDefs: hasActions ? [{ targets: -1, orderable: false, searchable: false, responsivePriority: 1 }] : [],
            language: {
                search: '',
                searchPlaceholder: @json(__('Search')),
                lengthMenu: '_MENU_',
                emptyTable: @json(__('No rows yet.')),
                info: @json(__('Showing _START_ to _END_ of _TOTAL_')),
                infoEmpty: @json(__('Showing 0 to 0 of 0')),
                paginate: {
                    previous: @json(__('Previous')),
                    next: @json(__('Next'))
                }
            }
        });
    });

    function placeRowMenu(toggle) {
        const dropdown = window.bootstrap?.Dropdown?.getInstance(toggle);
        const menu = dropdown?._menu;
        if (!menu) {
            return;
        }
        if (dropdown._popper) {
            dropdown._popper.destroy();
            dropdown._popper = null;
        }
        menu.style.position = 'fixed';
        menu.style.transform = 'none';
        menu.style.margin = '0';
        menu.style.right = 'auto';
        menu.style.bottom = 'auto';
        const rect = toggle.getBoundingClientRect();
        const width = menu.offsetWidth;
        const height = menu.offsetHeight;
        const rtl = document.documentElement.getAttribute('dir') === 'rtl';
        let top = rect.bottom + 2;
        if (top + height > window.innerHeight - 8 && rect.top > height) {
            top = Math.max(8, rect.top - height - 2);
        }
        let left = rtl ? rect.left : rect.right - width;
        left = Math.min(Math.max(8, left), window.innerWidth - width - 8);
        menu.style.top = top + 'px';
        menu.style.left = left + 'px';
        menu.style.zIndex = '1080';
    }

    document.addEventListener('shown.bs.dropdown', (event) => {
        const toggle = event.target;
        if (!(toggle instanceof HTMLElement) || (!toggle.closest('.sms-datatable') && !toggle.closest('.sms-timetable'))) {
            return;
        }
        placeRowMenu(toggle);
        requestAnimationFrame(() => placeRowMenu(toggle));
    });

    document.addEventListener('hidden.bs.dropdown', (event) => {
        const toggle = event.target;
        if (!(toggle instanceof HTMLElement) || (!toggle.closest('.sms-datatable') && !toggle.closest('.sms-timetable'))) {
            return;
        }
        const menu = window.bootstrap?.Dropdown?.getInstance(toggle)?._menu;
        if (!menu) {
            return;
        }
        ['position', 'transform', 'margin', 'right', 'bottom', 'top', 'left', 'zIndex'].forEach((name) => {
            menu.style[name] = '';
        });
    });

    function openSchoolModal(id, fill) {
        const modal = document.getElementById(id);
        const form = modal?.querySelector('form');
        if (!modal || !form || typeof bootstrap === 'undefined') {
            return;
        }
        form.reset();
        form.querySelectorAll('select[data-choices]').forEach((select) => {
            if (!select.dataset.choiceSnapshot) {
                select.dataset.choiceSnapshot = select.innerHTML;
            }
            const key = select.dataset.choices;
            if (!fill || !Object.prototype.hasOwnProperty.call(fill, key)) {
                select.innerHTML = select.dataset.choiceSnapshot;
                return;
            }
            const choices = fill[key];
            const entries = choices && !Array.isArray(choices) ? Object.entries(choices) : [];
            const blank = select.querySelector('option[value=""]');
            select.replaceChildren();
            if (!select.required) {
                const empty = document.createElement('option');
                empty.value = '';
                empty.textContent = blank ? blank.textContent : '';
                select.appendChild(empty);
            }
            entries.forEach(([value, label]) => {
                const option = document.createElement('option');
                option.value = value;
                option.textContent = label == null ? '' : String(label);
                select.appendChild(option);
            });
        });
        form.querySelectorAll('[data-fill-text]').forEach((node) => {
            const value = (fill || {})[node.dataset.fillText];
            const row = node.closest('[data-summary-row]');
            const shown = value !== undefined && value !== null && value !== '';
            node.textContent = shown ? value : '—';
            if (row && node.dataset.fillText === 'summary_proposed') {
                row.classList.toggle('d-none', !shown);
            }
        });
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
        form.querySelectorAll('select[data-search]').forEach((select) => {
            if (window.jQuery?.(select).data('select2')) {
                window.jQuery(select).trigger('change');
            }
        });
        bootstrap.Modal.getOrCreateInstance(modal).show();
    }

    document.querySelectorAll('select[data-search]').forEach((select) => {
        if (!window.jQuery?.fn.select2 || window.jQuery(select).data('select2')) {
            return;
        }
        const $select = window.jQuery(select);
        $select.wrap('<div class="position-relative"></div>').select2({
            width: '100%',
            dropdownParent: $select.parent(),
        });
    });

    document.addEventListener('click', (event) => {
        const opener = event.target.closest('[data-open-modal]');
        if (opener) {
            let fill = {};
            if (opener.dataset.fill) {
                try {
                    fill = JSON.parse(opener.dataset.fill);
                } catch (error) {
                    fill = {};
                }
            }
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
