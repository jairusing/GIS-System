/*
 * TulongGIS — Coordinator Dashboard behavior.
 * Phase 1 UI prototype. No backend calls, no data persistence.
 */
(function () {
    'use strict';

    /* ---------------------------------------------------------------
       Mobile sidebar
       --------------------------------------------------------------- */
    var body = document.body;
    var toggle = document.querySelector('.sidebar-toggle');
    var backdrop = document.getElementById('sidebarBackdrop');

    function setSidebar(open) {
        body.classList.toggle('sidebar-open', open);
        if (toggle) {
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            toggle.setAttribute('aria-label', open ? 'Close navigation' : 'Open navigation');
        }
    }

    if (toggle) {
        toggle.addEventListener('click', function () {
            setSidebar(!body.classList.contains('sidebar-open'));
        });
    }

    if (backdrop) {
        backdrop.addEventListener('click', function () {
            setSidebar(false);
        });
    }

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && body.classList.contains('sidebar-open')) {
            setSidebar(false);
            if (toggle) {
                toggle.focus();
            }
        }
    });

    window.addEventListener('resize', function () {
        if (window.innerWidth > 991.98) {
            setSidebar(false);
        }
    });

    /* ---------------------------------------------------------------
       Attendance summary chart
       --------------------------------------------------------------- */
    var dataElement = document.getElementById('attendance-data');
    var canvas = document.getElementById('attendanceChart');

    if (dataElement && canvas && typeof window.Chart !== 'undefined') {
        var chartData = null;
        try {
            chartData = JSON.parse(dataElement.textContent);
        } catch (error) {
            chartData = null;
        }

        if (chartData) {
            var styles = getComputedStyle(document.documentElement);
            var accent = styles.getPropertyValue('--accent').trim() || '#1d4ed8';
            var ink = styles.getPropertyValue('--ink').trim() || '#1a1c20';
            var muted = styles.getPropertyValue('--muted').trim() || '#5f6268';
            var line = styles.getPropertyValue('--line').trim() || '#d7d3c9';

            Chart.defaults.font.family = "'IBM Plex Mono', monospace";
            Chart.defaults.font.size = 10;
            Chart.defaults.color = muted;

            var isNarrow = window.matchMedia('(max-width: 600px)').matches;

            new Chart(canvas.getContext('2d'), {
                type: 'bar',
                data: {
                    labels: chartData.labels,
                    datasets: [
                        {
                            label: 'Present',
                            data: chartData.present,
                            backgroundColor: accent,
                            borderRadius: 0,
                            barPercentage: 0.62,
                            categoryPercentage: 0.66
                        },
                        {
                            label: 'Absent',
                            data: chartData.absent,
                            backgroundColor: '#b9b2a4',
                            borderRadius: 0,
                            barPercentage: 0.62,
                            categoryPercentage: 0.66
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    animation: {
                        duration: 500,
                        easing: 'easeOutQuart'
                    },
                    interaction: {
                        mode: 'index',
                        intersect: false
                    },
                    scales: {
                        x: {
                            grid: { display: false },
                            border: { color: line },
                            ticks: {
                                color: muted,
                                autoSkip: false,
                                maxRotation: isNarrow ? 50 : 0,
                                minRotation: isNarrow ? 50 : 0,
                                font: { size: 9 }
                            }
                        },
                        y: {
                            beginAtZero: true,
                            grid: { color: line },
                            border: { display: false },
                            ticks: {
                                color: muted,
                                precision: 0,
                                maxTicksLimit: 5,
                                font: { size: 9 }
                            }
                        }
                    },
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: ink,
                            titleColor: '#ffffff',
                            bodyColor: '#ffffff',
                            titleFont: {
                                family: "'IBM Plex Mono', monospace",
                                size: 10
                            },
                            bodyFont: {
                                family: "'IBM Plex Mono', monospace",
                                size: 11
                            },
                            padding: 10,
                            cornerRadius: 0,
                            displayColors: true,
                            boxWidth: 8,
                            boxHeight: 8
                        }
                    }
                }
            });
        }
    }
})();
