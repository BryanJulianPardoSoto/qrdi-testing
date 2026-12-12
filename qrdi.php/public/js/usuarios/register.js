document.addEventListener('DOMContentLoaded', () => {

    const form = document.getElementById('formularioRegistro');
    const alerta = document.getElementById('registroAlerta');
    const alertaPagina = document.getElementById('registroAlertaPagina');
    const mainTable = document.getElementById('usuarios-table');
    const mainTableBody = document.getElementById('usuarios-tabla');
    const modalTable = document.getElementById('usuarios-modal-table');
    const modalTableBody = document.getElementById('usuarios-tabla-modal');

    if (!form || !alerta) {
        return;
    }

    // Registro de usuarios mediante petición AJAX y manejo de feedback.
    form.addEventListener('submit', async (evento) => {
        evento.preventDefault();

        if (!validarFormularioUsuario(form, 'registro', true)) {
            return;
        }

        const token = form.querySelector('input[name="_token"]')?.value || '';
        const datos = new FormData(form);

        alerta.className = 'alert d-none';
        alerta.textContent = '';

        try {
            const respuesta = await fetch('/registrar_usuarios', {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                },
                body: datos,
            });

            const resultado = await respuesta.json();
            const ok = respuesta.ok && resultado.success;

            alerta.className = ok ? 'alert alert-success' : 'alert alert-danger';

            // Los errores de validación (incluida la cédula o el correo repetidos) llegan en errors
            // con su mensaje específico; los errores de servidor llegan en message.
            const errores = resultado.errors
                ? Object.values(resultado.errors).flat().join(' ')
                : '';
            alerta.textContent = ok
                ? resultado.message
                : errores || resultado.message || 'No fue posible completar el registro.';

            alerta.classList.remove('d-none');

            if (ok) {
                if (alertaPagina) {
                    alertaPagina.className = 'alert alert-success';
                    alertaPagina.textContent = resultado.message || 'Usuario registrado correctamente.';
                    alertaPagina.classList.remove('d-none');
                }
                form.reset();
                const modal = bootstrap.Modal.getInstance(document.getElementById('environmentModal'));
                modal?.hide();
                if (mainTable && mainTableBody) {
                    window.consultarUsuarios?.(mainTable.dataset.url, mainTableBody);
                }
                if (modalTable && modalTableBody) {
                    window.consultarUsuariosGenerales?.();
                }
            }
        } catch (error) {
            alerta.className = 'alert alert-danger';
            alerta.textContent = error.message || 'No fue posible completar el registro.';
            alerta.classList.remove('d-none');
        }
    });
});
