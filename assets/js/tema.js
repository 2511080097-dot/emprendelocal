/* =====================================================================
   tema.js - Gestión accesible y persistente del modo claro / oscuro
   ===================================================================== */
(function () {
    const STORAGE_KEY = 'emprendelocal_theme';

    function obtenerPreferenciaGuardada() {
        try {
            const val = localStorage.getItem(STORAGE_KEY);
            return (val === 'dark' || val === 'light') ? val : null;
        } catch (e) {
            return null;
        }
    }

    function obtenerTemaSistema() {
        return (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches)
            ? 'dark'
            : 'light';
    }

    function obtenerTemaActual() {
        const attr = document.documentElement.getAttribute('data-bs-theme');
        if (attr === 'dark' || attr === 'light') {
            return attr;
        }
        return obtenerPreferenciaGuardada() || obtenerTemaSistema();
    }

    function actualizarControles(tema) {
        const esOscuro = tema === 'dark';
        const etiqueta = esOscuro ? 'Cambiar a modo claro' : 'Cambiar a modo oscuro';

        document.querySelectorAll('[data-tema-toggle]').forEach(function (btn) {
            btn.setAttribute('aria-pressed', esOscuro ? 'true' : 'false');
            btn.setAttribute('aria-label', etiqueta);
            btn.setAttribute('title', etiqueta);

            const icono = btn.querySelector('[data-tema-icono]');
            if (icono) {
                if (icono.dataset.temaIcono === 'fa') {
                    icono.className = esOscuro ? 'fas fa-sun' : 'fas fa-moon';
                } else {
                    icono.className = esOscuro ? 'bi bi-sun-fill' : 'bi bi-moon-stars-fill';
                }
            }

            const texto = btn.querySelector('[data-tema-texto]');
            if (texto) {
                texto.textContent = esOscuro ? 'Modo claro' : 'Modo oscuro';
            }
        });
    }

    function aplicarTema(tema, guardar) {
        const temaValido = tema === 'dark' ? 'dark' : 'light';
        document.documentElement.setAttribute('data-bs-theme', temaValido);

        if (guardar) {
            try {
                localStorage.setItem(STORAGE_KEY, temaValido);
            } catch (e) {}
        }

        actualizarControles(temaValido);
    }

    // Aplicar de inmediato si aún no está establecido.
    aplicarTema(obtenerTemaActual(), false);

    document.addEventListener('DOMContentLoaded', function () {
        actualizarControles(obtenerTemaActual());

        document.querySelectorAll('[data-tema-toggle]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                const actual = obtenerTemaActual();
                aplicarTema(actual === 'dark' ? 'light' : 'dark', true);
            });
        });

        window.addEventListener('storage', function (ev) {
            if (ev.key === STORAGE_KEY && (ev.newValue === 'dark' || ev.newValue === 'light')) {
                aplicarTema(ev.newValue, false);
            }
        });

        if (window.matchMedia) {
            const media = window.matchMedia('(prefers-color-scheme: dark)');
            const onChange = function (e) {
                if (!obtenerPreferenciaGuardada()) {
                    aplicarTema(e.matches ? 'dark' : 'light', false);
                }
            };
            if (typeof media.addEventListener === 'function') {
                media.addEventListener('change', onChange);
            }
        }
    });
})();
