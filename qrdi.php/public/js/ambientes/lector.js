(function (window, document) {
    'use strict';

    // Flujo del lector QR (pestaña "Escanear QR"):
    //   1. Espera el evento 'qrdi:iniciar-lector' que envía mi_ambiente.js cuando el instructor
    //      NO tiene un ambiente asignado. Si lo tiene, la cámara nunca se enciende.
    //   2. Al leer un QR consulta /ambiente/consultar-qr y abre la modal con el ambiente y su inventario.
    //   3. "Aceptar asignación" envía el mismo código QR a /ambiente/asignar.
    //   4. Si se asigna, apaga la cámara y envía 'qrdi:asignacion-registrada' para que
    //      mi_ambiente.js muestre la pestaña "Mi ambiente".

    const advertenciaOriginal = console.warn.bind(console);
    console.warn = (...args) => {
        if (typeof args[0] === 'string' && args[0].includes('No MultiFormat Readers')) {
            return;
        }
        advertenciaOriginal(...args);
    };

    // Muestra un mensaje en el contenedor indicado.

    function mostrarMensaje(contenedor, mensaje, tipo) {
        const parrafo = document.createElement('p');
        parrafo.className = `text-center fw-semibold text-${tipo} p-3 mb-0`;
        parrafo.textContent = mensaje;
        contenedor.replaceChildren(parrafo);
    }

    // Crea una tabla con encabezado verde (clase qr-result-table) a partir de columnas y filas.
    function crearTabla(titulo, columnas, filas) {
        const contenedorTabla = document.createElement('div');
        contenedorTabla.className = 'qr-result-table';

        const tabla = document.createElement('table');
        tabla.className = 'table table-sm align-middle mb-0';

        const caption = document.createElement('caption');
        caption.className = 'visually-hidden';
        caption.textContent = titulo;
        tabla.append(caption);

        const encabezado = document.createElement('thead');
        const filaEncabezado = document.createElement('tr');
        columnas.forEach((texto) => {
            const celda = document.createElement('th');
            celda.scope = 'col';
            celda.textContent = texto;
            filaEncabezado.append(celda);
        });
        encabezado.append(filaEncabezado);
        tabla.append(encabezado);

        const cuerpo = document.createElement('tbody');
        filas.forEach((valores) => {
            const fila = document.createElement('tr');
            valores.forEach((valor) => {
                const celda = document.createElement('td');
                celda.textContent = valor ?? '';
                fila.append(celda);
            });
            cuerpo.append(fila);
        });
        tabla.append(cuerpo);

        contenedorTabla.append(tabla);
        return contenedorTabla;
    }

    // Dibuja en la modal los datos del ambiente y su inventario usando textContent para seguridad.
    function mostrarAmbiente(contenedor, ambiente, inventario) {
        const contenedorPrincipal = document.createElement('div');

        // Datos generales del ambiente en una lista de dos columnas.
        const datos = [
            ['Capacidad', `${ambiente.capacidad ?? ''} personas`],
            ['Estado', ambiente.estado_ambiente === 1 ? 'Disponible' : 'No disponible'],
            ['Observaciones', ambiente.observaciones || 'Sin observaciones'],
        ];

        const lista = document.createElement('dl');
        lista.className = 'row mb-3';
        datos.forEach(([nombre, valor]) => {
            const termino = document.createElement('dt');
            termino.className = 'col-sm-4 support-detail-label pt-1';
            termino.textContent = nombre;

            const descripcion = document.createElement('dd');
            descripcion.className = 'col-sm-8 mb-2';
            descripcion.textContent = valor;

            lista.append(termino, descripcion);
        });
        contenedorPrincipal.append(lista);

        // Inventario del ambiente.
        const tituloInventario = document.createElement('h3');
        tituloInventario.className = 'h6 fw-semibold mb-2';
        tituloInventario.textContent = `Inventario del ambiente (${inventario.length})`;
        contenedorPrincipal.append(tituloInventario);

        if (inventario.length > 0) {
            const filas = inventario.map((item) => [item.nombre, item.cantidad, item.estado]);
            contenedorPrincipal.append(crearTabla('Inventario del ambiente', ['Artículo', 'Cantidad', 'Estado'], filas));
        } else {
            const mensaje = document.createElement('p');
            mensaje.className = 'text-muted mb-0';
            mensaje.textContent = 'Este ambiente no tiene inventario registrado.';
            contenedorPrincipal.append(mensaje);
        }

        contenedor.replaceChildren(contenedorPrincipal);
    }

    // Consulta el ambiente detectado en el endpoint generado por Laravel.
    // Extrae datos del ambiente e inventario de la respuesta JSON de Java.
    async function consultarAmbiente(url, codigo) {

        const endpoint = new URL(url, window.location.origin);
        endpoint.searchParams.set('qr', codigo);

        const respuesta = await fetch(endpoint.href, {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin',
        });
        const resultado = await respuesta.json();

        if (!respuesta.ok || resultado.success !== true) {
            throw new Error(resultado.message || 'No fue posible consultar el ambiente.');
        }

        if (!resultado.data || !resultado.data.ambiente || !Array.isArray(resultado.data.inventario)) {
            throw new Error('La respuesta no contiene los datos del ambiente y su inventario.');
        }

        return {
            ambiente: resultado.data.ambiente,
            inventario: resultado.data.inventario
        };
    }

    function iniciarLector() {
        const lector = document.getElementById('reader');
        const resultado = document.getElementById('resultado');
        const modal = document.getElementById('mostrarAmbienteModal');
        const tituloModal = document.getElementById('mostrarAmbienteModalLabel');
        const detalleModal = document.getElementById('modal-ambiente-detalle');
        const botonReescanear = document.getElementById('reescanear-btn');
        const botonAsignar = document.getElementById('asignar-btn');
        const resultadoAsignacion = document.getElementById('asignacion-resultado');
        const url = lector?.dataset.consultUrl;
        const urlAsignar = lector?.dataset.assignUrl;

        if (!lector || !resultado || !modal || !tituloModal || !detalleModal || !botonReescanear
            || !botonAsignar || !resultadoAsignacion || !url || !urlAsignar
            || typeof window.Html5QrcodeScanner === 'undefined'
            || !window.bootstrap?.Modal) {
            return;
        }

        let codigoAnterior = '';
        let codigoParaAsignar = '';   // QR del ambiente mostrado en la modal
        let lecturaPausada = false;
        let asignacionRegistrada = false;
        let scanner = null;

        const modalBootstrap = window.bootstrap.Modal.getOrCreateInstance(modal);

        // Si el instructor cierra la modal sin aceptar, se ofrece volver a escanear.
        modal.addEventListener('hidden.bs.modal', () => {
            if (asignacionRegistrada) {
                return;
            }
            codigoParaAsignar = '';
            mostrarMensaje(resultado, 'No se aceptó la asignación.', 'secondary');
            botonReescanear.classList.remove('d-none');
        });

        // Envía el código QR del ambiente mostrado y comunica el resultado al instructor.
        botonAsignar.addEventListener('click', async () => {
            if (!codigoParaAsignar) return;

            botonAsignar.disabled = true;
            try {
                const respuesta = await fetch(urlAsignar, {
                    method: 'POST',
                    headers: {
                        Accept: 'application/json',
                        'Content-Type': 'application/x-www-form-urlencoded',
                        'X-CSRF-TOKEN': lector.dataset.csrfToken,
                    },
                    credentials: 'same-origin',
                    body: new URLSearchParams({ qr: codigoParaAsignar }),
                });
                const datos = await respuesta.json();
                if (!respuesta.ok || datos.success !== true) {
                    throw new Error(datos.message || 'No fue posible asignar el ambiente.');
                }

                // Asignación registrada: se apaga la cámara y se avisa a mi_ambiente.js.
                asignacionRegistrada = true;
                codigoParaAsignar = '';
                modalBootstrap.hide();
                mostrarMensaje(resultado, datos.message, 'success');
                Promise.resolve(scanner?.clear()).catch(() => {});
                document.dispatchEvent(new CustomEvent('qrdi:asignacion-registrada'));
            } catch (error) {
                mostrarMensaje(resultadoAsignacion, error.message, 'danger');
            } finally {
                botonAsignar.disabled = false;
            }
        });

        async function codigoDetectado(codigo) {
            if (!codigo || lecturaPausada || codigo === codigoAnterior) {
                return;
            }

            codigoAnterior = codigo;
            lecturaPausada = true;
            codigoParaAsignar = '';
            resultadoAsignacion.replaceChildren();
            mostrarMensaje(resultado, 'Consultando ambiente...', 'secondary');

            try {
                const datos = await consultarAmbiente(url, codigo);

                // Llena la modal con el ambiente y su inventario y la muestra.
                codigoParaAsignar = codigo;
                tituloModal.textContent = `Ambiente ${datos.ambiente.numero_ambiente}`;
                mostrarAmbiente(detalleModal, datos.ambiente, datos.inventario);
                mostrarMensaje(resultado, 'Código QR correcto.', 'success');
                modalBootstrap.show();
            } catch (error) {
                mostrarMensaje(resultado, error.message, 'danger');
                botonReescanear.classList.remove('d-none');
            }
        }

        function crearScanner() {
            scanner = new window.Html5QrcodeScanner('reader', {
                fps: 10,
                qrbox: 250,
            });
            scanner.render(codigoDetectado);
        }

        botonReescanear.addEventListener('click', () => {
            codigoAnterior = '';
            lecturaPausada = false;
            codigoParaAsignar = '';
            resultadoAsignacion.replaceChildren();
            botonReescanear.classList.add('d-none');
            mostrarMensaje(resultado, 'Esperando lectura del código QR...', 'secondary');

            Promise.resolve(scanner?.clear()).catch(() => {}).finally(crearScanner);
        });

        // La cámara solo se enciende cuando mi_ambiente.js confirma que no hay ambiente asignado.
        document.addEventListener('qrdi:iniciar-lector', () => {
            if (scanner) return;
            asignacionRegistrada = false;
            mostrarMensaje(resultado, 'Esperando lectura del código QR...', 'secondary');
            crearScanner();
        });
    }

    document.addEventListener('DOMContentLoaded', iniciarLector, { once: true });
}(window, document));
