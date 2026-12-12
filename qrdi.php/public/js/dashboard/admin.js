(function (window, document) {
    'use strict';

    function init() {
        if (typeof window.Chart === 'undefined') {
            return;
        }

        const entryChart = document.getElementById('user-entry-chart');
        const distributionChart = document.getElementById('user-distribution-chart');
        if (!entryChart || !distributionChart) {
            return;
        }

        new window.Chart(entryChart, {
            type: 'bar',
            data: {
                labels: ['Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb'],
                datasets: [{
                    label: 'Usuarios',
                    data: [38, 52, 44, 67, 58, 73],
                    backgroundColor: '#7cb9e8',
                    borderRadius: 4,
                    maxBarThickness: 34,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    y: { beginAtZero: true, ticks: { color: '#666' }, grid: { color: '#e5e5e5' } },
                    x: { ticks: { color: '#666' }, grid: { display: false } },
                },
            },
        });

        new window.Chart(distributionChart, {
            type: 'doughnut',
            data: {
                labels: ['Activos', 'Pendientes'],
                datasets: [{
                    data: [50, 50],
                    backgroundColor: ['#7cb9e8', '#3a3a3a'],
                    borderWidth: 0,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '58%',
                plugins: {
                    legend: { position: 'bottom', labels: { color: '#3a3a3a', usePointStyle: true } },
                },
            },
        });
    }

    document.addEventListener('DOMContentLoaded', init, { once: true });
}(window, document));