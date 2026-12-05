function openModal(id, fill) {
    const dialog = document.getElementById(id);
    const form = dialog?.querySelector('form');
    if (!dialog || !form) {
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
    dialog.showModal();
}

document.addEventListener('click', (event) => {
    const opener = event.target.closest('[data-open-modal]');
    if (opener) {
        const fill = opener.dataset.fill ? JSON.parse(opener.dataset.fill) : {};
        openModal(opener.dataset.openModal, fill);
        return;
    }

    if (event.target.closest('[data-close-modal]')) {
        event.target.closest('dialog')?.close();
        return;
    }

    if (event.target instanceof HTMLDialogElement) {
        event.target.close();
    }
});

const sidebarHidden = 'max-md:-translate-x-full';

document.getElementById('sidebar-toggle')?.addEventListener('click', () => {
    const sidebar = document.getElementById('sidebar');
    sidebar?.classList.toggle(sidebarHidden);
    document.getElementById('sidebar-backdrop')?.classList.toggle('hidden');
    const expanded = sidebar?.classList.contains(sidebarHidden) === false;
    document.getElementById('sidebar-toggle')?.setAttribute('aria-expanded', expanded ? 'true' : 'false');
});

document.getElementById('sidebar-backdrop')?.addEventListener('click', () => {
    document.getElementById('sidebar')?.classList.add(sidebarHidden);
    document.getElementById('sidebar-backdrop')?.classList.add('hidden');
    document.getElementById('sidebar-toggle')?.setAttribute('aria-expanded', 'false');
});

document.querySelectorAll('#sidebar a').forEach((link) => {
    link.addEventListener('click', () => {
        document.getElementById('sidebar')?.classList.add(sidebarHidden);
        document.getElementById('sidebar-backdrop')?.classList.add('hidden');
        document.getElementById('sidebar-toggle')?.setAttribute('aria-expanded', 'false');
    });
});

const oldValues = JSON.parse(document.body.dataset.old || '{}');
if (document.body.dataset.hasErrors === '1' && Object.keys(oldValues).length) {
    let best = null;
    let bestHits = 0;
    document.querySelectorAll('dialog').forEach((dialog) => {
        const names = [...dialog.querySelectorAll('[name]')].map((field) => field.name);
        const hits = names.filter((name) => oldValues[name] !== undefined && oldValues[name] !== '' && name !== 'password').length;
        if (hits > bestHits) {
            best = dialog;
            bestHits = hits;
        }
    });
    if (best) {
        openModal(best.id, oldValues);
    }
}
