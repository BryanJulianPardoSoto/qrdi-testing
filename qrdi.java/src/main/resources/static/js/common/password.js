(function (document) {
    'use strict';
    // 

    function init() {
        document.querySelectorAll('.toggle-password').forEach((button) => {
            button.addEventListener('click', () => {
                const input = document.getElementById(button.dataset.passwordTarget);
                const icon = button.querySelector('i');
                if (!input) {
                    return;
                }

                const isHidden = input.type === 'password';
                input.type = isHidden ? 'text' : 'password';
                button.setAttribute('aria-pressed', String(isHidden));
                const label = isHidden ? 'Ocultar contraseña' : 'Mostrar contraseña';
                button.setAttribute('aria-label', label);
                button.setAttribute('title', label);
                icon?.classList.toggle('fa-eye', !isHidden);
                icon?.classList.toggle('fa-eye-slash', isHidden);
            });
        });
    }

    document.addEventListener('DOMContentLoaded', init, { once: true });
}(document));