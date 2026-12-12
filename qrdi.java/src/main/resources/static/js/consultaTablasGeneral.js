// Catálogo de la interfaz.
// El servidor devuelve las tablas y columnas con sus nombres de la base de datos;
// aquí se traducen al español. Solo se muestran las columnas listadas en el catálogo:
// las demás (IDs, contraseñas, datos internos) quedan ocultas para el usuario final.
//
//   nombre      -> nombre de la tabla en español
//   columnas    -> columna de la base de datos : nombre en español (en el orden en que se muestran)
//   estados     -> columnas guardadas como 1 / 0 : [texto si es 1, texto si es 0]
//   referencias -> columnas que guardan un ID : tabla y columna de donde se toma el texto a mostrar

const ESTADO_USUARIO = ['Activo', 'Inactivo'];
const ESTADO_REGISTRO = ['Activo', 'Eliminado'];

const REFERENCIA_AMBIENTE = { tabla: 'CLASSROOMS', id: 'Classroom_ID', texto: 'Classroom_Number' };
const REFERENCIA_PRODUCTO = { tabla: 'PRODUCTS', id: 'Product_ID', texto: 'Product_Name' };
const REFERENCIA_USUARIO = { tabla: 'USERS', id: 'User_ID', texto: 'User_Name' };

const CATALOGO_TABLAS = {
    USERS: {
        nombre: 'Usuarios',
        columnas: {
            User_Name: 'Nombre',
            ID_Number: 'Documento',
            Phone_Number: 'Teléfono',
            Email_Address: 'Correo',
            User_Address: 'Dirección',
            Profession: 'Profesión',
            User_Estate: 'Estado',
            Created_At: 'Fecha de registro',
        },
        estados: { User_Estate: ESTADO_USUARIO },
    },
    ROLES: {
        nombre: 'Roles',
        columnas: {
            Rol_name: 'Rol',
        },
    },
    CLASSROOMS: {
        nombre: 'Ambientes',
        columnas: {
            Classroom_Number: 'Número de ambiente',
            Capacity_Number: 'Capacidad',
            Classroom_Obs: 'Observaciones',
            STATE: 'Estado',
            Created_At: 'Fecha de registro',
        },
        estados: { STATE: ESTADO_REGISTRO },
    },
    PRODUCTS: {
        nombre: 'Productos',
        columnas: {
            Product_Name: 'Producto',
            Product_Type: 'Tipo',
            Product_Description: 'Descripción',
        },
    },
    INVENTORIES: {
        nombre: 'Inventario',
        columnas: {
            Classroom_ID: 'Ambiente',
            Product_ID: 'Producto',
            Quantity: 'Cantidad',
            Product_Description: 'Descripción',
            Product_State: 'Estado del producto',
            User_ID: 'Registrado por',
            Updated_By_User_ID: 'Actualizado por',
            Is_Active: 'Estado',
            Created_At: 'Fecha de registro',
            Updated_At: 'Última actualización',
        },
        estados: { Is_Active: ESTADO_REGISTRO },
        referencias: {
            Classroom_ID: REFERENCIA_AMBIENTE,
            Product_ID: REFERENCIA_PRODUCTO,
            User_ID: REFERENCIA_USUARIO,
            Updated_By_User_ID: REFERENCIA_USUARIO,
        },
    },
    // ESTATE no se muestra: Support_Status ya indica si está Pendiente, Resuelto o Eliminado.
    SUPPORT: {
        nombre: 'Soportes',
        columnas: {
            User_Name: 'Solicitante',
            User_Phone: 'Teléfono',
            User_Email: 'Correo',
            User_Report: 'Reporte',
            solution: 'Solución',
            Support_Status: 'Estado',
            Resolved_By: 'Resuelto por',
            Created_At: 'Fecha de solicitud',
            Resolved_At: 'Fecha de solución',
        },
    },
};

// Traducciones con el catálogo
function nombreTabla(tabla) {
    return CATALOGO_TABLAS[tabla]?.nombre ?? tabla;
}

function nombreColumna(tabla, columna) {
    return CATALOGO_TABLAS[tabla]?.columnas[columna] ?? columna;
}

