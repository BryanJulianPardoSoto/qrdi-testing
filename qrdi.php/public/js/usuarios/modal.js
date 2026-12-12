document.addEventListener('DOMContentLoaded', () => {

    const modalTable = document.getElementById('usuarios-modal-table');
    const modalTableBody = document.getElementById('usuarios-tabla-modal');
    const modalUrl = modalTable?.dataset.url;
    const editUrl = modalTable?.dataset.editUrl;
    const puedeEditar = modalTable?.dataset.puedeEditar === '1';
    const puedeEliminar = modalTable?.dataset.puedeEliminar === '1';
    const mostrarAcciones = puedeEditar || puedeEliminar;
    const columnas = mostrarAcciones ? 11 : 10;
    const confirmacionModal = document.getElementById('confirmarEliminacionUsuarioModal');
    const confirmarEliminacion = document.getElementById('confirmarEliminacionUsuario');

    let volverAlListado = false;
    let volverAlListadoTrasEliminar = false;
    let eliminacionPendiente = null;

    if (!modalTable || !modalTableBody || !modalUrl) {
        return;
    }

    // Escapa los valores mostrados en la tabla del modal.
    const escaparHtml = (valor) => String(valor ?? '')
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#039;');

    // Renderiza la tabla del modal con las columnas del usuario y los botones
    // de edición y de eliminación para cada fila.
    const renderizarModalUsuarios = (usuarios) => {
        if (!usuarios.length) {
            modalTableBody.innerHTML = `<tr><td colspan="${columnas}" class="text-center py-4">No hay usuarios registrados.</td></tr>`;
            return;
        }

        modalTableBody.innerHTML = usuarios.map((usuario) => `
            <tr>
                <td>${escaparHtml(usuario.User_ID)}</td>
                <td>${escaparHtml(usuario.User_Name)}</td>
                <td>${escaparHtml(usuario.ID_Number)}</td>
                <td>${escaparHtml(usuario.Phone_Number)}</td>
                <td>${escaparHtml(usuario.Email_Address)}</td>
                <td>${escaparHtml(usuario.Profession)}</td>
                <td>${escaparHtml(usuario.Rol_name)}</td>
                <td><span class="badge ${usuario.User_Estate ? 'bg-success' : 'bg-secondary'}">
                    ${usuario.User_Estate ? 'Activo' : 'Inactivo'}
                </span></td>
                <td>${escaparHtml(usuario.Created_At || '')}</td>
                <td>${escaparHtml(usuario.Updated_At || '')}</td>
                ${mostrarAcciones ? `
                <td class="text-center text-nowrap">
                    <div class="d-flex justify-content-center gap-2">
                        ${puedeEditar ? `<button type="button" class="btn btn-warning btn-sm editar-usuario" data-edit-url="${escaparHtml(`${editUrl}/${usuario.User_ID}`)}"><i class="bi bi-pencil me-1"></i>Editar</button>` : ''}
                        ${puedeEliminar ? `<button type="button" class="btn btn-danger btn-sm eliminar-usuario" data-user-id="${escaparHtml(usuario.User_ID)}"><i class="bi bi-trash me-1"></i>Eliminar</button>` : ''}
                    </div>
                </td>` : ''}
            </tr>
        `).join('');
    };

    // Consulta el usuario por ID y carga el formulario de edición de forma
    // dinámica dentro de la vista de edición, manteniendo el modal listado.
    const abrirModalEdicion = async (url) => {
        const modalElement = document.getElementById('editarUsuarioModal');
        const listadoModalElement = document.getElementById('verUsuariosModal');
        if (!modalElement || !url) {
            return;
        }

        const respuesta = await fetch(url, { headers: { Accept: 'application/json' } });
        if (!respuesta.ok) {
            throw new Error('No fue posible consultar el usuario.');
        }

        const datos = await respuesta.json();
        if (!datos.success || !datos.usuarios?.length) {
            throw new Error(datos.message || 'No fue posible consultar el usuario.');
        }

        const usuario = datos.usuarios[0];

        const campos = {
            'editar_usuario_id': usuario.User_ID,
            'editar_nombre': usuario.User_Name,
            'editar_direccion': usuario.User_Address,
            'editar_cedula': usuario.ID_Number,
            'editar_celular': usuario.Phone_Number,
            'editar_profesion': usuario.Profession,
            'editar_correo': usuario.Email_Address,
            'editar_estado': usuario.User_Estate,
        };

        Object.entries(campos).forEach(([id, valor]) => {
            const campo = document.getElementById(id);
            if (campo) {
                campo.value = valor ?? '';
            }
        });

        const selectRoles = document.getElementById('editar_rol');
        if (selectRoles) {
            const rolesSeleccionados = String(usuario.Roles || '').split(',').filter(Boolean);
            Array.from(selectRoles.options).forEach((opcion) => {
                opcion.selected = rolesSeleccionados.includes(opcion.value);
            });
        }

        const mostrarEdicion = () => bootstrap.Modal.getOrCreateInstance(modalElement).show();
        const listadoModal = listadoModalElement
            ? bootstrap.Modal.getInstance(listadoModalElement)
            : null;

        if (listadoModalElement?.classList.contains('show') && listadoModal) {
            volverAlListado = true;
            listadoModalElement.addEventListener('hidden.bs.modal', mostrarEdicion, { once: true });
            listadoModal.hide();
            return;
        }

        mostrarEdicion();
    };

    // Si el modal de edición se cierra desde una vista previa del listado,
    // se vuelve a mostrar el listado general del modal.
    document.getElementById('editarUsuarioModal')?.addEventListener('hidden.bs.modal', () => {
        if (!volverAlListado) {
            return;
        }

        volverAlListado = false;
        bootstrap.Modal.getOrCreateInstance(document.getElementById('verUsuariosModal')).show();
    });

    // Actualiza el usuario desde el formulario de edición y recarga los
    // listados principal y del modal si la actualización fue correcta.
    document.getElementById('actualizarUsuarioBtn')?.addEventListener('click', async () => {
        const formulario = document.getElementById('formularioEditarUsuario');
        if (!formulario || !validarFormularioUsuario(formulario, 'editar')) {
            return;
        }

        const boton = document.getElementById('actualizarUsuarioBtn');
        const modalElement = document.getElementById('editarUsuarioModal');
        const token = formulario.querySelector('input[name="_token"]')?.value || '';

        boton.disabled = true;

        try {
            const respuesta = await fetch(formulario.action, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                },
                body: new FormData(formulario),
            });
            const resultado = await respuesta.json();

            if (!respuesta.ok || !resultado.success) {
                const errores = resultado.errors ? Object.values(resultado.errors).flat().join(' ') : '';
                throw new Error(errores || resultado.message || 'No fue posible actualizar el usuario.');
            }

            volverAlListado = false;
            bootstrap.Modal.getInstance(modalElement)?.hide();
            window.consultarUsuarios?.(document.getElementById('usuarios-table')?.dataset.url, document.getElementById('usuarios-tabla'));
            window.consultarUsuariosGenerales?.();
            const alertaPagina = document.getElementById('registroAlertaPagina');
            if (alertaPagina) {
                alertaPagina.className = 'alert alert-success';
                alertaPagina.textContent = resultado.message;
                alertaPagina.classList.remove('d-none');
            }
        } catch (error) {
            window.alert(error.message);
        } finally {
            boton.disabled = false;
        }
    });

    // Delegación de eventos para editar o eliminar usuarios desde el modal.
    modalTableBody.addEventListener('click', async (evento) => {
        const botonEditar = evento.target.closest('.editar-usuario');
        if (botonEditar) {
            try {
                await abrirModalEdicion(botonEditar.dataset.editUrl);
            } catch (error) {
                window.alert(error.message);
            }
            return;
        }

        const botonEliminar = evento.target.closest('.eliminar-usuario');
        if (!botonEliminar) {
            return;
        }

        if (!confirmacionModal || !confirmarEliminacion) {
            return;
        }

        eliminacionPendiente = { boton: botonEliminar };
        abrirConfirmacionEliminacion();
    });

    // La confirmación no se apila sobre el listado: se cierra el listado, se abre la
    // confirmación y al terminar se vuelve a mostrar el listado (evita fondos oscuros pegados).
    const abrirConfirmacionEliminacion = () => {
        const listadoElement = document.getElementById('verUsuariosModal');
        const mostrarConfirmacion = () => bootstrap.Modal.getOrCreateInstance(confirmacionModal).show();

        if (listadoElement?.classList.contains('show')) {
            volverAlListadoTrasEliminar = true;
            listadoElement.addEventListener('hidden.bs.modal', mostrarConfirmacion, { once: true });
            bootstrap.Modal.getInstance(listadoElement).hide();
            return;
        }

        mostrarConfirmacion();
    };

    // Al cerrar la confirmación (sea cancelada o tras eliminar) se vuelve al listado si venía de él.
    confirmacionModal?.addEventListener('hidden.bs.modal', () => {
        if (!volverAlListadoTrasEliminar) {
            return;
        }

        volverAlListadoTrasEliminar = false;
        bootstrap.Modal.getOrCreateInstance(document.getElementById('verUsuariosModal')).show();
    });

    confirmarEliminacion?.addEventListener('click', async () => {
        if (!eliminacionPendiente) {
            return;
        }

        try {
            const token = document.getElementById('formularioEditarUsuario')?.querySelector('input[name="_token"]')?.value || '';

            const deleteUrl = modalTable.dataset.deleteUrl || '/eliminar_usuarios';
            const respuesta = await fetch(deleteUrl, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                },
                body: new URLSearchParams({
                    id_usuario: eliminacionPendiente.boton.dataset.userId,
                    _token: token,
                }),
            });

            const resultado = await respuesta.json();
            if (!respuesta.ok || !resultado.success) {
                throw new Error(resultado.message || 'No fue posible eliminar el usuario.');
            }

            const alertaPagina = document.getElementById('registroAlertaPagina');
            if (alertaPagina) {
                alertaPagina.className = 'alert alert-success';
                alertaPagina.textContent = resultado.message;
                alertaPagina.classList.remove('d-none');
            }

            bootstrap.Modal.getInstance(confirmacionModal)?.hide();
            window.consultarUsuariosGenerales?.();
            if (document.getElementById('usuarios-table') && document.getElementById('usuarios-tabla')) {
                window.consultarUsuarios?.(document.getElementById('usuarios-table').dataset.url, document.getElementById('usuarios-tabla'));
            }
        } catch (error) {
            window.alert(error.message);
        } finally {
            eliminacionPendiente = null;
        }
    });

    // Consulta el listado general de usuarios para rellenar el modal.
    const consultarUsuariosGenerales = () => fetch(modalUrl, {
        headers: { Accept: 'application/json' },
    })
        .then((respuesta) => {
            if (!respuesta.ok) {
                throw new Error('No fue posible consultar los usuarios.');
            }
            return respuesta.json();
        })
        .then((datos) => {
            if (!datos.success) {
                throw new Error(datos.message || 'No fue posible consultar los usuarios.');
            }
            const usuarios = Array.isArray(datos.usuarios) ? datos.usuarios : [];
            renderizarModalUsuarios(usuarios);
        })
        .catch((error) => {
            modalTableBody.innerHTML = `<tr><td colspan="11" class="text-center text-danger py-4">${escaparHtml(error.message)}</td></tr>`;
        });

    window.consultarUsuariosGenerales = consultarUsuariosGenerales;
    consultarUsuariosGenerales();
});
