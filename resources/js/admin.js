import Chart from 'chart.js/auto';

document.addEventListener('DOMContentLoaded', () => {
    const html = document.documentElement;
    const DARK_KEY = 'sahaja_admin_dark';

    const syncThemeIcons = (isDark) => {
        const sun = document.getElementById('adminIconSun');
        const moon = document.getElementById('adminIconMoon');
        if (sun && moon) {
            sun.classList.toggle('hidden', !isDark);
            moon.classList.toggle('hidden', isDark);
        }
    };

    const initialDark = localStorage.getItem(DARK_KEY) === '1';
    if (initialDark) {
        html.classList.add('dark');
    }
    syncThemeIcons(initialDark);

    const darkBtn = document.getElementById('adminDarkToggle');
    if (darkBtn) {
        darkBtn.addEventListener('click', () => {
            const isDark = html.classList.toggle('dark');
            localStorage.setItem(DARK_KEY, isDark ? '1' : '0');
            syncThemeIcons(isDark);
        });
    }

    // Mobile sidebar drawer
    const drawer = document.getElementById('adminSidebar');
    const backdrop = document.getElementById('adminSidebarBackdrop');
    const openBtn = document.getElementById('adminSidebarOpen');
    const closeBtn = document.getElementById('adminSidebarClose');

    const openDrawer = () => {
        if (!drawer || !backdrop) return;
        drawer.classList.remove('-translate-x-full');
        backdrop.classList.remove('hidden');
    };
    const closeDrawer = () => {
        if (!drawer || !backdrop) return;
        drawer.classList.add('-translate-x-full');
        backdrop.classList.add('hidden');
    };

    if (openBtn) openBtn.addEventListener('click', openDrawer);
    if (closeBtn) closeBtn.addEventListener('click', closeDrawer);
    if (backdrop) backdrop.addEventListener('click', closeDrawer);

    // Compose target selector visibility
    const targetRadios = document.querySelectorAll('input[name="target_type"]');
    const singleWrap = document.getElementById('singleMailboxWrap');
    if (targetRadios.length && singleWrap) {
        const syncVisibility = () => {
            const checked = document.querySelector('input[name="target_type"]:checked');
            singleWrap.style.display = checked && checked.value === 'single' ? 'block' : 'none';
        };
        targetRadios.forEach((r) => r.addEventListener('change', syncVisibility));
        syncVisibility();
    }

    // Custom confirm modal for forms with data-confirm
    const confirmModal = document.getElementById('adminConfirmModal');
    const confirmMsg = document.getElementById('adminConfirmMessage');
    const confirmOk = document.getElementById('adminConfirmOk');
    const confirmCancel = document.getElementById('adminConfirmCancel');
    let pendingForm = null;

    if (confirmModal && confirmMsg && confirmOk && confirmCancel) {
        const closeAdminConfirm = () => {
            confirmModal.classList.add('hidden');
            confirmModal.classList.remove('flex');
            pendingForm = null;
        };

        document.querySelectorAll('form[data-confirm]').forEach((form) => {
            form.addEventListener('submit', (e) => {
                if (form.dataset.confirmed === '1') return;
                e.preventDefault();
                pendingForm = form;
                confirmMsg.textContent = form.dataset.confirm || 'Yakin ingin melanjutkan?';
                confirmModal.classList.remove('hidden');
                confirmModal.classList.add('flex');
            });
        });

        confirmCancel.addEventListener('click', closeAdminConfirm);
        confirmModal.addEventListener('click', (e) => {
            if (e.target === confirmModal) closeAdminConfirm();
        });
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                if (!confirmModal.classList.contains('hidden')) closeAdminConfirm();
                closeDrawer();
            }
        });
        confirmOk.addEventListener('click', () => {
            if (pendingForm) {
                pendingForm.dataset.confirmed = '1';
                pendingForm.submit();
            }
            closeAdminConfirm();
        });
    }

    // Dashboard Chart.js (Gmail/SAHAJA palette)
    const canvas = document.getElementById('emailsChart');
    if (!canvas) return;

    const labels = JSON.parse(canvas.dataset.labels || '[]');
    const values = JSON.parse(canvas.dataset.values || '[]');
    const isDark = html.classList.contains('dark');
    const lineColor = isDark ? '#a8c7fa' : '#0b57d0';
    const fillColor = isDark ? 'rgba(168, 199, 250, 0.14)' : 'rgba(11, 87, 208, 0.10)';
    const gridColor = isDark ? 'rgba(255, 255, 255, 0.08)' : 'rgba(15, 23, 42, 0.06)';
    const tickColor = isDark ? '#9aa0a6' : '#5f6368';

    new Chart(canvas, {
        type: 'line',
        data: {
            labels,
            datasets: [
                {
                    label: 'Emails / hari',
                    data: values,
                    borderColor: lineColor,
                    backgroundColor: fillColor,
                    borderWidth: 2,
                    tension: 0.35,
                    fill: true,
                    pointRadius: 3,
                    pointHoverRadius: 5,
                },
            ],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
            },
            scales: {
                x: {
                    grid: { display: false },
                    ticks: { color: tickColor, font: { size: 11 } },
                },
                y: {
                    beginAtZero: true,
                    grid: { color: gridColor },
                    ticks: { precision: 0, color: tickColor, font: { size: 11 } },
                },
            },
        },
    });
});