// Deja solo las columnas del catálogo, en el orden del catálogo.
// Ej.: ['User_ID', 'User_Name', 'Email_Address'] -> ['User_Name', 'Email_Address']
function columnasVisibles(tabla, columnasBd) {
    const columnasCatalogo = Object.keys(CATALOGO_TABLAS[tabla]?.columnas ?? {});
    return columnasCatalogo.filter((columna) => columnasBd.includes(columna));
}

// Ej.: estado '1' en User_Estate -> 'Activo'
function traducirEstado(valor, estado) {
    if (valor === null || valor === undefined || valor === '') {
        return '';
    }
    const esVerdadero = valor === '1' || valor === 'true';
    return esVerdadero ? estado[0] : estado[1];
}

// Si la columna elegida es un estado y el usuario escribe su texto ("Activo"),
// se envía el valor guardado en la base de datos ("1").
function valorParaBuscar(tabla, columna, valor) {
    const estado = CATALOGO_TABLAS[tabla]?.estados?.[columna];
    if (!estado || !valor) {
        return valor;
    }
    const texto = valor.toLowerCase();
    if (estado[0].toLowerCase() === texto) {
        return '1';
    }
    if (estado[1].toLowerCase() === texto) {
        return '0';
    }
    return valor;
}

// Peticiones al servidor
function pedirTablas() {
    return consultar('/consultaTablas/api/tablas');
}

function pedirColumnas(tabla) {
    const parametros = new URLSearchParams({ tabla });
    return consultar(`/consultaTablas/api/columnas?${parametros}`);
}

function pedirResultados(tabla, columna, valor) {
    const parametros = new URLSearchParams({ tabla, columna, valor });
    return consultar(`/consultaTablas/api/consultar?${parametros}`);
}

async function consultar(url) {
    const respuesta = await fetch(url, {
        headers: { Accept: 'application/json' },
    });
    const resultado = await respuesta.json();

    if (!respuesta.ok || !resultado.success) {
        throw new Error(resultado.message || 'No fue posible realizar la búsqueda.');
    }

    return resultado;
}

// Textos de las referencias (Ej.: Product_ID 4 -> 'Mouse').
// Se consulta una sola vez cada tabla referenciada y se guarda en memoria.
const textosReferencias = {};

async function cargarReferencia({ tabla, id, texto }) {
    if (!textosReferencias[tabla]) {
        const resultado = await pedirResultados(tabla, '', '');
        textosReferencias[tabla] = new Map(
            resultado.resultados.map((fila) => [fila[id], fila[texto]])
        );
    }
    return textosReferencias[tabla];
}

// Devuelve { columna: Map(id -> texto) } con las referencias de la tabla consultada.
async function cargarReferencias(tabla) {
    const referencias = CATALOGO_TABLAS[tabla]?.referencias ?? {};
    const textos = {};

    for (const [columna, referencia] of Object.entries(referencias)) {
        textos[columna] = await cargarReferencia(referencia);
    }

    return textos;
}

// Valor que ve el usuario en una celda: estado traducido, texto de la referencia o el valor tal cual.
function valorVisible(tabla, columna, valor, textos) {
    const estado = CATALOGO_TABLAS[tabla]?.estados?.[columna];
    if (estado) {
        return traducirEstado(valor, estado);
    }
    if (textos[columna] && valor !== null) {
        return textos[columna].get(valor) ?? valor;
    }
    return valor ?? '';
}

