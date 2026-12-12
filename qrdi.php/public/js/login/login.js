// Script del login antiguo en PHP (ya no se usa). El login lo hace Java (Spring Boot).
// Solo lo carga resources/views/ingreso.blade.php, que ya no se renderiza.
(function (window, document) {
    'use strict';

    function showAlert(element, message) {
        if (!element) {
            return;
        }

        element.className = 'alert alert-danger';
        element.textContent = message;
        element.classList.remove('d-none');
        element.hidden = false;
    }

    function hideAlert(element) {
        element?.classList.add('d-none');
        if (element) {
            element.textContent = '';
        }
    }

    async function submitLogin(form) {
        const response = await fetch(form.action, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
            },
            body: new FormData(form),
        });
        const contentType = response.headers.get('content-type') || '';

        if (!contentType.includes('application/json')) {
            throw new Error('No fue posible comunicarse con el servidor. Inténtelo nuevamente más tarde.');
        }

        const result = await response.json();
        if (!response.ok || result.success !== true) {
            const error = new Error(result.message || 'El correo o la contraseña son incorrectos.');
            error.status = response.status;
            throw error;
        }

        return result;
    }

    async function submitRoleSelection(token, rolId) {
        const response = await fetch('/inicio_sesion/rol', {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': token,
            },
            body: JSON.stringify({ rol_id: rolId }),
        });

        const result = await response.json();
        if (!response.ok || result.success !== true) {
            throw new Error(result.message || 'No fue posible ingresar con el rol seleccionado.');
        }

        return result;
    }

    function escapeHtml(value) {
        return String(value ?? '')
            .replaceAll('&', '&amp;')
            .replaceAll('<', '&lt;')
            .replaceAll('>', '&gt;')
            .replaceAll('"', '&quot;')
            .replaceAll("'", '&#039;');
    }

    function redirectByRole(role) {
        const routesByRole = {
            1: '/admin_dashboard',
            2: '/admin_dashboard',
            3: '/admin_dashboard',
            4: '/admin_dashboard',
            5: '/instructor',
        };

        const route = routesByRole[role];

        if (!route) {
            return false;
        }

        if (typeof window.QRDI?.showLoading === 'function') {
            window.QRDI.showLoading();

        } else if (typeof window.mostrarCarga === 'function') {
            window.mostrarCarga();
        }
        window.location.assign(new URL(route, window.location.origin).href);
        return true;
    }

    function init() {
        const form = document.getElementById('formulario_inicio');
        const email = document.getElementById('correo_login');
        const password = document.getElementById('password_login');
        const emailError = document.getElementById('correo_login_error');
        const passwordError = document.getElementById('password_login_error');
        const alert = document.getElementById('login-alert');
        const rolContainer = document.getElementById('rol_login_container');
        const rolSelect = document.getElementById('rol_login');
        const rolError = document.getElementById('rol_login_error');

        let awaitingRoleSelection = false;

        if (!form || !email || !password) {
            return;
        }

        const mostrarSelectorRol = (roles) => {
            if (!rolContainer || !rolSelect) {
                return;
            }

            rolSelect.innerHTML = roles
                .map((rol) => `<option value="${escapeHtml(rol.Rol_ID)}">${escapeHtml(rol.Rol_name)}</option>`)
                .join('');
            rolContainer.classList.remove('d-none');
            awaitingRoleSelection = true;
            email.disabled = true;
            password.disabled = true;
            rolSelect.focus();
        };

        const validateEmail = () => {
            const valid = /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email.value.trim());
            email.classList.toggle('input-validation-error', !valid);
            email.closest('.input-field')?.classList.toggle('has-validation-error', !valid);
            if (emailError) {
                emailError.textContent = valid ? '' : 'Ingrese un correo electrónico válido.';
            }
            return valid;
        };

        const validatePassword = () => {
            const value = password.value;
            // Mismo máximo que el registro de usuarios (255 caracteres)
            const valid = value.length > 0 && value.length <= 255
                && /[A-Z]/.test(value)
                && /[^A-Za-z0-9]/.test(value);
            password.classList.toggle('input-validation-error', !valid);
            password.closest('.input-field')?.classList.toggle('has-validation-error', !valid);
            if (passwordError) {
                passwordError.textContent = valid ? '' : 'Debe incluir una mayúscula y un símbolo, con máximo 255 caracteres.';
            }
            return valid;
        };

        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            hideAlert(alert);

            if (awaitingRoleSelection) {
                if (rolError) {
                    rolError.textContent = '';
                }

                if (!rolSelect?.value) {
                    if (rolError) {
                        rolError.textContent = 'Seleccione un rol para continuar.';
                    }
                    return;
                }

                const submitButton = form.querySelector('button[type="submit"]');
                submitButton && (submitButton.disabled = true);
                const token = form.querySelector('input[name="_token"]')?.value || '';

                try {
                    const result = await submitRoleSelection(token, rolSelect.value);
                    if (!redirectByRole(result.role)) {
                        showAlert(alert, 'El rol del usuario no tiene una vista asignada.');
                    }
                } catch (error) {
                    showAlert(alert, error.message);
                } finally {
                    submitButton && (submitButton.disabled = false);
                }
                return;
            }

            if (!validateEmail() || !validatePassword()) {
                return;
            }

            const submitButton = form.querySelector('button[type="submit"]');
            submitButton && (submitButton.disabled = true);

            try {
                
                const result = await submitLogin(form);

                if (result.requiresRoleSelection) {
                    mostrarSelectorRol(result.roles || []);
                    return;
                }

                if (!redirectByRole(result.role)) {
                    showAlert(alert, 'El rol del usuario no tiene una vista asignada.');
                }
            } catch (error) {
                showAlert(alert, error.message);

            } finally {

                submitButton && (submitButton.disabled = false);
            }
        });
    }

    document.addEventListener('DOMContentLoaded', init, { once: true });
}(window, document));