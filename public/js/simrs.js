document.addEventListener('DOMContentLoaded', () => {
    const sidebar = document.getElementById('simrsSidebar');
    const toggleBtn = document.getElementById('sidebarToggleBtn');

    if (toggleBtn && sidebar) {
        toggleBtn.addEventListener('click', () => {
            if (window.innerWidth < 992) {
                sidebar.classList.toggle('mobile-open');
            } else {
                sidebar.classList.toggle('collapsed');
            }
        });
    }

    // Live WIB Clock in topbar
    const clockEl = document.getElementById('simrsLiveClock');
    if (clockEl) {
        const updateClock = () => {
            const now = new Date();
            clockEl.textContent = now.toLocaleString('id-ID', {
                day: '2-digit',
                month: 'short',
                year: 'numeric',
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit',
            }) + ' WIB';
        };
        updateClock();
        setInterval(updateClock, 1000);
    }

    // Upcoming module notification
    document.querySelectorAll('[data-upcoming-module]').forEach((el) => {
        el.addEventListener('click', (e) => {
            e.preventDefault();
            const moduleName = el.getAttribute('data-upcoming-module');
            const stage = el.getAttribute('data-upcoming-stage');
            window.SimrsToast(
                `Modul "${moduleName}" dijadwalkan pada ${stage} sesuai roadmap pembangunan bertahap.`,
                'info'
            );
        });
    });

    // Show server flash toast automatically
    document.querySelectorAll('.simrs-auto-toast').forEach((toastEl) => {
        const toast = new bootstrap.Toast(toastEl, { delay: 5000 });
        toast.show();
    });

    // Lightweight offline-safe DataTable (search + column sort)
    document.querySelectorAll('table.simrs-datatable').forEach((table) => {
        const tbody = table.querySelector('tbody');
        if (!tbody) return;

        const wrapper = table.closest('.card-body, .table-responsive') || table.parentElement;
        const toolbar = document.createElement('div');
        toolbar.className = 'simrs-dt-toolbar no-print px-2 pt-2';

        const countSpan = document.createElement('span');
        countSpan.className = 'small text-muted';
        const allRows = Array.from(tbody.querySelectorAll('tr'));
        countSpan.textContent = `Menampilkan ${allRows.length} baris`;

        const searchInput = document.createElement('input');
        searchInput.type = 'search';
        searchInput.className = 'form-control form-control-sm';
        searchInput.style.maxWidth = '240px';
        searchInput.placeholder = 'Cari di tabel...';

        searchInput.addEventListener('input', () => {
            const q = searchInput.value.trim().toLowerCase();
            let visible = 0;
            allRows.forEach((tr) => {
                const match = tr.textContent.toLowerCase().includes(q);
                tr.style.display = match ? '' : 'none';
                if (match) visible++;
            });
            countSpan.textContent = `Menampilkan ${visible} dari ${allRows.length} baris`;
        });

        toolbar.appendChild(countSpan);
        toolbar.appendChild(searchInput);
        wrapper.parentNode.insertBefore(toolbar, wrapper);

        table.querySelectorAll('thead th').forEach((th, colIdx) => {
            th.classList.add('simrs-sortable');
            let asc = true;
            th.addEventListener('click', () => {
                const rows = Array.from(tbody.querySelectorAll('tr'));
                rows.sort((a, b) => {
                    const av = (a.children[colIdx]?.textContent || '').trim();
                    const bv = (b.children[colIdx]?.textContent || '').trim();
                    const an = parseFloat(av.replace(/[^\d.-]/g, ''));
                    const bn = parseFloat(bv.replace(/[^\d.-]/g, ''));
                    if (!Number.isNaN(an) && !Number.isNaN(bn) && /[\d]/.test(av) && /[\d]/.test(bv)) {
                        return asc ? an - bn : bn - an;
                    }
                    return asc ? av.localeCompare(bv, 'id') : bv.localeCompare(av, 'id');
                });
                asc = !asc;
                rows.forEach((r) => tbody.appendChild(r));
            });
        });
    });

    // Toggle period filter inputs
    document.querySelectorAll('[data-period-mode-select]').forEach((select) => {
        const form = select.closest('form');
        const toggleFields = () => {
            if (!form) return;
            const mode = select.value;
            form.querySelectorAll('[data-period-field]').forEach((el) => {
                const modes = (el.getAttribute('data-period-field') || '').split(',');
                el.classList.toggle('d-none', !modes.includes(mode));
            });
        };
        select.addEventListener('change', toggleFields);
        toggleFields();
    });
});

window.SimrsToast = function (message, type = 'success') {
    const container = document.getElementById('simrsToastContainer');
    if (!container) return;

    const bgMap = {
        success: 'text-bg-success',
        error: 'text-bg-danger',
        warning: 'text-bg-warning',
        info: 'text-bg-primary',
    };

    const toastEl = document.createElement('div');
    toastEl.className = `toast align-items-center ${bgMap[type] || 'text-bg-primary'} border-0`;
    toastEl.setAttribute('role', 'alert');
    toastEl.innerHTML = `
        <div class="d-flex">
            <div class="toast-body">${message}</div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
        </div>
    `;

    container.appendChild(toastEl);
    const toast = new bootstrap.Toast(toastEl, { delay: 4500 });
    toast.show();
    toastEl.addEventListener('hidden.bs.toast', () => toastEl.remove());
};
