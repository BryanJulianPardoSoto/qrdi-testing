(function (window, document) {
    'use strict';

    // Flujo de la vista "Ambientes asignados" (recepción y administrador):
    //   1. consultarAsignaciones() pide la lista a /ambientes_asignados/consultar.
    //   2. Las asignaciones con estado 'return_pending' van a "Entregas pendientes de visto bueno";
    //      las de estado 'assigned' van a "Ambientes en clase".
    //   3. "Dar visto bueno" abre la modal con la observación del instructor.
    //   4. Al confirmar se envía a /ambientes_asignados/aceptar y se recarga la lista.
    //   5. Luego dispara 'asignaciones:entrega-aceptada' para que aceptadas.js recargue el historial.

    function mostrarMensaje(tipo, mensaje) {
        const feedback = document.getElementById('asignacionesFeedback');
        if (!feedback) {
            return;
        }

        feedback.className = `alert alert-${tipo} support-feedback`;
        feedback.textContent = mensaje;
        feedback.classList.remove('d-none');
    }

    function obtenerCsrfToken() {
        return document.querySelector('meta[name="csrf-token"]')?.content || '';
    }

    // Hace la petición y devuelve el JSON; lanza un error con el mensaje de Java si falla.
    async function pedirJson(url, opciones = {}) {
        const respuesta = await fetch(url, {
            credentials: 'same-origin',
            ...opciones,
            headers: { Accept: 'application/json', ...(opciones.headers || {}) },
        });
        const resultado = await respuesta.json();

        if (!respuesta.ok || resultado.success !== true) {
            throw new Error(resultado.message || 'No fue posible completar la solicitud.');
        }

        return resultado;
    }

    // Crea una celda de texto (textContent evita inyectar HTML).
    function crearCelda(texto) {
        const celda = document.createElement('td');
        celda.textContent = texto || '—';
        return celda;
    }

    // Muestra un mensaje dentro de una tabla vacía.
    function filaVacia(cuerpo, columnas, mensaje) {
        const fila = document.createElement('tr');
        const celda = document.createElement('td');
        celda.colSpan = columnas;
        celda.className = 'text-center py-4 text-muted';
        celda.textContent = mensaje;
        fila.append(celda);
        cuerpo.replaceChildren(fila);
    }

    // Llena la tabla de entregas pendientes. Cada fila tiene su botón "Dar visto bueno".
    function mostrarPendientes(cuerpo, pendientes) {
        if (pendientes.length === 0) {
            filaVacia(cuerpo, 6, 'No hay entregas pendientes.');
            return;
        }

        cuerpo.replaceChildren(...pendientes.map((asignacion) => {
            const fila = document.createElement('tr');

            // Los datos se guardan en data-* para llenar la modal (igual que en soportes).
            const boton = document.createElement('button');
            boton.type = 'button';
            boton.className = 'btn btn-success btn-sm';
            boton.dataset.bsToggle = 'modal';
            boton.dataset.bsTarget = '#vistoBuenoModal';
            boton.dataset.assignmentId = asignacion.id;
            boton.dataset.ambiente = asignacion.numero_ambiente;
            boton.dataset.instructor = asignacion.instructor;
            boton.dataset.observacion = asignacion.observacion_entrega || '';
            boton.innerHTML = '<i class="bi bi-check2-circle me-1"></i>Dar visto bueno';

            const celdaAccion = document.createElement('td');
            celdaAccion.className = 'text-end text-nowrap';
            celdaAccion.append(boton);

            fila.append(
                crearCelda(`Ambiente ${asignacion.numero_ambiente}`),
                crearCelda(asignacion.instructor),
                crearCelda(asignacion.asignado_desde),
                crearCelda(asignacion.entregado_en),
                crearCelda(asignacion.observacion_entrega || 'Sin observación'),
                celdaAccion
            );
            return fila;
        }));
    }

    // Llena la tabla de ambientes que siguen en clase.
    function mostrarEnClase(cuerpo, enClase) {
        if (enClase.length === 0) {
            filaVacia(cuerpo, 4, 'No hay ambientes en clase.');
            return;
        }

        cuerpo.replaceChildren(...enClase.map((asignacion) => {
            const fila = document.createElement('tr');

            const estado = document.createElement('span');
            estado.className = 'badge rounded-pill bg-success';
            estado.textContent = 'En clase';
            const celdaEstado = document.createElement('td');
            celdaEstado.append(estado);

            fila.append(
                crearCelda(`Ambiente ${asignacion.numero_ambiente}`),
                crearCelda(asignacion.instructor),
                crearCelda(asignacion.asignado_desde),
                celdaEstado
            );
            return fila;
        }));
    }

    function init() {
        const vista = document.getElementById('ambientesAsignados');
        const tablaPendientes = document.getElementById('tablaPendientes');
        const tablaEnClase = document.getElementById('tablaEnClase');
        const contador = document.getElementById('contadorPendientes');
        const botonActualizar = document.getElementById('actualizarAsignaciones');
        const modal = document.getElementById('vistoBuenoModal');
        const botonConfirmar = document.getElementById('confirmarVistoBueno');

        if (!vista || !tablaPendientes || !tablaEnClase || !contador || !botonActualizar
            || !modal || !botonConfirmar || !window.bootstrap?.Modal) {
            return;
        }

        // Consulta la lista y la reparte en las dos tablas según su estado.
        async function consultarAsignaciones() {
            try {
                const resultado = await pedirJson(vista.dataset.consultUrl);
                const asignaciones = resultado.data || [];

                const pendientes = asignaciones.filter((asignacion) => asignacion.estado === 'return_pending');
                const enClase = asignaciones.filter((asignacion) => asignacion.estado === 'assigned');

                contador.textContent = pendientes.length;
                mostrarPendientes(tablaPendientes, pendientes);
                mostrarEnClase(tablaEnClase, enClase);
            } catch (error) {
                mostrarMensaje('danger', error.message);
                filaVacia(tablaPendientes, 6, 'No fue posible cargar las entregas.');
                filaVacia(tablaEnClase, 4, 'No fue posible cargar los ambientes.');
            }
        }

        // Carga en la modal los datos de la entrega seleccionada desde sus data-*.
        modal.addEventListener('show.bs.modal', (event) => {
            const boton = event.relatedTarget;
            if (!boton) {
                return;
            }

            document.getElementById('vistoBuenoAmbiente').value = `Ambiente ${boton.dataset.ambiente}`;
            document.getElementById('vistoBuenoInstructor').value = boton.dataset.instructor;
            document.getElementById('vistoBuenoObservacion').value = boton.dataset.observacion || 'Sin observación';
            botonConfirmar.dataset.assignmentId = boton.dataset.assignmentId;
        });

        // Envía el visto bueno; Java guarda al usuario de la sesión como quien recibió el ambiente.
        botonConfirmar.addEventListener('click', async () => {
            botonConfirmar.disabled = true;
            try {
                const resultado = await pedirJson(vista.dataset.acceptUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                        'X-CSRF-TOKEN': obtenerCsrfToken(),
                    },
                    body: new URLSearchParams({ assignmentId: botonConfirmar.dataset.assignmentId }),
                });

                window.bootstrap.Modal.getInstance(modal)?.hide();
                mostrarMensaje('success', resultado.message);
                await consultarAsignaciones();

                // Avisa a aceptadas.js para que recargue el historial con la entrega recién aceptada.
                document.dispatchEvent(new CustomEvent('asignaciones:entrega-aceptada'));
            } catch (error) {
                mostrarMensaje('danger', error.message);
            } finally {
                botonConfirmar.disabled = false;
            }
        });

        botonActualizar.addEventListener('click', consultarAsignaciones);

        consultarAsignaciones();
    }

    document.addEventListener('DOMContentLoaded', init, { once: true });
}(window, document));
