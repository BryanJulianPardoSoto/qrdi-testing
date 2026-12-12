// Vista /logerrores: consulta /logerrores/api y filtra, ordena y pagina en el navegador.
// Todo el texto de los errores se inserta con textContent: los mensajes vienen de
// excepciones y no deben interpretarse como HTML.

document.addEventListener('DOMContentLoaded', () => {
    const API = '/logerrores/api';
    const INTERVALO_MS = 15000;

    const el = (id) => document.getElementById(id);
    const cuerpo = el('errores-cuerpo');
    const buscar = el('buscar');
    const periodo = el('periodo');
    const tamano = el('tamano');
    const paginacion = el('paginacion');
    const infoPagina = el('info-pagina');
    const resumen = el('resumen-resultados');
    const botonActualizar = el('actualizar-boton');
    const autoActualizar = el('auto-actualizar');
    const ultimaActualizacion = el('ultima-actualizacion');
    const tarjetas = document.querySelectorAll('.log-stat[data-sistema]');
    const modal = bootstrap.Modal.getOrCreateInstance(el('detalle-modal'));
    const aviso = bootstrap.Toast.getOrCreateInstance(el('aviso'), { delay: 2500 });

    const estado = {
        errores: [],
        conocidos: null,     // claves ya vistas, para resaltar errores nuevos
        nuevos: new Set(),
        sistema: '',
        texto: '',
        horas: 0,
        pagina: 1,
        porPagina: 25,
        seleccionado: null,
        cargando: false,
        actualizadoEn: null,
    };

    // ---------- Preferencias (solo comodidad local) ----------

    const preferencia = (clave, valor) => {
        try {
            if (valor === undefined) return localStorage.getItem(`logerrores.${clave}`);
            localStorage.setItem(`logerrores.${clave}`, valor);
        } catch { /* almacenamiento no disponible */ }
        return null;
    };

    const parametros = new URLSearchParams(location.search);
    estado.texto = parametros.get('q') || '';
    estado.sistema = ['java', 'laravel'].includes(parametros.get('sistema')) ? parametros.get('sistema') : '';
    estado.porPagina = Number(preferencia('porPagina')) || 25;
    autoActualizar.checked = preferencia('enVivo') !== '0';
    buscar.value = estado.texto;
    tamano.value = String(estado.porPagina);

    // ---------- Utilidades ----------

    const claveDe = (e) => e.id || `${e.fecha}|${e.mensaje}`;
    const fechaDe = (e) => {
        const f = e.fecha ? new Date(e.fecha) : null;
        return f && !Number.isNaN(f.getTime()) ? f : null;
    };

    const formatoFecha = new Intl.DateTimeFormat('es-CO', { dateStyle: 'medium', timeStyle: 'medium' });
    const formatoRelativo = new Intl.RelativeTimeFormat('es', { numeric: 'auto' });

    function relativo(fecha) {
        if (!fecha) return 'Sin fecha';
        const segundos = Math.round((fecha.getTime() - Date.now()) / 1000);
        const unidades = [['year', 31536000], ['month', 2592000], ['day', 86400], ['hour', 3600], ['minute', 60]];
        for (const [unidad, valor] of unidades) {
            if (Math.abs(segundos) >= valor) return formatoRelativo.format(Math.round(segundos / valor), unidad);
        }
        return 'hace un momento';
    }

    // Escribe el texto en el nodo resaltando las coincidencias de la búsqueda con <mark>.
    function textoResaltado(nodo, texto) {
        const valor = texto == null ? '' : String(texto);
        nodo.replaceChildren();
        if (!estado.texto) {
            nodo.textContent = valor;
            return nodo;
        }
        const minus = valor.toLowerCase();
        const buscado = estado.texto.toLowerCase();
        let desde = 0;
        let pos = minus.indexOf(buscado);
        while (pos !== -1) {
            nodo.append(valor.slice(desde, pos));
            const mark = document.createElement('mark');
            mark.textContent = valor.slice(pos, pos + buscado.length);
            nodo.append(mark);
            desde = pos + buscado.length;
            pos = minus.indexOf(buscado, desde);
        }
        nodo.append(valor.slice(desde));
        return nodo;
    }

    function crear(etiqueta, clase, texto) {
        const nodo = document.createElement(etiqueta);
        if (clase) nodo.className = clase;
        if (texto !== undefined) nodo.textContent = texto;
        return nodo;
    }

    function badgeSistema(sistema) {
        const s = ['java', 'laravel'].includes(sistema) ? sistema : 'desconocido';
        const nombres = { java: 'Java', laravel: 'Laravel', desconocido: 'Otro' };
        return crear('span', `log-badge log-badge-${s}`, nombres[s]);
    }

    async function copiar(texto, mensaje) {
        try {
            await navigator.clipboard.writeText(texto);
            mostrarAviso(mensaje);
        } catch {
            mostrarAviso('No se pudo copiar al portapapeles.');
        }
    }

    function mostrarAviso(texto) {
        el('aviso-texto').textContent = texto;
        aviso.show();
    }

    // ---------- Filtros ----------

    function filtrar() {
        const limite = estado.horas ? Date.now() - estado.horas * 3600000 : 0;
        const texto = estado.texto.toLowerCase();
        return estado.errores.filter((e) => {
            if (estado.sistema && e.sistema !== estado.sistema) return false;
            if (limite) {
                const f = fechaDe(e);
                if (!f || f.getTime() < limite) return false;
            }
            if (texto) {
                return ['id', 'origen', 'ruta', 'tipo', 'codigo', 'mensaje', 'metodo']
                    .some((campo) => e[campo] != null && String(e[campo]).toLowerCase().includes(texto));
            }
            return true;
        });
    }

    function sincronizarUrl() {
        const p = new URLSearchParams();
        if (estado.texto) p.set('q', estado.texto);
        if (estado.sistema) p.set('sistema', estado.sistema);
        const consulta = p.toString();
        history.replaceState(null, '', consulta ? `?${consulta}` : location.pathname);
    }

    // ---------- Render ----------

    function renderEstadisticas() {
        const hace24 = Date.now() - 86400000;
        el('stat-total').textContent = estado.errores.length;
        el('stat-java').textContent = estado.errores.filter((e) => e.sistema === 'java').length;
        el('stat-laravel').textContent = estado.errores.filter((e) => e.sistema === 'laravel').length;
        el('stat-24h').textContent = estado.errores.filter((e) => {
            const f = fechaDe(e);
            return f && f.getTime() >= hace24;
        }).length;

        tarjetas.forEach((t) => {
            const activa = t.dataset.sistema === estado.sistema;
            t.classList.toggle('is-active', activa);
            t.setAttribute('aria-pressed', String(activa));
        });
    }

    function filaVacia(icono, titulo, detalle) {
        const fila = crear('tr', 'log-empty');
        const celda = crear('td');
        celda.colSpan = 7;
        const i = crear('i', `bi ${icono}`);
        i.setAttribute('aria-hidden', 'true');
        celda.append(i, crear('strong', 'd-block text-body mb-1', titulo), crear('span', 'small', detalle));
        fila.append(celda);
        return fila;
    }

    function crearFila(e) {
        const fila = crear('tr', 'log-fila');
        fila.tabIndex = 0;
        fila.dataset.clave = claveDe(e);
        if (estado.nuevos.has(claveDe(e))) fila.classList.add('is-new');

        // Código con botón de copiar
        const tdId = crear('td');
        const id = crear('span', 'log-id');
        textoResaltado(id.appendChild(crear('span')), e.id || '—');
        if (e.id) {
            const boton = crear('button', 'log-copy');
            boton.type = 'button';
            boton.title = 'Copiar código';
            boton.setAttribute('aria-label', `Copiar código ${e.id}`);
            boton.append(crear('i', 'bi bi-copy'));
            boton.addEventListener('click', (evento) => {
                evento.stopPropagation();
                copiar(e.id, `Código ${e.id} copiado`);
            });
            id.append(boton);
        }
        tdId.append(id);

        // Fecha relativa y absoluta
        const f = fechaDe(e);
        const tdFecha = crear('td', 'log-time');
        tdFecha.append(crear('span', '', relativo(f)), crear('small', '', f ? formatoFecha.format(f) : ''));
        if (f) tdFecha.title = f.toISOString();

        const tdSistema = crear('td');
        tdSistema.append(badgeSistema(e.sistema));

        const tdOrigen = crear('td', 'log-origen');
        textoResaltado(tdOrigen, e.origen || '—');

        const tdRuta = crear('td', 'log-ruta');
        if (e.metodo) textoResaltado(tdRuta.appendChild(crear('span', 'log-metodo')), e.metodo);
        textoResaltado(tdRuta.appendChild(crear('span')), e.ruta || (e.metodo ? '' : '—'));

        const tdCodigo = crear('td');
        textoResaltado(tdCodigo.appendChild(crear('span', 'log-sqlstate')), e.codigo || '—');

        const tdMensaje = crear('td', 'log-mensaje');
        if (e.tipo) textoResaltado(tdMensaje.appendChild(crear('span', 'log-mensaje-tipo')), e.tipo);
        textoResaltado(tdMensaje.appendChild(crear('span', 'log-mensaje-texto')), e.mensaje || 'Sin mensaje');

        fila.append(tdId, tdFecha, tdSistema, tdOrigen, tdRuta, tdCodigo, tdMensaje);
        fila.addEventListener('click', () => abrirDetalle(e));
        fila.addEventListener('keydown', (evento) => {
            if (evento.key === 'Enter' || evento.key === ' ') {
                evento.preventDefault();
                abrirDetalle(e);
            }
        });
        return fila;
    }

    function renderPaginacion(totalPaginas) {
        paginacion.replaceChildren();
        if (totalPaginas <= 1) return;

        const agregar = (texto, pagina, { activa = false, deshabilitada = false, etiqueta } = {}) => {
            const li = crear('li', `page-item${activa ? ' active' : ''}${deshabilitada ? ' disabled' : ''}`);
            const boton = crear('button', 'page-link', texto);
            boton.type = 'button';
            if (etiqueta) boton.setAttribute('aria-label', etiqueta);
            if (activa) boton.setAttribute('aria-current', 'page');
            boton.disabled = deshabilitada;
            boton.addEventListener('click', () => {
                estado.pagina = pagina;
                render();
                cuerpo.closest('.log-table-card').scrollIntoView({ behavior: 'smooth', block: 'start' });
            });
            li.append(boton);
            paginacion.append(li);
        };

        agregar('‹', estado.pagina - 1, { deshabilitada: estado.pagina === 1, etiqueta: 'Página anterior' });
        const desde = Math.max(1, Math.min(estado.pagina - 2, totalPaginas - 4));
        const hasta = Math.min(totalPaginas, desde + 4);
        for (let p = desde; p <= hasta; p += 1) {
            agregar(String(p), p, { activa: p === estado.pagina });
        }
        agregar('›', estado.pagina + 1, { deshabilitada: estado.pagina === totalPaginas, etiqueta: 'Página siguiente' });
    }

    function render() {
        renderEstadisticas();

        const filtrados = filtrar();
        const totalPaginas = Math.max(1, Math.ceil(filtrados.length / estado.porPagina));
        estado.pagina = Math.min(Math.max(1, estado.pagina), totalPaginas);
        const inicio = (estado.pagina - 1) * estado.porPagina;
        const pagina = filtrados.slice(inicio, inicio + estado.porPagina);

        cuerpo.replaceChildren();
        if (!estado.errores.length) {
            cuerpo.append(filaVacia('bi-shield-check', 'Sin errores registrados',
                'Cuando Java o Laravel registren un error aparecerá aquí.'));
        } else if (!filtrados.length) {
            cuerpo.append(filaVacia('bi-funnel', 'Ningún error coincide con los filtros',
                'Prueba con otro texto, sistema o periodo.'));
        } else {
            const fragmento = document.createDocumentFragment();
            pagina.forEach((e) => fragmento.append(crearFila(e)));
            cuerpo.append(fragmento);
        }

        resumen.textContent = filtrados.length === estado.errores.length
            ? `${filtrados.length} errores registrados`
            : `${filtrados.length} de ${estado.errores.length} errores`;
        infoPagina.textContent = filtrados.length
            ? `Mostrando ${inicio + 1}–${inicio + pagina.length} de ${filtrados.length}`
            : '';
        renderPaginacion(totalPaginas);
    }

    function renderActualizacion() {
        if (!estado.actualizadoEn) return;
        const hora = estado.actualizadoEn.toLocaleTimeString('es-CO');
        ultimaActualizacion.textContent = autoActualizar.checked
            ? `En vivo · ${hora}`
            : `Actualizado ${hora}`;
        ultimaActualizacion.classList.toggle('is-live', autoActualizar.checked);
    }

    // ---------- Detalle ----------

    function abrirDetalle(e) {
        estado.seleccionado = e;
        const f = fechaDe(e);
        el('detalle-id').textContent = e.id || 'Sin código';
        const badge = el('detalle-sistema');
        badge.className = `badge rounded-pill log-badge-${e.sistema === 'laravel' ? 'laravel' : 'java'}`;
        badge.textContent = e.sistema === 'laravel' ? 'Laravel' : e.sistema === 'java' ? 'Java' : 'Otro';
        el('detalle-fecha').textContent = f ? `${formatoFecha.format(f)} (${relativo(f)})` : 'Sin fecha';
        el('detalle-codigo').textContent = e.codigo || '—';
        el('detalle-origen').textContent = e.origen || '—';
        el('detalle-ruta').textContent = [e.metodo, e.ruta].filter(Boolean).join(' ') || '—';
        el('detalle-tipo').textContent = e.tipo || '—';
        el('detalle-mensaje').textContent = e.mensaje || 'Sin mensaje';
        el('detalle-traza').textContent = e.traza || 'Sin traza registrada.';
        el('copiar-traza').disabled = !e.traza;
        modal.show();
    }

    el('copiar-traza').addEventListener('click', () => {
        if (estado.seleccionado?.traza) copiar(estado.seleccionado.traza, 'Traza copiada');
    });
    el('copiar-json').addEventListener('click', () => {
        if (estado.seleccionado) copiar(JSON.stringify(estado.seleccionado, null, 2), 'JSON copiado');
    });

    // ---------- Datos ----------

    async function cargar({ silencioso = false } = {}) {
        if (estado.cargando) return;
        estado.cargando = true;
        botonActualizar.classList.add('is-loading');
        botonActualizar.disabled = true;

        try {
            const respuesta = await fetch(API, { headers: { Accept: 'application/json' }, cache: 'no-store' });
            const datos = await respuesta.json();
            if (!respuesta.ok || !datos.success) throw new Error('Respuesta no válida');

            const errores = Array.isArray(datos.errores) ? datos.errores : [];
            const claves = new Set(errores.map(claveDe));

            // Resalta los errores que no estaban en la consulta anterior.
            estado.nuevos = new Set();
            if (estado.conocidos) {
                claves.forEach((c) => { if (!estado.conocidos.has(c)) estado.nuevos.add(c); });
                if (estado.nuevos.size) {
                    mostrarAviso(estado.nuevos.size === 1 ? '1 error nuevo' : `${estado.nuevos.size} errores nuevos`);
                }
            }
            estado.conocidos = claves;
            estado.errores = errores;
            estado.actualizadoEn = new Date();

            el('archivos').textContent = Array.isArray(datos.archivos) && datos.archivos.length
                ? `Archivos leídos: ${datos.archivos.join(' · ')}`
                : '';

            render();
            renderActualizacion();
            // El resaltado es de una sola vez; los siguientes render no deben repetirlo.
            setTimeout(() => estado.nuevos.clear(), 3000);
        } catch (error) {
            console.error('No se pudo cargar el log de errores:', error);
            if (!silencioso || !estado.errores.length) {
                cuerpo.replaceChildren(filaVacia('bi-wifi-off', 'No se pudo cargar el log',
                    'Verifique que el servidor Java esté en ejecución e inténtelo de nuevo.'));
            }
            ultimaActualizacion.textContent = 'Sin conexión';
            ultimaActualizacion.classList.remove('is-live');
        } finally {
            estado.cargando = false;
            botonActualizar.classList.remove('is-loading');
            botonActualizar.disabled = false;
        }
    }

    let temporizador = null;
    function programar() {
        clearInterval(temporizador);
        temporizador = null;
        if (autoActualizar.checked) {
            temporizador = setInterval(() => {
                if (document.visibilityState === 'visible') cargar({ silencioso: true });
            }, INTERVALO_MS);
        }
        renderActualizacion();
    }

    // ---------- Eventos ----------

    let espera = null;
    buscar.addEventListener('input', () => {
        clearTimeout(espera);
        espera = setTimeout(() => {
            estado.texto = buscar.value.trim();
            estado.pagina = 1;
            sincronizarUrl();
            render();
        }, 150);
    });

    buscar.addEventListener('keydown', (evento) => {
        if (evento.key === 'Escape' && buscar.value) {
            buscar.value = '';
            buscar.dispatchEvent(new Event('input'));
        }
    });

    periodo.addEventListener('change', () => {
        estado.horas = Number(periodo.value);
        estado.pagina = 1;
        render();
    });

    tamano.addEventListener('change', () => {
        estado.porPagina = Number(tamano.value);
        estado.pagina = 1;
        preferencia('porPagina', String(estado.porPagina));
        render();
    });

    tarjetas.forEach((tarjeta) => {
        tarjeta.addEventListener('click', () => {
            estado.sistema = tarjeta.dataset.sistema;
            estado.pagina = 1;
            sincronizarUrl();
            render();
        });
    });

    botonActualizar.addEventListener('click', () => cargar());

    autoActualizar.addEventListener('change', () => {
        preferencia('enVivo', autoActualizar.checked ? '1' : '0');
        programar();
        if (autoActualizar.checked) cargar({ silencioso: true });
    });

    // "/" enfoca la búsqueda, como en la mayoría de consolas de desarrollo.
    document.addEventListener('keydown', (evento) => {
        const escribiendo = ['INPUT', 'SELECT', 'TEXTAREA'].includes(document.activeElement?.tagName);
        if (evento.key === '/' && !escribiendo && !document.querySelector('.modal.show')) {
            evento.preventDefault();
            buscar.focus();
        }
    });

    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'visible' && autoActualizar.checked) cargar({ silencioso: true });
    });

    // Refresca los textos relativos ("hace 2 minutos") sin volver a consultar.
    setInterval(() => { if (estado.errores.length) render(); }, 60000);

    cargar();
    programar();
});
