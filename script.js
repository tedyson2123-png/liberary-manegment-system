/**
 * Library Management System — Main JavaScript
 */

document.addEventListener('DOMContentLoaded', function () {

    // ── Sidebar Toggle ──────────────────────────────────────────
    const sidebarToggle = document.getElementById('sidebarToggle');
    const sidebar       = document.getElementById('sidebar');
    const mainContent   = document.getElementById('mainContent');

    if (sidebarToggle && sidebar) {
        sidebarToggle.addEventListener('click', function () {
            if (window.innerWidth <= 768) {
                sidebar.classList.toggle('open');
            } else {
                sidebar.classList.toggle('collapsed');
                mainContent?.classList.toggle('expanded');
            }
        });

        // Close sidebar on outside click (mobile)
        document.addEventListener('click', function (e) {
            if (window.innerWidth <= 768 &&
                sidebar.classList.contains('open') &&
                !sidebar.contains(e.target) &&
                !sidebarToggle.contains(e.target)) {
                sidebar.classList.remove('open');
            }
        });
    }

    // ── Auto-dismiss alerts ─────────────────────────────────────
    document.querySelectorAll('.alert').forEach(function (alert) {
        setTimeout(function () {
            const bsAlert = bootstrap.Alert.getOrCreateInstance(alert);
            bsAlert.close();
        }, 5000);
    });

    // ── Confirm delete dialogs ──────────────────────────────────
    document.querySelectorAll('[data-confirm]').forEach(function (el) {
        el.addEventListener('click', function (e) {
            const msg = this.dataset.confirm || 'Are you sure you want to delete this item?';
            if (!confirm(msg)) {
                e.preventDefault();
            }
        });
    });

    // ── Search with debounce ────────────────────────────────────
    const searchInputs = document.querySelectorAll('.live-search');
    searchInputs.forEach(function (input) {
        let timer;
        input.addEventListener('input', function () {
            clearTimeout(timer);
            timer = setTimeout(function () {
                input.closest('form')?.submit();
            }, 500);
        });
    });

    // ── Tooltip initialization ──────────────────────────────────
    document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(function (el) {
        new bootstrap.Tooltip(el);
    });

    // ── Print page ──────────────────────────────────────────────
    document.querySelectorAll('.btn-print').forEach(function (btn) {
        btn.addEventListener('click', function () {
            window.print();
        });
    });

    // ── Dynamic due date (14 days from issue date) ──────────────
    const issueDateInput = document.getElementById('issue_date');
    const dueDateInput   = document.getElementById('due_date');

    if (issueDateInput && dueDateInput) {
        issueDateInput.addEventListener('change', function () {
            const issueDate = new Date(this.value);
            if (!isNaN(issueDate)) {
                issueDate.setDate(issueDate.getDate() + 14);
                dueDateInput.value = issueDate.toISOString().split('T')[0];
            }
        });

        // Set default issue date to today
        if (!issueDateInput.value) {
            const today = new Date().toISOString().split('T')[0];
            issueDateInput.value = today;
            issueDateInput.dispatchEvent(new Event('change'));
        }
    }

    // ── Charts (Dashboard) ──────────────────────────────────────
    initCharts();
});

function initCharts() {
    // Monthly Transactions Chart
    const txCtx = document.getElementById('transactionChart');
    if (txCtx && typeof chartData !== 'undefined') {
        new Chart(txCtx, {
            type: 'bar',
            data: {
                labels: chartData.labels,
                datasets: [
                    {
                        label: 'Issued',
                        data: chartData.issued,
                        backgroundColor: 'rgba(79, 70, 229, 0.8)',
                        borderRadius: 6,
                    },
                    {
                        label: 'Returned',
                        data: chartData.returned,
                        backgroundColor: 'rgba(16, 185, 129, 0.8)',
                        borderRadius: 6,
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'top' },
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: { color: 'rgba(0,0,0,.05)' },
                        ticks: { stepSize: 1 }
                    },
                    x: { grid: { display: false } }
                }
            }
        });
    }

    // Category Distribution Chart
    const catCtx = document.getElementById('categoryChart');
    if (catCtx && typeof categoryData !== 'undefined') {
        new Chart(catCtx, {
            type: 'doughnut',
            data: {
                labels: categoryData.labels,
                datasets: [{
                    data: categoryData.counts,
                    backgroundColor: [
                        '#4f46e5','#10b981','#f59e0b','#ef4444','#3b82f6',
                        '#8b5cf6','#ec4899','#14b8a6','#f97316','#6366f1'
                    ],
                    borderWidth: 2,
                    borderColor: '#fff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'right', labels: { font: { size: 12 } } }
                },
                cutout: '65%'
            }
        });
    }
}

// ── Utility: format date ──────────────────────────────────────
function formatDate(dateStr) {
    if (!dateStr) return '—';
    const d = new Date(dateStr);
    return d.toLocaleDateString('en-US', { year: 'numeric', month: 'short', day: 'numeric' });
}
