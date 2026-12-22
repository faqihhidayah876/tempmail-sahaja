import Chart from 'chart.js/auto';

document.addEventListener('DOMContentLoaded', () => {
    // Dark mode toggle
    const html = document.documentElement;
    if (localStorage.getItem('sahaja_dark') === '1') {
        html.classList.add('dark');
    }

    const darkBtn = document.getElementById('adminDarkToggle');
    if (darkBtn) {
        darkBtn.addEventListener('click', () => {
            const isDark = html.classList.toggle('dark');
            localStorage.setItem('sahaja_dark', isDark ? '1' : '0');
        });
    }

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
            if (e.key === 'Escape' && !confirmModal.classList.contains('hidden')) {
                closeAdminConfirm();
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

    // Dashboard Chart.js
    const canvas = document.getElementById('emailsChart');
    if (!canvas) return;

    const labels = JSON.parse(canvas.dataset.labels || '[]');
    const values = JSON.parse(canvas.dataset.values || '[]');

    new Chart(canvas, {
        type: 'line',
        data: {
            labels,
            datasets: [
                {
                    label: 'Emails per day',
                    data: values,
                    borderColor: 'rgb(59, 130, 246)',
                    backgroundColor: 'rgba(59, 130, 246, 0.12)',
                    tension: 0.3,
                    fill: true,
                    pointRadius: 3,
                },
            ],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        precision: 0,
                    },
                },
            },
        },
    });
});

