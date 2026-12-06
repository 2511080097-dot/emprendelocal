/* =====================================================================
   app.js - JavaScript vanilla de EmprendeLocal
   Carrito con fetch(), toasts modernos y animaciones .reveal.
   ===================================================================== */

document.addEventListener('DOMContentLoaded', function () {
    const metaBase = document.querySelector('meta[name="base-url"]');
    const metaCsrf = document.querySelector('meta[name="csrf-token"]');
    const BASE_URL = metaBase ? metaBase.content : '';
    const CSRF_TOKEN = metaCsrf ? metaCsrf.content : '';
    const contador = document.getElementById('carrito-contador');
    const toastContenedor = document.getElementById('toast-contenedor');

    /**
     * Muestra un toast moderno sin depender de alert().
     */
    function mostrarToast(mensaje, tipo) {
        if (!toastContenedor) {
            return;
        }
        const variante = tipo === 'error' ? 'toast-moderno--error' : (tipo === 'info' ? 'toast-moderno--info' : '');
        const icono = tipo === 'error'
            ? 'bi-exclamation-triangle-fill text-danger'
            : (tipo === 'info' ? 'bi-info-circle-fill text-primary' : 'bi-check-circle-fill text-success');

        const toast = document.createElement('div');
        toast.className = 'toast-moderno ' + variante;

        const iconoEl = document.createElement('i');
        iconoEl.className = 'bi ' + icono + ' toast-icono';

        const textoEl = document.createElement('div');
        textoEl.className = 'small fw-medium flex-grow-1';
        textoEl.textContent = mensaje;

        const btnCerrar = document.createElement('button');
        btnCerrar.type = 'button';
        btnCerrar.className = 'btn-close btn-sm';
        btnCerrar.setAttribute('aria-label', 'Cerrar');
        btnCerrar.addEventListener('click', function () {
            toast.remove();
        });

        toast.appendChild(iconoEl);
        toast.appendChild(textoEl);
        toast.appendChild(btnCerrar);
        toastContenedor.appendChild(toast);

        setTimeout(function () {
            toast.remove();
        }, 4200);
    }

    // Activar cierre y autocierre para los toasts flash renderizados por PHP.
    document.querySelectorAll('[data-toast-auto]').forEach(function (toast) {
        const cerrar = toast.querySelector('[data-toast-cerrar]');
        if (cerrar) {
            cerrar.addEventListener('click', function () {
                toast.remove();
            });
        }
        setTimeout(function () {
            toast.remove();
        }, 5000);
    });

    /**
     * Llama al API del carrito por POST y devuelve el JSON.
     */
    async function llamarCarrito(accion, datos) {
        const formData = new FormData();
        formData.append('csrf_token', CSRF_TOKEN);
        formData.append('accion', accion);
        Object.keys(datos || {}).forEach(function (clave) {
            formData.append(clave, datos[clave]);
        });

        const respuesta = await fetch(BASE_URL + '/api/carrito.php', {
            method: 'POST',
            body: formData,
            headers: { 'Accept': 'application/json' }
        });

        let json;
        try {
            json = await respuesta.json();
        } catch (e) {
            throw new Error('El servidor no respondió correctamente.');
        }

        if (!json.ok) {
            throw new Error(json.mensaje || 'No se pudo actualizar el carrito.');
        }
        return json;
    }

    function actualizarContador(carrito) {
        if (contador && carrito && typeof carrito.cantidad !== 'undefined') {
            contador.textContent = carrito.cantidad;
            contador.classList.remove('pop');
            void contador.offsetWidth;
            contador.classList.add('pop');
            setTimeout(function () {
                contador.classList.remove('pop');
            }, 250);
        }
    }

    // ---- Botones "Agregar al carrito" ----
    document.querySelectorAll('[data-agregar-producto]').forEach(function (boton) {
        boton.addEventListener('click', async function () {
            const productoId = parseInt(boton.getAttribute('data-agregar-producto'), 10);
            const contenidoOriginal = boton.innerHTML;

            boton.disabled = true;
            boton.innerHTML = '<span class="spinner-border spinner-border-sm me-1" aria-hidden="true"></span> Agregando...';

            try {
                const json = await llamarCarrito('agregar', {
                    producto_id: productoId,
                    cantidad: 1
                });
                actualizarContador(json.carrito);
                mostrarToast(json.mensaje || 'Producto agregado al carrito.', 'ok');

                // Comprobar si en el carrito ya alcanzó el stock máximo disponible.
                let limiteAlcanzado = false;
                if (json.carrito && Array.isArray(json.carrito.items)) {
                    const itemEnCarrito = json.carrito.items.find(function (it) {
                        return parseInt(it.id, 10) === productoId;
                    });
                    if (itemEnCarrito && itemEnCarrito.cantidad >= itemEnCarrito.stock) {
                        limiteAlcanzado = true;
                    }
                }

                boton.innerHTML = '<i class="bi bi-check-lg me-1"></i> Agregado';
                setTimeout(function () {
                    if (limiteAlcanzado) {
                        boton.innerHTML = '<i class="bi bi-bag-check me-1"></i> Máximo en carrito';
                        boton.disabled = true;
                    } else {
                        boton.innerHTML = contenidoOriginal;
                        boton.disabled = false;
                    }
                }, 1000);
            } catch (error) {
                mostrarToast(error.message, 'error');
                boton.innerHTML = contenidoOriginal;
                boton.disabled = false;
            }
        });
    });

    // ---- Formularios del carrito (actualizar cantidad / eliminar) ----
    document.querySelectorAll('[data-carrito-form]').forEach(function (formulario) {
        formulario.addEventListener('submit', async function (evento) {
            evento.preventDefault();

            const datos = Object.fromEntries(new FormData(formulario).entries());
            const accion = datos.accion;
            delete datos.accion;
            delete datos.csrf_token;

            try {
                const json = await llamarCarrito(accion, datos);
                actualizarContador(json.carrito);
                window.location.reload();
            } catch (error) {
                mostrarToast(error.message, 'error');
            }
        });
    });

    // ---- Animaciones de aparición suave (.reveal) ----
    const elementosReveal = document.querySelectorAll('.reveal');
    if (elementosReveal.length > 0) {
        const reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        if (reduceMotion || typeof IntersectionObserver === 'undefined') {
            elementosReveal.forEach(function (el) {
                el.classList.add('is-visible');
            });
        } else {
            const observador = new IntersectionObserver(function (entradas) {
                entradas.forEach(function (entrada) {
                    if (entrada.isIntersecting) {
                        entrada.target.classList.add('is-visible');
                        observador.unobserve(entrada.target);
                    }
                });
            }, { threshold: 0.08, rootMargin: '0px 0px -24px 0px' });

            elementosReveal.forEach(function (el) {
                observador.observe(el);
            });
        }
    }

    // Exponer toast global por si alguna vista específica lo requiere.
    window.EmprendeToast = mostrarToast;
});
