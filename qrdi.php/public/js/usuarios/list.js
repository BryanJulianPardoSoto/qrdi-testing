document.addEventListener('DOMContentLoaded', () => {
    const mainTable = document.getElementById('usuarios-table');
    const mainTableBody = document.getElementById('usuarios-tabla');
    const modalTable = document.getElementById('usuarios-modal-table');
    const modalTableBody = document.getElementById('usuarios-tabla-modal');
    const busqueda = document.getElementById('ambientes-search');

    const escaparHtml = (valor) => String(valor ?? '')
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#039;');

    // Renderiza la tabla principal de usuarios en la vista.
    const renderizarUsuarios = (tablaDestino, usuarios) => {
        if (!usuarios.length) {
            tablaDestino.innerHTML = '<tr><td colspan="9" class="text-center py-4">No hay usuarios registrados.</td></tr>';
            return;
        }

        tablaDestino.innerHTML = usuarios.map((usuario) => `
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
                <td>${escaparHtml(usuario.Created_At || usuario.U_Created_At || '')}</td>
            </tr>
        `).join('');
    };

    // Consulta la API para cargar el listado principal de usuarios.
    const consultarUsuarios = (url, tablaDestino, limit = null) => {
        if (!tablaDestino) {
            return;
        }

        fetch(url, {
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
                let usuarios = Array.isArray(datos.usuarios) ? datos.usuarios : [];
                if (limit) {
                    usuarios = usuarios.slice(0, limit);
                }
                renderizarUsuarios(tablaDestino, usuarios);
            })
            .catch((error) => {
                tablaDestino.innerHTML = `<tr><td colspan="9" class="text-center text-danger py-4">${escaparHtml(error.message)}</td></tr>`;
            });
    };

    window.consultarUsuarios = consultarUsuarios;

    if (mainTable && mainTableBody) {
        consultarUsuarios(mainTable.dataset.url, mainTableBody);
    }

    // Busca de texto en el listado principal y en el modal de usuarios.
    busqueda?.addEventListener('input', () => {
        const texto = busqueda.value.trim().toLowerCase();
        [mainTableBody, modalTableBody].forEach((tablaDestino) => {
            if (!tablaDestino) {
                return;
            }
            tablaDestino.querySelectorAll('tr').forEach((fila) => {
                fila.hidden = texto !== '' && !fila.textContent.toLowerCase().includes(texto);
            });
        });
    });
});
