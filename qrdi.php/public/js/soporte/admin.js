(function (window, document) {
    'use strict';

    function showFeedback(type, message) {
        const feedback = document.getElementById('supportFeedback');
        if (!feedback) {
            return;
        }

        feedback.className = `alert alert-${type} support-feedback`;
        feedback.textContent = message;
        feedback.classList.remove('d-none');
    }

    function getCsrfToken() {
        return document.querySelector('meta[name="csrf-token"]')?.content || '';
    }

    function setSaveButtonState(button, loading) {
        button.disabled = loading;
        button.replaceChildren();

        const icon = document.createElement('span');
        icon.className = loading
            ? 'spinner-border spinner-border-sm me-1'
            : 'bi bi-check2-circle me-1';
        icon.setAttribute('aria-hidden', 'true');
        button.append(icon, document.createTextNode(loading ? 'Resolviendo...' : 'Resolver solicitud'));
    }

    // Centraliza las respuestas JSON y los encabezados comunes del módulo.
    async function requestForm(url, formData) {
        const response = await fetch(url, {
            method: 'POST',
            credentials: 'same-origin',
            body: formData,
            headers: {
                Accept: 'application/json',
            },
        });
        const contentType = response.headers.get('content-type') || '';
        if (!contentType.includes('application/json')) {
            throw new Error('No fue posible comunicarse con el servidor. Inténtelo nuevamente más tarde.');
        }

        const result = await response.json();

        if (!response.ok || result.success === false) {
            throw new Error(result.message || 'No fue posible completar la solicitud.');
        }

        return result;
    }

    // Carga en el modal los datos del reporte seleccionado desde sus data-*.
    function fillSupportModal(button, saveButton) {
        const values = {
            modalSupportId: button.dataset.supportId,
            modalSupportName: button.dataset.supportName,
            modalSupportEmail: button.dataset.supportEmail,
            modalSupportPhone: button.dataset.supportPhone,
            modalSupportReport: button.dataset.supportReport,
            supportSolution: button.dataset.supportSolution,
        };

        Object.entries(values).forEach(([id, value]) => {
            const field = document.getElementById(id);
            if (field) {
                field.value = value || '';
            }
        });

        saveButton.dataset.supportId = button.dataset.supportId;
    }

    // Resuelve la solicitud y la retira del listado de tickets pendientes.
    async function updateSupport(saveButton, supportModal) {
        const supportId = saveButton.dataset.supportId;
        const solution = document.getElementById('supportSolution')?.value || '';

        setSaveButtonState(saveButton, true);

        try {
            const updateUrl = saveButton.dataset.updateUrl.replace('__ID__', encodeURIComponent(supportId));
            await requestForm(updateUrl, new URLSearchParams({
                _token: getCsrfToken(),
                solution,
            }));

            document.querySelectorAll(`[data-support-row="${CSS.escape(supportId)}"]`).forEach((row) => row.remove());
            renderEmptyTableRows();

            showFeedback('success', 'Solicitud resuelta exitosamente.');
            window.bootstrap?.Modal.getInstance(supportModal)?.hide();
        } catch (error) {
            showFeedback('danger', error.message);
        } finally {
            setSaveButtonState(saveButton, false);
        }
    }

    // Mantiene un mensaje consistente cuando se elimina la última fila.
    function renderEmptyTableRows() {
        document.querySelectorAll('.support-table-scroll tbody').forEach((tableBody) => {
            if (tableBody.querySelector('[data-support-row]')) {
                return;
            }

            const row = document.createElement('tr');
            const cell = document.createElement('td');
            cell.colSpan = 7;
            cell.className = 'text-center py-4 text-muted';
            cell.textContent = 'No hay solicitudes de soporte registradas.';
            row.append(cell);
            tableBody.replaceChildren(row);
        });
    }

    function init() {
        const supportModal = document.getElementById('cambiarestadoModal');
        const saveButton = document.getElementById('saveSupportChanges');
        const confirmacionModal = document.getElementById('confirmarEliminacionSoporteModal');
        const confirmarEliminacion = document.getElementById('confirmarEliminacionSoporte');
        let eliminacionPendiente = null;

        if (!supportModal || !saveButton || !confirmacionModal || !confirmarEliminacion) {
            return;
        }

        supportModal.addEventListener('show.bs.modal', (event) => {
            if (event.relatedTarget) {
                fillSupportModal(event.relatedTarget, saveButton);
            }
        });

        saveButton.addEventListener('click', () => updateSupport(saveButton, supportModal));

        // La eliminación usa delegación por botón y conserva el estado ante errores.
        document.querySelectorAll('.delete-support-button').forEach((deleteButton) => {
            deleteButton.addEventListener('click', () => {
                eliminacionPendiente = deleteButton;
                bootstrap.Modal.getOrCreateInstance(confirmacionModal).show();
            });
        });

        confirmarEliminacion.addEventListener('click', async () => {
            if (!eliminacionPendiente) {
                return;
            }

            const deleteButton = eliminacionPendiente;
            const supportId = deleteButton.dataset.supportId;
            confirmarEliminacion.disabled = true;
            deleteButton.disabled = true;
            try {
                await requestForm(deleteButton.dataset.deleteUrl, new URLSearchParams({
                    _token: getCsrfToken(),
                    _method: 'DELETE',
                }));

                document.querySelectorAll(`[data-support-row="${CSS.escape(supportId)}"]`).forEach((row) => row.remove());
                renderEmptyTableRows();
                showFeedback('success', 'Reporte eliminado correctamente.');
                bootstrap.Modal.getInstance(confirmacionModal)?.hide();
            } catch (error) {
                showFeedback('danger', error.message);
                deleteButton.disabled = false;
            } finally {
                eliminacionPendiente = null;
                confirmarEliminacion.disabled = false;
            }
        });
    }

    document.addEventListener('DOMContentLoaded', init, { once: true });
}(window, document));