(function (window, document) {
    'use strict';

    function applyTheme(theme) {
        const selectedTheme = theme === 'oscuro' ? 'oscuro' : 'claro';
        document.documentElement.dataset.tema = selectedTheme;

        const themeButton = document.getElementById('btnTema');
        if (themeButton) {
            const darkTheme = selectedTheme === 'oscuro';
            themeButton.innerHTML = `<i class="fa-solid ${darkTheme ? 'fa-sun' : 'fa-moon'}" aria-hidden="true"></i>`;
            const label = (darkTheme ? 'Activar tema claro' : 'Activar tema oscuro');
            themeButton.setAttribute('aria-label', label);
            themeButton.title = label;
            themeButton.setAttribute('aria-pressed', String(darkTheme));
        }

        localStorage.setItem('tema', selectedTheme);
    }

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

    async function submitRoleSelection(rolId) {
        const response = await fetch('/inicio_sesion/rol', {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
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
        // Los dashboards los sirve Laravel (proyecto principal) en el puerto 8000,
        // no Java. Se redirige a la URL absoluta de Laravel.
        const laravelBase = window.location.port === '8000'
            ? window.location.origin
            : window.location.protocol + '//' + window.location.hostname + ':8000';
        window.location.assign(new URL(route, laravelBase).href);
        return true;
    }

    function init() {
        const themeButton = document.getElementById('btnTema');
        const savedTheme = localStorage.getItem('tema');
        const preferredTheme = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'oscuro' : 'claro';

        applyTheme(savedTheme || preferredTheme);
        themeButton?.addEventListener('click', () => {
            applyTheme(document.documentElement.dataset.tema === 'oscuro' ? 'claro' : 'oscuro');
        });

        const termsModal = document.getElementById('modalTerminos');
        const openTermsLink = document.getElementById('abrirTerminos');
        const closeTermsButton = document.getElementById('cerrarTerminos');

        if (termsModal && openTermsLink && closeTermsButton) {
            const closeTermsModal = () => {
                termsModal.hidden = true;
                document.body.classList.remove('modal-open');
                openTermsLink.focus();
            };

            openTermsLink.addEventListener('click', (event) => {
                event.preventDefault();
                termsModal.hidden = false;
                document.body.classList.add('modal-open');
                closeTermsButton.focus();
            });

            closeTermsButton.addEventListener('click', closeTermsModal);
            termsModal.addEventListener('click', (event) => {
                if (event.target === termsModal) {
                    closeTermsModal();
                }
            });

            document.addEventListener('keydown', (event) => {
                if (event.key === 'Escape' && !termsModal.hidden) {
                    closeTermsModal();
                }
            });
        }

        const resetModal = document.getElementById('resetRequestModal');
        const resetCodeModal = document.getElementById('resetCodeModal');
        const resetPasswordModal = document.getElementById('resetPasswordModal');
        const openResetModalButton = document.getElementById('openResetModal');
        const closeResetModalButton = document.getElementById('closeResetRequestModal');
        const closeResetCodeModalButton = document.getElementById('closeResetCodeModal');
        const closeResetPasswordModalButton = document.getElementById('closeResetPasswordModal');
        const sendingEmailScreen = document.getElementById('pantallaEnvioCorreo');
        const resetCodeInputs = [...document.querySelectorAll('.reset-code-digit')];
        const verifyResetCodeButton = document.getElementById('verifyResetCodeButton');
        const resetCodeStatus = document.getElementById('resetCodeStatus');
        const changePasswordStatus = document.getElementById('changePasswordStatus');
        const resetStatus = document.getElementById('resetStatus');
        let resetFlow = 0;

        const setResetStatus = (element, message, success = false) => {
            element.textContent = message;
            element.classList.toggle('modal-status-error', Boolean(message) && !success);
            element.classList.toggle('modal-status-success', Boolean(message) && success);
        };

        const setSendingEmailScreen = (visible) => {
            if (sendingEmailScreen) {
                sendingEmailScreen.hidden = !visible;
            }
        };

        // Todos los endpoints de recuperación devuelven texto para la alerta del modal.
        const submitRecovery = async (url, values) => {
            const response = await fetch(url, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    Accept: 'text/plain',
                    'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8',
                },
                body: new URLSearchParams(values),
            });
            const message = await response.text();
            if (!response.ok) {
                throw new Error(message || 'No fue posible completar la solicitud.');
            }
            return message;
        };

        const updateVerifyCodeButton = () => {
            if (verifyResetCodeButton) {
                verifyResetCodeButton.disabled = !resetCodeInputs.every((input) => /^\d$/.test(input.value));
            }
        };

        if (resetModal && resetCodeModal && resetPasswordModal && openResetModalButton
                && closeResetModalButton && closeResetCodeModalButton && closeResetPasswordModalButton) {
            const closeResetModals = () => {
                resetFlow++;
                resetModal.hidden = true;
                resetCodeModal.hidden = true;
                resetPasswordModal.hidden = true;
                setSendingEmailScreen(false);
                document.getElementById('resetPasswordForm').reset();
                document.getElementById('resetCodeForm').reset();
                document.getElementById('changePasswordForm').reset();
                [resetStatus, resetCodeStatus, changePasswordStatus].forEach((status) => setResetStatus(status, ''));
                updateVerifyCodeButton();
                document.body.classList.remove('modal-open');
                openResetModalButton.focus();
            };

            openResetModalButton.addEventListener('click', () => {
                resetModal.hidden = false;
                resetCodeModal.hidden = true;
                document.body.classList.add('modal-open');
                document.getElementById('resetEmail')?.focus();
            });

            closeResetModalButton.addEventListener('click', closeResetModals);
            closeResetCodeModalButton.addEventListener('click', closeResetModals);
            closeResetPasswordModalButton.addEventListener('click', closeResetModals);

            [resetModal, resetCodeModal, resetPasswordModal].forEach((modal) => {
                modal.addEventListener('click', (event) => {
                    if (event.target === modal) {
                        closeResetModals();
                    }
                });
            });

            document.addEventListener('keydown', (event) => {
                if (event.key === 'Escape' && (!resetModal.hidden || !resetCodeModal.hidden || !resetPasswordModal.hidden)) {
                    closeResetModals();
                }
            });
        }

        if (resetCodeInputs.length === 6) {
            resetCodeInputs.forEach((input, index) => {
                input.addEventListener('input', () => {
                    const digits = input.value.replace(/\D/g, '').slice(0, 6);
                    if (digits.length > 1) {
                        resetCodeInputs.forEach((codeInput) => {
                            codeInput.value = '';
                        });
                        digits.split('').forEach((digit, digitIndex) => {
                            resetCodeInputs[digitIndex].value = digit;
                        });
                        resetCodeInputs[Math.min(digits.length, resetCodeInputs.length) - 1].focus();
                        updateVerifyCodeButton();
                        return;
                    }

                    input.value = digits;
                    if (digits && index < resetCodeInputs.length - 1) {
                        resetCodeInputs[index + 1].focus();
                    }
                    updateVerifyCodeButton();
                });

                input.addEventListener('keydown', (event) => {
                    if (event.key === 'Backspace' && !input.value && index > 0) {
                        resetCodeInputs[index - 1].focus();
                    } else if (event.key === 'ArrowLeft' && index > 0) {
                        resetCodeInputs[index - 1].focus();
                    } else if (event.key === 'ArrowRight' && index < resetCodeInputs.length - 1) {
                        resetCodeInputs[index + 1].focus();
                    }
                });

                input.addEventListener('paste', (event) => {
                    const digits = event.clipboardData.getData('text').replace(/\D/g, '').slice(0, 6);
                    if (!digits) {
                        return;
                    }

                    event.preventDefault();
                    resetCodeInputs.forEach((codeInput) => {
                        codeInput.value = '';
                    });
                    digits.split('').forEach((digit, digitIndex) => {
                        resetCodeInputs[digitIndex].value = digit;
                    });
                    resetCodeInputs[Math.min(digits.length, resetCodeInputs.length) - 1].focus();
                    updateVerifyCodeButton();
                });
            });
        }

        const resetPasswordForm = document.getElementById('resetPasswordForm');
        const resetEmail = document.getElementById('resetEmail');
        const resetSubmitButton = resetPasswordForm?.querySelector('button[type="submit"]');

        if (resetPasswordForm && resetEmail && resetStatus && resetSubmitButton) {
            resetPasswordForm.addEventListener('submit', async (event) => {
                event.preventDefault();
                setResetStatus(resetStatus, '');
                resetSubmitButton.disabled = true;
                const currentFlow = resetFlow;
                setSendingEmailScreen(true);

                try {
                    await submitRecovery('/recuperar_contrasena', { correo: resetEmail.value.trim() });
                    if (currentFlow !== resetFlow) return;

                    document.getElementById('resetCodeEmail').textContent = resetEmail.value.trim();
                    resetCodeInputs.forEach((input) => {
                        input.value = '';
                    });
                    updateVerifyCodeButton();
                    resetModal.hidden = true;
                    resetCodeModal.hidden = false;
                    resetCodeInputs[0]?.focus();
                } catch (error) {
                    if (currentFlow === resetFlow) {
                        setResetStatus(resetStatus, error.message || 'Ocurrió un error al enviar el correo.');
                    }
                } finally {
                    setSendingEmailScreen(false);
                    resetSubmitButton.disabled = false;
                }
            });
        }

        const resetCodeForm = document.getElementById('resetCodeForm');
        resetCodeForm?.addEventListener('submit', async (event) => {
            event.preventDefault();
            setResetStatus(resetCodeStatus, '');
            verifyResetCodeButton.disabled = true;
            const currentFlow = resetFlow;
            try {
                await submitRecovery('/recuperar_contrasena/verificar', {
                    codigo: resetCodeInputs.map((input) => input.value).join(''),
                });
                if (currentFlow !== resetFlow) return;
                resetCodeModal.hidden = true;
                resetPasswordModal.hidden = false;
                document.getElementById('newPassword').focus();
            } catch (error) {
                if (currentFlow === resetFlow) {
                    setResetStatus(resetCodeStatus, error.message || 'No fue posible verificar el código.');
                }
            } finally {
                updateVerifyCodeButton();
            }
        });

        const changePasswordForm = document.getElementById('changePasswordForm');
        changePasswordForm?.addEventListener('submit', async (event) => {
            event.preventDefault();
            const password = document.getElementById('newPassword').value;
            const confirmation = document.getElementById('confirmPassword').value;
            setResetStatus(changePasswordStatus, '');
            if (password.length < 8 || password.length > 12 || !/[A-Z]/.test(password)
                    || !/[a-z]/.test(password) || !/[0-9]/.test(password) || !/[^A-Za-z0-9]/.test(password)) {
                setResetStatus(changePasswordStatus, 'Use entre 8 y 12 caracteres, con mayúscula, minúscula, número y símbolo.');
                return;
            }
            if (password !== confirmation) {
                setResetStatus(changePasswordStatus, 'Las contraseñas no coinciden.');
                return;
            }
            const button = changePasswordForm.querySelector('button[type="submit"]');
            button.disabled = true;
            const currentFlow = resetFlow;
            try {
                const message = await submitRecovery('/recuperar_contrasena/cambiar', { contrasena: password });
                if (currentFlow !== resetFlow) return;
                changePasswordForm.reset();
                setResetStatus(changePasswordStatus, message, true);
            } catch (error) {
                if (currentFlow === resetFlow) {
                    setResetStatus(changePasswordStatus, error.message || 'No fue posible cambiar la contraseña.');
                }
            } finally {
                button.disabled = false;
            }
        });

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

                try {
                    const result = await submitRoleSelection(rolSelect.value);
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
