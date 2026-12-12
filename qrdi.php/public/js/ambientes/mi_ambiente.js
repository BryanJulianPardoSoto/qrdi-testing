(function (window, document) {
    'use strict';

    // Flujo de la pestaña "Mi ambiente":
    //   1. Al cargar la vista consulta /ambiente/mi-asignacion.
    //      - Sin ambiente: deja la pestaña "Escanear QR" y envía 'qrdi:iniciar-lector' a lector.js.
    //      - Estado 'assigned' (en clase): muestra la tarjeta con el botón "Terminar clase".
    //      - Estado 'return_pending': muestra que la entrega espera el visto bueno de recepción.
    //   2. Cuando lector.js registra una asignación ('qrdi:asignacion-registrada') vuelve a consultar.
    //   3. "Entregar ambiente" envía la observación a /ambiente/terminar y vuelve a consultar.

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

    function mostrarMensaje(contenedor, mensaje, tipo) {
        const parrafo = document.createElement('p');
        parrafo.className = `fw-semibold text-${tipo} mt-3 mb-0`;
        parrafo.textContent = mensaje;
        contenedor.replaceChildren(parrafo);
    }

    // Agrega una fila "dato: valor" a una lista <dl>.
    function agregarDato(lista, nombre, valor) {
        const termino = document.createElement('dt');
        termino.className = 'col-sm-4 support-detail-label pt-1';
        termino.textContent = nombre;

        const descripcion = document.createElement('dd');
        descripcion.className = 'col-sm-8 mb-2';
        descripcion.textContent = valor || '—';

        lista.append(termino, descripcion);
    }

    // Tarjeta cuando el instructor no tiene ambiente asignado.
    function mostrarSinAsignacion(contenedor) {
        const tarjeta = document.createElement('div');
        tarjeta.className = 'card shadow-sm border';

        const cuerpo = document.createElement('div');
        cuerpo.className = 'card-body text-center text-muted py-5';
        cuerpo.textContent = 'No tiene un ambiente asignado. Escanee el código QR del ambiente en la pestaña "Escanear QR".';

        tarjeta.append(cuerpo);
        contenedor.replaceChildren(tarjeta);
    }

    // Tarjeta con el ambiente asignado. Cambia según el estado de la asignación.
    function mostrarAsignacion(contenedor, asignacion, recargar) {
        const enClase = asignacion.estado === 'assigned';

        const tarjeta = document.createElement('div');
        tarjeta.className = 'card shadow-sm border';

        // Encabezado: número del ambiente y estado.
        const encabezado = document.createElement('div');
        encabezado.className = 'card-header bg-white d-flex justify-content-between align-items-center gap-2';

        const titulo = document.createElement('h2');
        titulo.className = 'h5 fw-bold mb-0';
        titulo.textContent = `Ambiente ${asignacion.numero_ambiente}`;

        const estado = document.createElement('span');
        estado.className = enClase ? 'badge rounded-pill bg-success' : 'badge rounded-pill bg-warning text-dark';
        estado.textContent = enClase ? 'En clase' : 'Entrega pendiente';

        encabezado.append(titulo, estado);

        // Cuerpo: datos del ambiente y de la asignación.
        const cuerpo = document.createElement('div');
        cuerpo.className = 'card-body';

        // Aclara al instructor que este es el ambiente que tiene asignado.
        const aclaracion = document.createElement('p');
        aclaracion.className = 'text-secondary small mb-3';
        aclaracion.textContent = 'Este es el ambiente que tienes asignado actualmente.';
        cuerpo.append(aclaracion);

        const lista = document.createElement('dl');
        lista.className = 'row mb-0';
        agregarDato(lista, 'Capacidad', `${asignacion.capacidad} personas`);
        agregarDato(lista, 'Asignado desde', asignacion.asignado_desde);
        agregarDato(lista, 'Observaciones', asignacion.observaciones || 'Sin observaciones');

        if (!enClase) {
            agregarDato(lista, 'Entregado', asignacion.entregado_en);
            agregarDato(lista, 'Su observación', asignacion.observacion_entrega || 'Sin observación');
        }
        cuerpo.append(lista);

        // Pie: acción disponible según el estado.
        const pie = document.createElement('div');
        pie.className = 'card-footer bg-white d-flex flex-wrap justify-content-end gap-2';

        if (enClase) {
            // Abre #terminarAsignacionModal (definida en ambiente.blade.php).
            const botonTerminar = document.createElement('button');
            botonTerminar.type = 'button';
            botonTerminar.className = 'btn btn-success';
            botonTerminar.dataset.bsToggle = 'modal';
            botonTerminar.dataset.bsTarget = '#terminarAsignacionModal';
            botonTerminar.innerHTML = '<i class="bi bi-box-arrow-right me-1"></i> Terminar clase y entregar ambiente';
            pie.append(botonTerminar);
        } else {
            const aviso = document.createElement('p');
            aviso.className = 'text-secondary small mb-0 me-auto align-self-center';
            aviso.textContent = 'Recepción debe dar el visto bueno para liberar el ambiente.';

            // Permite revisar si recepción ya dio el visto bueno sin recargar la página.
            const botonActualizar = document.createElement('button');
            botonActualizar.type = 'button';
            botonActualizar.className = 'btn btn-outline-success';
            botonActualizar.innerHTML = '<i class="bi bi-arrow-repeat me-1"></i> Actualizar estado';
            botonActualizar.addEventListener('click', recargar);

            pie.append(aviso, botonActualizar);
        }

        tarjeta.append(encabezado, cuerpo, pie);
        contenedor.replaceChildren(tarjeta);
    }

    function iniciarMiAmbiente() {
        const contenedor = document.getElementById('mi-ambiente');
        const tabEscanear = document.getElementById('tab-escanear');
        const tabMiAmbiente = document.getElementById('tab-mi-ambiente');
        const modalTerminar = document.getElementById('terminarAsignacionModal');
        const observacion = document.getElementById('observacion-entrega');
        const contador = document.getElementById('observacion-contador');
        const botonConfirmar = document.getElementById('confirmar-entrega-btn');
        const resultadoEntrega = document.getElementById('entrega-resultado');

        if (!contenedor || !tabEscanear || !tabMiAmbiente || !modalTerminar || !observacion
            || !contador || !botonConfirmar || !resultadoEntrega || !window.bootstrap?.Tab) {
            return;
        }

        let lectorIniciado = false;

        // Consulta la asignación activa y decide qué pestaña mostrar.
        async function cargarAsignacion() {
            try {
                const resultado = await pedirJson(contenedor.dataset.consultUrl);
                const asignacion = resultado.data;

                if (!asignacion) {
                    // Sin ambiente: se habilita el escaneo y se enciende la cámara una sola vez.
                    mostrarSinAsignacion(contenedor);
                    tabEscanear.disabled = false;
                    window.bootstrap.Tab.getOrCreateInstance(tabEscanear).show();
                    iniciarLector();
                    return;
                }

                // Con ambiente: se bloquea el escaneo hasta que recepción dé el visto bueno.
                mostrarAsignacion(contenedor, asignacion, cargarAsignacion);
                tabEscanear.disabled = true;
                window.bootstrap.Tab.getOrCreateInstance(tabMiAmbiente).show();
            } catch (error) {
                // Si falla la consulta se deja escanear; Java vuelve a validar al leer el QR.
                mostrarMensaje(contenedor, error.message, 'danger');
                iniciarLector();
            }
        }

        function iniciarLector() {
            if (lectorIniciado) return;
            lectorIniciado = true;
            document.dispatchEvent(new CustomEvent('qrdi:iniciar-lector'));
        }

        // Contador de caracteres de la observación.
        observacion.addEventListener('input', () => {
            contador.textContent = observacion.value.length;
        });

        // Limpia la modal cada vez que se abre.
        modalTerminar.addEventListener('show.bs.modal', () => {
            observacion.value = '';
            contador.textContent = '0';
            resultadoEntrega.replaceChildren();
        });

        // Envía la entrega del ambiente con la observación para recepción.
        botonConfirmar.addEventListener('click', async () => {
            botonConfirmar.disabled = true;
            try {
                await pedirJson(contenedor.dataset.finishUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                        'X-CSRF-TOKEN': contenedor.dataset.csrfToken,
                    },
                    body: new URLSearchParams({ observacion: observacion.value.trim() }),
                });

                window.bootstrap.Modal.getOrCreateInstance(modalTerminar).hide();
                await cargarAsignacion();
            } catch (error) {
                mostrarMensaje(resultadoEntrega, error.message, 'danger');
            } finally {
                botonConfirmar.disabled = false;
            }
        });

        // lector.js avisa cuando el instructor acepta una asignación.
        document.addEventListener('qrdi:asignacion-registrada', cargarAsignacion);

        cargarAsignacion();
    }

    document.addEventListener('DOMContentLoaded', iniciarMiAmbiente, { once: true });
}(window, document));
