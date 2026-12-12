// inventario.js - Vista de inventario (templates/inventario.html).
//
// Organización del archivo:
//   1. consultar()          -> única función que hace fetch al controlador (InventarioController).
//   2. Elementos y estado   -> referencias al HTML y datos guardados en memoria.
//   3. Mensajes             -> alertas de Bootstrap y traducción de errores.
//   4. Tabla de inventario  -> dibujar filas y botones de acción.
//   5. Carga de datos       -> ambientes, catálogo de productos e inventarios.
//   6. Modales              -> editar, detalles y formulario de productos.
//   7. Eventos              -> qué pasa al hacer clic o enviar cada formulario.
//   8. Inicio               -> carga inicial de la página.
//
// Todo el texto que viene del servidor se escribe con textContent (nunca innerHTML)
// para que se muestre como texto y no se ejecute como HTML.

// ===================================================================
// 1. Petición al servidor
// ===================================================================

// Centraliza las peticiones HTTP al controlador.
// Cada endpoint responde JSON con success y message; las consultas también incluyen
// la colección solicitada (ambientes, inventarios o productos).
async function consultar(url, opciones = {}) {
    // Limita las solicitudes para informar cuando el servidor no responde a tiempo.
    const controlador = new AbortController();
    const temporizador = setTimeout(() => controlador.abort(), 15000);

    try {
        const respuesta = await fetch(url, {
            headers: { Accept: 'application/json' },
            ...opciones,
            signal: controlador.signal,
        });

        let resultado;
        try {
            resultado = await respuesta.json();
        } catch {
            throw new Error('No fue posible leer la respuesta del servidor. Inténtelo nuevamente más tarde.');
        }

        if (!respuesta.ok || !resultado.success) {
            const error = new Error(resultado.message || 'No fue posible realizar la operación.');
            error.status = respuesta.status;
            error.errorId = resultado.errorId;
            throw error;
        }

        return resultado;
    } catch (error) {
        if (controlador.signal.aborted) {
            const errorTiempo = new Error('El servidor tardó demasiado en responder.');
            errorTiempo.status = 504;
            throw errorTiempo;
        }
        throw error;
    } finally {
        clearTimeout(temporizador);
    }
}

