(function (window) {
    'use strict';

    var STORAGE_KEY = 'ark-theme';

    function readTheme() {
        try {
            var stored = window.localStorage.getItem(STORAGE_KEY);
            return stored === 'dark' ? 'dark' : 'light';
        } catch (e) {
            return 'light';
        }
    }

    function applyTheme(theme) {
        var isDark = theme === 'dark';
        var html = document.documentElement;
        var bodies = document.getElementsByTagName('body');

        if (isDark) {
            html.classList.add('dark-mode');
        } else {
            html.classList.remove('dark-mode');
        }

        for (var i = 0; i < bodies.length; i++) {
            if (isDark) {
                bodies[i].classList.add('dark-mode');
            } else {
                bodies[i].classList.remove('dark-mode');
            }
        }

        updateNavbar(theme);
        updateToggleButtons(theme);

        try {
            window.localStorage.setItem(STORAGE_KEY, theme);
        } catch (e) {}

        window.dispatchEvent(
            new CustomEvent('ark-theme-change', {
                detail: { theme: theme },
            })
        );
    }

    function updateNavbar(theme) {
        var nav = document.querySelector('nav.main-header');
        if (!nav) {
            return;
        }

        if (!nav.classList.contains('ark-main-nav')) {
            nav.classList.remove('navbar-light', 'navbar-dark', 'navbar-white');
            if (theme === 'dark') {
                nav.classList.add('navbar-dark');
            } else {
                nav.classList.add('navbar-white', 'navbar-light');
            }
        }
    }

    function updateToggleButtons(theme) {
        var isDark = theme === 'dark';
        var buttons = document.querySelectorAll('[data-ark-theme-toggle]');

        buttons.forEach(function (btn) {
            btn.setAttribute('aria-pressed', isDark ? 'true' : 'false');
            btn.setAttribute(
                'title',
                isDark ? 'Switch to light mode' : 'Switch to dark mode'
            );
            btn.setAttribute(
                'aria-label',
                isDark ? 'Switch to light mode' : 'Switch to dark mode'
            );

            var icon = btn.querySelector('i.fas');
            if (icon) {
                icon.classList.remove('fa-sun', 'fa-moon');
                icon.classList.add(isDark ? 'fa-sun' : 'fa-moon');
            }

            var label = btn.querySelector('[data-ark-theme-label]');
            if (label) {
                label.textContent = isDark ? 'Light mode' : 'Dark mode';
            }
        });
    }

    function toggleTheme() {
        var next = readTheme() === 'dark' ? 'light' : 'dark';
        applyTheme(next);
    }

    function bindToggles() {
        document.querySelectorAll('[data-ark-theme-toggle]').forEach(function (btn) {
            if (btn.dataset.arkThemeBound === '1') {
                return;
            }
            btn.dataset.arkThemeBound = '1';
            btn.addEventListener('click', function (e) {
                e.preventDefault();
                toggleTheme();
            });
        });
    }

    window.ArkTheme = {
        storageKey: STORAGE_KEY,
        read: readTheme,
        apply: applyTheme,
        toggle: toggleTheme,
        isDark: function () {
            return readTheme() === 'dark';
        },
        chartJsDefaults: function () {
            var dark = readTheme() === 'dark';
            return {
                dark: dark,
                gridColor: dark ? 'rgba(255,255,255,0.12)' : 'rgba(0,0,0,0.08)',
                textColor: dark ? '#dee2e6' : '#495057',
            };
        },
        apexTheme: function () {
            return {
                mode: readTheme() === 'dark' ? 'dark' : 'light',
            };
        },
        applyChartJsTheme: function (chart) {
            if (!chart || !chart.options) {
                return;
            }
            var palette = window.ArkTheme.chartJsDefaults();
            var scales = chart.options.scales || {};

            Object.keys(scales).forEach(function (axisKey) {
                var axis = scales[axisKey];
                if (!axis) {
                    return;
                }
                if (axis.ticks) {
                    axis.ticks.color = palette.textColor;
                }
                if (axis.grid) {
                    axis.grid.color = palette.gridColor;
                }
            });

            if (chart.options.plugins && chart.options.plugins.legend && chart.options.plugins.legend.labels) {
                chart.options.plugins.legend.labels.color = palette.textColor;
            }

            chart.update('none');
        },
    };

    document.addEventListener('DOMContentLoaded', function () {
        applyTheme(readTheme());
        bindToggles();
    });

    window.__arkApexCharts = window.__arkApexCharts || [];

    window.registerArkApexChart = function (chart) {
        if (chart) {
            window.__arkApexCharts.push(chart);
        }
        return chart;
    };

    function refreshApexCharts(theme) {
        var mode = theme === 'dark' ? 'dark' : 'light';
        window.__arkApexCharts.forEach(function (chart) {
            if (chart && typeof chart.updateOptions === 'function') {
                chart.updateOptions(
                    {
                        theme: { mode: mode },
                        chart: { background: 'transparent' },
                    },
                    false,
                    false
                );
            }
        });
    }

    window.addEventListener('ark-theme-change', function (e) {
        var theme = e && e.detail ? e.detail.theme : readTheme();
        if (typeof window.Chart !== 'undefined' && window.Chart.instances) {
            Object.values(window.Chart.instances).forEach(function (instance) {
                window.ArkTheme.applyChartJsTheme(instance);
            });
        }
        refreshApexCharts(theme);
    });
})(window);