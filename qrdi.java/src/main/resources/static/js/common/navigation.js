(function (window, document) {
    'use strict';

    function showLogoutModal(button) {
        const target = button.dataset.bsTarget;
        const modal = target ? document.querySelector(target) : null;

        if (!modal || !window.bootstrap?.Modal) {
            return;
        }

        window.bootstrap.Modal.getOrCreateInstance(modal).show();
    }

    function initLogoutButtons() {
        document.querySelectorAll('.logout-trigger').forEach((button) => {
            button.addEventListener('click', (event) => {
                event.preventDefault();
                event.stopPropagation();

                const sidebar = button.closest('.offcanvas');
                if (!sidebar || !sidebar.classList.contains('show')) {
                    showLogoutModal(button);
                    return;
                }

                const closeSidebar = () => showLogoutModal(button);
                sidebar.addEventListener('hidden.bs.offcanvas', closeSidebar, { once: true });
                window.bootstrap.Offcanvas.getOrCreateInstance(sidebar).hide();
            }, true);
        });
    }

    document.addEventListener('DOMContentLoaded', initLogoutButtons, { once: true });
}(window, document));