document.addEventListener('DOMContentLoaded', () => {
    // ===================================================================
    // 2. Elementos del HTML y estado de la vista
    // ===================================================================

    // Estos IDs deben coincidir con los elementos definidos en templates/inventario.html.
    // Cada ID se escribe una sola vez: la clave es el nombre que usa el script.
    const ids = {
        mensaje: 'inventario-mensaje',
        mensajeAmbientes: 'ambientes-mensaje',
        ambienteEdicion: 'ambiente-edicion',
        formularioConsulta: 'formulario-consulta-especifica',
        formularioEdicion: 'formulario-edicion',
        resultados: 'inventario-resultados',
        botonConsultaGeneral: 'consultar-todos-boton',
        botonGuardar: 'guardar-cambios-boton',
        modalEdicion: 'edicion-inventario-modal',
        modalDetalles: 'detalles-inventario-modal',
        modalEliminar: 'eliminar-inventario-modal',
        botonEliminar: 'confirmar-eliminar-boton',
        formularioConsultaAmbiente: 'formulario-consulta-ambiente',
        formularioConsultaProducto: 'formulario-consulta-producto',
        ambienteConsulta: 'consultaAmbienteId',
        ambientesLista: 'ambientes-lista',
        productoConsulta: 'consultaProductId',
        filtroTipo: 'filtro-tipo',
        productoEdicion: 'edicion-productName',
        botonProductos: 'abrir-productos-boton',
        modalProductos: 'productos-modal',
        mensajeProductos: 'productos-mensaje',
        formularioProducto: 'formulario-producto',
        tipoProducto: 'producto-productType',
        botonGuardarProducto: 'guardar-producto-boton',
        botonCancelarProducto: 'cancelar-producto-boton',
        resultadosProductos: 'productos-resultados',
    };

    const el = {};
    const faltantes = Object.entries(ids)
        .filter(([clave, id]) => !(el[clave] = document.getElementById(id)))
        .map(([, id]) => id);

    if (faltantes.length || typeof bootstrap === 'undefined') {
        // Informa en consola qué impide iniciar la vista y avisa en la tabla.
        faltantes.forEach((id) => console.error(`Falta el elemento #${id}.`));
        if (typeof bootstrap === 'undefined') {
            console.error('Falta la biblioteca bootstrap.');
        }
        if (el.resultados) {
            el.resultados.replaceChildren(filaMensaje(
                'No se pudo iniciar la vista de inventario. Recargue la página; si continúa, revise su conexión a internet.', 7));
        }
        return;
    }

    const instanciaEdicion = bootstrap.Modal.getOrCreateInstance(el.modalEdicion);
    const instanciaDetalles = bootstrap.Modal.getOrCreateInstance(el.modalDetalles);
    const instanciaEliminar = bootstrap.Modal.getOrCreateInstance(el.modalEliminar);
    const instanciaProductos = bootstrap.Modal.getOrCreateInstance(el.modalProductos);

    // Los mapas conservan los datos obtenidos del controlador para mostrar el nombre
    // del ambiente y para cargar rápidamente el inventario seleccionado para edición.
    const ambientesPorId = new Map();      // Classroom_ID -> "Ambiente 101"
    const ambientesPorNumero = new Map();  // "101" -> Classroom_ID (para la consulta por número)
    const inventariosPorId = new Map();
    const productosPorId = new Map();
    let inventarioPorEliminar = null;

    // Se guarda el último resultado para aplicar el filtro por tipo sin volver a consultar,
    // y la última URL para recargar la misma consulta después de editar.
    let ultimosInventarios = [];
    let ultimaConsulta = '/inventario/api/consultar';

    // Permite descartar una respuesta antigua si el usuario inicia otra consulta antes
    // de que termine la anterior.
    let versionConsulta = 0;

    // ===================================================================
    // 3. Mensajes
    // ===================================================================

    // Muestra una alerta de Bootstrap como en el módulo de Ambientes.
    // tipo: 'success' | 'danger' | 'info'. Las de éxito se ocultan solas a los 5 segundos.
    const temporizadoresAlerta = new Map();
    function mostrarAlerta(elemento, texto, tipo = 'success') {
        clearTimeout(temporizadoresAlerta.get(elemento));

        if (!texto) {
            elemento.className = 'alert d-none';
            elemento.textContent = '';
            return;
        }

        elemento.className = `alert alert-${tipo} alert-dismissible`;
        elemento.setAttribute('role', tipo === 'danger' ? 'alert' : 'status');
        elemento.textContent = texto;

        const cerrar = document.createElement('button');
        cerrar.type = 'button';
        cerrar.className = 'btn-close';
        cerrar.setAttribute('aria-label', 'Cerrar');
        cerrar.addEventListener('click', () => mostrarAlerta(elemento, ''));
        elemento.append(cerrar);

        if (tipo === 'success') {
            temporizadoresAlerta.set(elemento, setTimeout(() => mostrarAlerta(elemento, ''), 5000));
        }
    }

    // Traduce errores técnicos del servidor a mensajes comprensibles para el usuario.
    // El servidor no envía el detalle SQL: lo guarda en /logerrores y devuelve errorId,
    // que se muestra para que el usuario pueda reportarlo.
    function mensajeErrorUsuario(error, operacion) {
        if (error.status === 401) {
            return 'Su sesión expiró. Inicie sesión nuevamente.';
        }
        if (error.status === 403) {
            return 'No tiene permiso para gestionar el inventario.';
        }
        if (error.status === 404 || error.status === 422) {
            return error.message;
        }
        const codigo = error.errorId ? ` Código de error: ${error.errorId}` : '';
        return `No fue posible ${operacion}. Inténtelo nuevamente más tarde.${codigo}`;
    }

    // ===================================================================
    // 4. Tabla de inventario
    // ===================================================================

    // Crea celdas usando textContent para mostrar los datos como texto y no como HTML.
    function crearCelda(fila, valor, etiqueta = 'td') {
        const celda = document.createElement(etiqueta);
        celda.textContent = valor ?? '';
        fila.append(celda);
        return celda;
    }

    // Botones de acción de la tabla: blancos con borde (gris para detalles, verde del proyecto
    // para editar); eliminar se mantiene rojo igual que en Usuarios y Ambientes.
    const clasesAccion = {
        detalles: 'btn btn-outline-secondary btn-sm',
        editar: 'btn btn-outline-success btn-sm',
        eliminar: 'btn btn-danger btn-sm',
    };
    const iconosAccion = {
        detalles: 'bi-eye',
        editar: 'bi-pencil-square',
        eliminar: 'bi-trash',
    };

    function agregarAccion(celda, texto, accion, inventoryId) {
        const boton = document.createElement('button');
        boton.type = 'button';
        boton.className = clasesAccion[accion];
        boton.dataset.action = accion;
        boton.dataset.inventoryId = inventoryId;

        const icono = document.createElement('i');
        icono.className = `bi ${iconosAccion[accion]} me-1`;
        icono.setAttribute('aria-hidden', 'true');
        boton.append(icono, texto);

        celda.append(boton);
    }

    // Dibuja en la tabla los datos recibidos de cualquiera de los endpoints de consulta.
    // El Classroom_ID de la base solo se usa para buscar el nombre "Ambiente #"; no se muestra.
    // No existe un procedimiento por tipo, así que ese filtro se aplica sobre el último resultado.
    function mostrarInventarios(inventarios) {
        ultimosInventarios = inventarios;
        inventariosPorId.clear();

        const tipo = el.filtroTipo.value;
        const visibles = tipo
            ? inventarios.filter((inventario) => inventario.productType === tipo)
            : inventarios;

        if (!visibles.length) {
            el.resultados.replaceChildren(filaMensaje('No se encontraron registros.', 7));
            return;
        }

        el.resultados.replaceChildren();
        visibles.forEach((inventario) => {
            const fila = document.createElement('tr');
            const inventoryId = String(inventario.inventoryId);
            inventariosPorId.set(inventoryId, inventario);

            crearCelda(fila, inventario.inventoryId);
            crearCelda(fila, inventario.productName);
            crearCelda(fila, inventario.productType);
            crearCelda(fila, nombreAmbiente(inventario.ambienteId));
            crearCelda(fila, inventario.quantity);
            crearCelda(fila, inventario.productState);
            const acciones = crearCelda(fila, '');
            acciones.className = 'd-flex flex-wrap gap-1';

            agregarAccion(acciones, 'Ver detalles', 'detalles', inventoryId);
            agregarAccion(acciones, 'Editar', 'editar', inventoryId);
            agregarAccion(acciones, 'Eliminar', 'eliminar', inventoryId);
            el.resultados.append(fila);
        });
    }

    // La tabla y el modal de edición muestran el mismo texto para el ambiente.
    function nombreAmbiente(ambienteId) {
        return ambientesPorId.get(String(ambienteId)) || `Ambiente ${ambienteId}`;
    }

    // ===================================================================
    // 5. Carga de datos
    // ===================================================================

    // Solicita los ambientes y llena la lista de sugerencias del campo "N° de ambiente".
    // El usuario escribe el número; ambientesPorNumero lo traduce al Classroom_ID que espera el API.
    async function cargarAmbientes() {
        try {
            const respuesta = await consultar('/inventario/api/ambientes');
            ambientesPorId.clear();
            ambientesPorNumero.clear();
            el.ambientesLista.replaceChildren();

            respuesta.ambientes.forEach((ambiente) => {
                const id = String(ambiente.ambienteId);
                const numero = String(ambiente.numeroAmbiente);
                ambientesPorId.set(id, `Ambiente ${numero}`);
                ambientesPorNumero.set(numero, id);
                el.ambientesLista.append(new Option(`Ambiente ${numero}`, numero));
            });

            // La tabla pudo dibujarse antes de recibir los ambientes; se redibuja con sus nombres.
            if (ultimosInventarios.length) {
                mostrarInventarios(ultimosInventarios);
            }

            mostrarAlerta(el.mensajeAmbientes, respuesta.ambientes.length
                ? '' : 'No hay ambientes registrados.', 'info');
        } catch (error) {
            console.error('Error al cargar ambientes:', error);
            mostrarAlerta(el.mensajeAmbientes, mensajeErrorUsuario(error, 'cargar los ambientes'), 'danger');
        }
    }

    // Crea las dos filas de encabezado de un grupo del catálogo:
    // el nombre del tipo y, debajo, las columnas Nombre | Descripción | Acciones.
    function encabezadoTipo(tipo) {
        const filaTipo = document.createElement('tr');
        filaTipo.className = 'catalogo-tipo';
        const celdaTipo = crearCelda(filaTipo, tipo, 'th');
        celdaTipo.colSpan = 3;
        celdaTipo.scope = 'colgroup';

        const filaColumnas = document.createElement('tr');
        filaColumnas.className = 'catalogo-columnas';
        ['Nombre', 'Descripción', 'Acciones'].forEach((titulo) => {
            crearCelda(filaColumnas, titulo, 'th').scope = 'col';
        });

        return [filaTipo, filaColumnas];
    }

    // Solicita el catálogo y llena con él el filtro por producto (agrupado por tipo),
    // el filtro por tipo, el select de tipos del formulario y la tabla del modal.
    // PRODUCTS_CONSULTAR ya devuelve los productos ordenados por tipo y nombre,
    // por eso Mobiliario aparece antes que Tecnología.
    async function cargarProductos() {
        try {
            const respuesta = await consultar('/inventario/api/productos');
            const productoSeleccionado = el.productoConsulta.value;
            const tipoSeleccionado = el.filtroTipo.value;
            const tipoFormulario = el.tipoProducto.value;
            const grupos = new Map();

            productosPorId.clear();
            respuesta.productos.forEach((producto) => {
                productosPorId.set(String(producto.productId), producto);
                if (!grupos.has(producto.productType)) {
                    grupos.set(producto.productType, []);
                }
                grupos.get(producto.productType).push(producto);
            });

            el.productoConsulta.replaceChildren(new Option(
                grupos.size ? 'Elige un producto' : 'No hay productos registrados', ''));
            el.filtroTipo.replaceChildren(new Option('Todos los tipos', ''));
            el.resultadosProductos.replaceChildren();

            // Tipos permitidos por la lógica de negocio (los define el controlador).
            el.tipoProducto.replaceChildren(new Option('Elige un tipo', ''));
            (respuesta.tipos || []).forEach((tipo) => el.tipoProducto.add(new Option(tipo, tipo)));

            grupos.forEach((productos, tipo) => {
                const grupo = document.createElement('optgroup');
                grupo.label = tipo;
                productos.forEach((producto) => {
                    grupo.append(new Option(producto.productName, String(producto.productId)));
                });
                el.productoConsulta.append(grupo);
                el.filtroTipo.add(new Option(tipo, tipo));

                el.resultadosProductos.append(...encabezadoTipo(tipo));
                productos.forEach((producto) => {
                    const fila = document.createElement('tr');
                    crearCelda(fila, producto.productName);
                    crearCelda(fila, producto.productDescription || 'Sin descripción');
                    const celdaAcciones = crearCelda(fila, '');
                    const boton = document.createElement('button');
                    boton.type = 'button';
                    boton.className = 'btn btn-outline-success btn-sm';
                    boton.dataset.productId = producto.productId;
                    const icono = document.createElement('i');
                    icono.className = 'bi bi-pencil-square me-1';
                    icono.setAttribute('aria-hidden', 'true');
                    boton.append(icono, 'Editar');
                    celdaAcciones.append(boton);
                    el.resultadosProductos.append(fila);
                });
            });

            if (!grupos.size) {
                el.resultadosProductos.append(filaMensaje('No hay productos registrados.', 3));
            }

            // Conserva la selección del usuario si la opción sigue existiendo tras recargar.
            restaurarValor(el.productoConsulta, productoSeleccionado);
            restaurarValor(el.filtroTipo, tipoSeleccionado);
            restaurarValor(el.tipoProducto, tipoFormulario);
        } catch (error) {
            el.productoConsulta.replaceChildren(new Option('No se pudieron cargar los productos', ''));
            el.resultadosProductos.replaceChildren();
            console.error('Error al cargar productos:', error);
            mostrarAlerta(el.mensajeProductos, mensajeErrorUsuario(error, 'cargar los productos'), 'danger');
        }
    }

    // Consulta todos los inventarios, uno específico, los de un ambiente o los de un producto,
    // según la URL recibida. Cambia la tabla durante la espera y evita que respuestas
    // fuera de orden reemplacen los resultados de la consulta más reciente.
    // mensajeExito solo se envía tras registrar, editar o eliminar, para mostrar la alerta verde.
    async function cargarInventarios(url, mensajeExito = null) {
        const version = ++versionConsulta;
        ultimaConsulta = url;
        el.resultados.replaceChildren(filaMensaje('Buscando registros...', 7));

        try {
            const respuesta = await consultar(url);
            if (version !== versionConsulta) {
                return;
            }

            mostrarInventarios(respuesta.inventarios);
            if (mensajeExito) {
                mostrarAlerta(el.mensaje, mensajeExito, 'success');
            }
        } catch (error) {
            if (version !== versionConsulta) {
                return;
            }
            mostrarInventarios([]);
            console.error('Error al consultar inventarios:', error);
            mostrarAlerta(el.mensaje, mensajeErrorUsuario(error, 'buscar los registros'), 'danger');
        }
    }

    // ===================================================================
    // 6. Modales
    // ===================================================================

    // Copia el registro seleccionado al formulario del modal de edición.
    // Ambiente y producto se escriben como texto de solo lectura; no se envían al guardar.
    function editarInventario(inventario) {
        const campos = el.formularioEdicion.elements;
        campos.inventoryId.value = inventario.inventoryId;
        el.ambienteEdicion.value = nombreAmbiente(inventario.ambienteId);
        el.productoEdicion.value = `${inventario.productName} (${inventario.productType})`;
        campos.quantity.value = inventario.quantity;
        campos.productDescription.value = inventario.productDescription ?? '';
        campos.productState.value = inventario.productState;
        instanciaEdicion.show();
    }

    // Muestra los nombres de creador y editor sin exponer sus IDs, junto con las fechas.
    function mostrarDetalles(inventario) {
        const textos = {
            'detalle-inventoryId': inventario.inventoryId,
            'detalle-productName': inventario.productName,
            'detalle-productDescription': inventario.productDescription || 'Sin descripción',
            'detalle-creador': inventario.createdByUserName || 'Usuario no disponible',
            'detalle-createdAt': inventario.createdAt || 'Fecha no disponible',
            'detalle-editor': inventario.updatedByUserId == null
                ? 'Sin modificaciones'
                : inventario.updatedByUserName || 'Usuario no disponible',
            'detalle-updatedAt': inventario.updatedAt || 'Fecha no disponible',
        };
        Object.entries(textos).forEach(([id, texto]) => {
            document.getElementById(id).textContent = texto;
        });
        instanciaDetalles.show();
    }

    // Deja el formulario de productos listo para agregar uno nuevo.
    function limpiarFormularioProducto() {
        el.formularioProducto.reset();
        el.formularioProducto.elements.productId.value = '';
        el.formularioProducto.action = '/inventario/api/productos/registrar';
        el.botonGuardarProducto.textContent = 'Agregar producto';
        el.botonCancelarProducto.hidden = true;
    }

    // ===================================================================
    // 7. Eventos
    // ===================================================================

    // Consulta general: GET /inventario/api/consultar.
    // Es una consulta nueva, así que limpia el ID, el N° de ambiente, el producto y el tipo.
    el.botonConsultaGeneral.addEventListener('click', () => {
        el.formularioConsulta.reset();
        el.formularioConsultaAmbiente.reset();
        el.formularioConsultaProducto.reset();
        el.filtroTipo.value = '';
        mostrarAlerta(el.mensaje, '');
        cargarInventarios('/inventario/api/consultar');
    });


    // Consulta por ID y por producto: los campos ya tienen el name que espera el API
    // (inventoryId, productId), así que se envía el formulario como parámetros de URL.
    [el.formularioConsulta, el.formularioConsultaProducto].forEach((formulario) => {
        formulario.addEventListener('submit', async (evento) => {
            evento.preventDefault();
            if (!formulario.reportValidity()) {
                return;
            }
            const parametros = new URLSearchParams(new FormData(formulario));
            await cargarInventarios(`${formulario.getAttribute('action')}?${parametros}`);
        });
    });

    // Consulta por ambiente: el usuario escribe el número (p. ej. 101) y se traduce
    // al Classroom_ID antes de llamar a GET /inventario/api/consultar-ambiente.
    el.formularioConsultaAmbiente.addEventListener('submit', async (evento) => {
        evento.preventDefault();
        if (!el.formularioConsultaAmbiente.reportValidity()) {
            return;
        }

        const numero = String(Number(el.ambienteConsulta.value));
        const ambienteId = ambientesPorNumero.get(numero);
        if (!ambienteId) {
            mostrarAlerta(el.mensaje, `No existe el ambiente ${numero}.`, 'danger');
            el.ambienteConsulta.focus();
            return;
        }

        mostrarAlerta(el.mensaje, '');
        const parametros = new URLSearchParams({ ambienteId });
        await cargarInventarios(`/inventario/api/consultar-ambiente?${parametros}`);
    });

    // El filtro por tipo solo redibuja el último resultado; no consulta de nuevo al servidor.
    el.filtroTipo.addEventListener('change', () => {
        mostrarInventarios(ultimosInventarios);
    });

    // Actualización: envía el ID y los nuevos valores al controlador y refresca la tabla.
    // Se repite la última consulta porque el procedimiento pudo cambiar también la cantidad
    // de la pareja del producto (Portátil/Cargador) en el mismo ambiente.
    el.formularioEdicion.addEventListener('submit', async (evento) => {
        evento.preventDefault();
        if (!el.formularioEdicion.reportValidity()) {
            return;
        }

        el.botonGuardar.disabled = true;
        try {
            const respuesta = await consultar(el.formularioEdicion.action, {
                method: 'POST',
                body: new FormData(el.formularioEdicion),
            });
            instanciaEdicion.hide();
            await cargarInventarios(ultimaConsulta, respuesta.message);
        } catch (error) {
            console.error('Error al modificar el inventario:', error);
            mostrarAlerta(el.mensaje, mensajeErrorUsuario(error, 'modificar el registro'), 'danger');
            instanciaEdicion.hide();
        } finally {
            el.botonGuardar.disabled = false;
        }
    });

    // Abre el catálogo y lo vuelve a consultar para mostrar cambios hechos desde Laravel.
    el.botonProductos.addEventListener('click', () => {
        limpiarFormularioProducto();
        mostrarAlerta(el.mensajeProductos, '');
        instanciaProductos.show();
        cargarProductos();
    });

    // Copia el producto elegido al formulario y cambia la acción a la de actualizar.
    el.resultadosProductos.addEventListener('click', (evento) => {
        if (!(evento.target instanceof Element)) {
            return;
        }

        const boton = evento.target.closest('button[data-product-id]');
        const producto = boton && productosPorId.get(boton.dataset.productId);
        if (!producto) {
            return;
        }

        const campos = el.formularioProducto.elements;
        campos.productId.value = producto.productId;
        campos.productName.value = producto.productName;
        restaurarValor(el.tipoProducto, producto.productType);
        campos.productDescription.value = producto.productDescription ?? '';
        el.formularioProducto.action = '/inventario/api/productos/actualizar';
        el.botonGuardarProducto.textContent = 'Guardar cambios';
        el.botonCancelarProducto.hidden = false;
        campos.productName.focus();
    });

    el.botonCancelarProducto.addEventListener('click', limpiarFormularioProducto);

    // Agrega o actualiza el producto. El mensaje del procedimiento (nombre repetido) llega
    // con estado 422 y mensajeErrorUsuario lo muestra tal cual. Al guardar se recargan el
    // catálogo y la tabla porque el nombre o el tipo del producto pudieron cambiar.
    el.formularioProducto.addEventListener('submit', async (evento) => {
        evento.preventDefault();
        if (!el.formularioProducto.reportValidity()) {
            return;
        }

        el.botonGuardarProducto.disabled = true;
        try {
            const respuesta = await consultar(el.formularioProducto.action, {
                method: 'POST',
                body: new FormData(el.formularioProducto),
            });
            limpiarFormularioProducto();
            await cargarProductos();
            mostrarAlerta(el.mensajeProductos, respuesta.message, 'success');
            await cargarInventarios(ultimaConsulta);
        } catch (error) {
            console.error('Error al guardar el producto:', error);
            mostrarAlerta(el.mensajeProductos, mensajeErrorUsuario(error, 'guardar el producto'), 'danger');
        } finally {
            el.botonGuardarProducto.disabled = false;
        }
    });

    // Un único listener en el cuerpo de la tabla atiende los botones que se crean
    // dinámicamente para cada fila (delegación de eventos).
    el.resultados.addEventListener('click', (evento) => {
        if (!(evento.target instanceof Element)) {
            return;
        }

        const boton = evento.target.closest('button[data-action]');
        const inventario = boton && inventariosPorId.get(boton.dataset.inventoryId);
        if (!inventario) {
            return;
        }

        if (boton.dataset.action === 'detalles') {
            mostrarDetalles(inventario);
        } else if (boton.dataset.action === 'editar') {
            editarInventario(inventario);
        } else if (boton.dataset.action === 'eliminar') {
            inventarioPorEliminar = inventario;
            document.getElementById('confirmar-eliminar-mensaje').textContent =
                `¿Seguro que quieres eliminar el registro N° ${inventario.inventoryId} de "${inventario.productName}"?`;
            instanciaEliminar.show();
        }
    });

    // Elimina el inventario después de confirmar la acción en el modal.
    el.botonEliminar.addEventListener('click', async () => {
        if (!inventarioPorEliminar) {
            return;
        }

        el.botonEliminar.disabled = true;
        const datos = new FormData();
        datos.set('inventoryId', inventarioPorEliminar.inventoryId);

        try {
            const respuesta = await consultar('/inventario/api/eliminar', {
                method: 'POST',
                body: datos,
            });
            instanciaEliminar.hide();
            await cargarInventarios(ultimaConsulta, respuesta.message);
        } catch (error) {
            console.error('Error al eliminar inventario:', error);
            instanciaEliminar.hide();
            mostrarAlerta(el.mensaje, mensajeErrorUsuario(error, 'eliminar el registro'), 'danger');
        } finally {
            el.botonEliminar.disabled = false;
        }
    });

    // Limpia el formulario al cerrar el modal de edición, incluso si se cancela.
    el.modalEdicion.addEventListener('hidden.bs.modal', () => {
        el.formularioEdicion.reset();
    });

    el.modalEliminar.addEventListener('hidden.bs.modal', () => {
        inventarioPorEliminar = null;
    });

    // ===================================================================
    // 8. Inicio
    // ===================================================================

    // Al abrir la página, carga ambientes, productos e inventarios al mismo tiempo.
    Promise.all([
        cargarAmbientes(),
        cargarProductos(),
        cargarInventarios('/inventario/api/consultar'),
    ]);
});

// ===================================================================
// Funciones de apoyo (no dependen de la vista)
// ===================================================================

// Fila de una sola celda para mensajes dentro de una tabla (cargando, vacío, error).
function filaMensaje(texto, columnas) {
    const fila = document.createElement('tr');
    const celda = document.createElement('td');
    celda.colSpan = columnas;
    celda.className = 'text-center py-4 text-muted';
    celda.textContent = texto;
    fila.append(celda);
    return fila;
}

// Asigna el valor a un select solo si la opción existe; si no, lo deja vacío.
function restaurarValor(select, valor) {
    select.value = valor ?? '';
    if (select.value !== (valor ?? '')) {
        select.value = '';
    }
}
