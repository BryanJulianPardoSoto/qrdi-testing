(function (window, document) {
    'use strict';

    // Flujo del historial "Asignaciones aceptadas" (vista Ambientes asignados):
    //   1. consultarAceptadas() pide la lista a /ambientes_asignados/aceptadas con los filtros que tengan valor.
    //   2. El filtro por ambiente es exacto y el de instructor busca parte del nombre (LIKE en Java/SQL).
    //   3. "Limpiar" borra los filtros y vuelve a consultar todo el historial.
    //   4. Se recarga con "Actualizar" y cuando asignados.js avisa que se aceptó una entrega.

    function mostrarMensaje(tipo, mensaje) {
        const feedback = document.getElementById('asignacionesFeedback');
        if (!feedback) {
            return;
        }

        feedback.className = `alert alert-${tipo} support-feedback`;
        feedback.textContent = mensaje;
        feedback.classList.remove('d-none');
    }

    // Hace la petición y devuelve el JSON; lanza un error con el mensaje del servidor si falla.
    async function pedirJson(url) {
        const respuesta = await fetch(url, {
            credentials: 'same-origin',
            headers: { Accept: 'application/json' },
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

    // Muestra un mensaje dentro de la tabla vacía.
    function filaVacia(cuerpo, mensaje) {
        const fila = document.createElement('tr');
        const celda = document.createElement('td');
        celda.colSpan = 7;
        celda.className = 'text-center py-4 text-muted';
        celda.textContent = mensaje;
        fila.append(celda);
        cuerpo.replaceChildren(fila);
    }

    // Llena la tabla del historial de asignaciones aceptadas.
    function mostrarAceptadas(cuerpo, aceptadas, hayFiltros) {
        if (aceptadas.length === 0) {
            filaVacia(cuerpo, hayFiltros
                ? 'No hay asignaciones aceptadas con esos filtros.'
                : 'Aún no hay asignaciones aceptadas.');
            return;
        }

        cuerpo.replaceChildren(...aceptadas.map((asignacion) => {
            const fila = document.createElement('tr');
            fila.append(
                crearCelda(`Ambiente ${asignacion.numero_ambiente}`),
                crearCelda(asignacion.instructor),
                crearCelda(asignacion.asignado_desde),
                crearCelda(asignacion.entregado_en),
                crearCelda(asignacion.aceptado_en),
                crearCelda(asignacion.recibido_por),
                crearCelda(asignacion.observacion_entrega || 'Sin observación')
            );
            return fila;
        }));
    }

    function init() {
        const vista = document.getElementById('ambientesAsignados');
        const tabla = document.getElementById('tablaAceptadas');
        const contador = document.getElementById('contadorAceptadas');
        const formulario = document.getElementById('filtroAceptadas');
        const inputAmbiente = document.getElementById('filtroAmbiente');
        const inputInstructor = document.getElementById('filtroInstructor');
        const botonLimpiar = document.getElementById('limpiarFiltroAceptadas');
        const botonActualizar = document.getElementById('actualizarAsignaciones');

        if (!vista?.dataset.acceptedUrl || !tabla || !contador || !formulario
            || !inputAmbiente || !inputInstructor || !botonLimpiar) {
            return;
        }

        // Consulta el historial enviando solo los filtros que tengan valor.
        async function consultarAceptadas() {
            const ambiente = inputAmbiente.value.trim();
            const instructor = inputInstructor.value.trim();

            // El ambiente debe ser un entero positivo; se valida antes de consultar.
            if (ambiente !== '' && !/^[1-9]\d*$/.test(ambiente)) {
                mostrarMensaje('warning', 'El número del ambiente debe ser un número entero positivo.');
                inputAmbiente.focus();
                return;
            }

            const parametros = new URLSearchParams();
            if (ambiente !== '') {
                parametros.set('ambiente', ambiente);
            }
            if (instructor !== '') {
                parametros.set('instructor', instructor);
            }

            const consulta = parametros.toString();
            const url = consulta ? `${vista.dataset.acceptedUrl}?${consulta}` : vista.dataset.acceptedUrl;

            filaVacia(tabla, 'Cargando...');

            try {
                const resultado = await pedirJson(url);
                const aceptadas = resultado.data || [];

                contador.textContent = aceptadas.length;
                mostrarAceptadas(tabla, aceptadas, consulta !== '');
            } catch (error) {
                contador.textContent = 0;
                mostrarMensaje('danger', error.message);
                filaVacia(tabla, 'No fue posible cargar las asignaciones aceptadas.');
            }
        }

        // Enter en cualquier input o el botón "Filtrar" envían el formulario.
        formulario.addEventListener('submit', (event) => {
            event.preventDefault();
            consultarAceptadas();
        });

        botonLimpiar.addEventListener('click', () => {
            formulario.reset();
            consultarAceptadas();
        });

        botonActualizar?.addEventListener('click', consultarAceptadas);

        // asignados.js dispara este evento al dar un visto bueno, para mostrar la nueva aceptada.
        document.addEventListener('asignaciones:entrega-aceptada', consultarAceptadas);

        consultarAceptadas();
    }

    document.addEventListener('DOMContentLoaded', init, { once: true });
}(window, document));