document.addEventListener('DOMContentLoaded', () => {
    const formulario = document.getElementById('consulta-form');
    const tabla = document.getElementById('tabla');
    const columna = document.getElementById('columna');
    const boton = document.getElementById('consultar-boton');
    const mensaje = document.getElementById('consulta-mensaje');
    const encabezados = document.getElementById('consulta-encabezados');
    const resultados = document.getElementById('consulta-resultados');
    let versionTabla = 0;

    if (!formulario || !tabla || !columna || !boton || !mensaje || !encabezados || !resultados) {
        return;
    }

    // Mensajes y resultados en pantalla con Bootstrap alerts
    function mostrarMensaje(texto, error = false) {
        mensaje.replaceChildren();

        if (!texto) {
            return;
        }

        const alert = document.createElement('div');
        alert.className = `alert alert-${error ? 'danger' : 'success'} alert-dismissible fade show`;
        alert.setAttribute('role', 'alert');
        alert.innerHTML = `
            ${texto}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
        `;

        mensaje.append(alert);
    }

    function mostrarResultados(nombreTablaBd, filas, columnas, textos = {}) {
        encabezados.replaceChildren();
        resultados.replaceChildren();

        const filaEncabezados = document.createElement('tr');
        columnas.forEach((nombre) => {
            const encabezado = document.createElement('th');
            encabezado.textContent = nombreColumna(nombreTablaBd, nombre);
            filaEncabezados.append(encabezado);
        });
        encabezados.append(filaEncabezados);

        if (!filas.length) {
            const filaVacia = document.createElement('tr');
            const celdaVacia = document.createElement('td');
            celdaVacia.colSpan = columnas.length || 1;
            celdaVacia.textContent = 'No se encontraron resultados.';
            filaVacia.append(celdaVacia);
            resultados.append(filaVacia);
            return;
        }

        filas.forEach((fila) => {
            const filaResultado = document.createElement('tr');
            columnas.forEach((nombre) => {
                const celda = document.createElement('td');
                celda.textContent = valorVisible(nombreTablaBd, nombre, fila[nombre], textos);
                filaResultado.append(celda);
            });
            resultados.append(filaResultado);
        });
    }

    // Carga de tablas y columnas
    async function cargarTablas() {
        try {
            const resultado = await pedirTablas();
            resultado.tablas.forEach((nombreTablaBd) => {
                tabla.add(new Option(nombreTabla(nombreTablaBd), nombreTablaBd));
            });
        } catch (error) {
            mostrarMensaje(error.message, true);
        }
    }

    async function cargarColumnas() {
        const version = ++versionTabla;
        encabezados.replaceChildren();
        resultados.replaceChildren();
        // Mensaje visible para el usuario mientras cargan los campos.
        columna.replaceChildren(new Option('Cargando campos...', ''));
        columna.disabled = true;
        boton.disabled = true;

        try {
            const resultado = await pedirColumnas(tabla.value);
            if (version !== versionTabla) {
                return;
            }
            // La opción vacía significa "sin columna": el valor se busca en todas las columnas.
            columna.replaceChildren(new Option('Todos los campos', '', true, true));

            // Texto en español, valor con el nombre de la base de datos.
            const columnas = columnasVisibles(tabla.value, resultado.columnas);
            columnas.forEach((nombreColumnaBd) => {
                columna.add(new Option(nombreColumna(tabla.value, nombreColumnaBd), nombreColumnaBd));
            });

            columna.disabled = columnas.length === 0;
            // Con solo elegir la tabla ya se puede consultar (toda la tabla si no hay valor).
            boton.disabled = columna.disabled;
            mostrarMensaje('');
        } catch (error) {
            if (version !== versionTabla) {
                return;
            }
            columna.replaceChildren(new Option('No se pudieron cargar los campos', ''));
            mostrarMensaje(error.message, true);
        }
    }

    // Consulta de la tabla seleccionada.
    // Solo la tabla es obligatoria: sin valor trae toda la tabla y sin columna
    // busca el valor en todas las columnas (ConsultaTablasModel.consultarValores).
    async function consultarFormulario(evento) {
        evento.preventDefault();

        if (!tabla.value) {
            mostrarMensaje('Elige qué información quieres ver.', true);
            return;
        }

        boton.disabled = true;
        mostrarMensaje('Buscando...');
        const tablaConsultada = tabla.value;
        const version = versionTabla;
        const columnas = Array.from(columna.options)
            .filter((opcion) => opcion.value)
            .map((opcion) => opcion.value);
        const valor = valorParaBuscar(
            tablaConsultada, columna.value, formulario.elements.valor.value.trim()
        );

        try {
            const resultado = await pedirResultados(tablaConsultada, columna.value, valor);
            const textos = await cargarReferencias(tablaConsultada);
            if (version !== versionTabla) {
                return;
            }
            mostrarResultados(tablaConsultada, resultado.resultados, columnas, textos);
            mostrarMensaje(resultado.message);
        } catch (error) {
            if (version !== versionTabla) {
                return;
            }
            mostrarResultados(tablaConsultada, [], columnas);
            mostrarMensaje(error.message, true);
        } finally {
            if (version === versionTabla) {
                boton.disabled = false;
            }
        }
    }

    // Inicio y eventos del formulario
    cargarTablas();
    tabla.addEventListener('change', cargarColumnas);
    formulario.addEventListener('submit', consultarFormulario);
});
