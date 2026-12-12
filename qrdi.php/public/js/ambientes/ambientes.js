function escaparHtml(valor) {

	return String(valor ?? '')
		.replaceAll('&', '&amp;')
		.replaceAll('<', '&lt;')
		.replaceAll('>', '&gt;')
		.replaceAll('"', '&quot;')
		.replaceAll("'", '&#039;');
}

function mostrarAlerta(contenedor, mensaje, tipo) {
	contenedor.className = `alert alert-${tipo}`;
	contenedor.textContent = mensaje;
}

function validarFormularioAmbiente(formulario) {
    
	const numeroAmbiente = formulario.elements.numero_ambiente.value;
	const capacidad = formulario.elements.capacidad.value;

	if (!/^\d+$/.test(numeroAmbiente) || Number(numeroAmbiente) < 1) {
		return 'El número de ambiente debe ser un entero mayor que 0.';
	}

	if (!/^\d+$/.test(capacidad) || Number(capacidad) < 1) {
		return 'La capacidad debe ser un número entero mayor que 0.';
	}

	return '';
}

function filaAmbiente(datos) {
    const esDisponible = Number(datos.estado_ambiente) === 1;
	const tablaAmb = document.getElementById('ambientes-tabla')?.closest('table');
	const puedeEditar = tablaAmb?.dataset.puedeEditar === '1';
	const puedeEliminar = tablaAmb?.dataset.puedeEliminar === '1';
	const puedeInventario = tablaAmb?.dataset.puedeInventario === '1';
    return `
        <tr data-ambiente-id="${escaparHtml(datos.id)}" data-estado="${datos.estado_ambiente}">
            <td>${escaparHtml(datos.numero_ambiente)}</td>
            <td>${escaparHtml(datos.capacidad)}</td>
            <td><span class="badge ${esDisponible ? 'bg-success' : 'bg-secondary'}">${esDisponible ? 'Disponible' : 'No Disponible'}</span></td>
            <td>${escaparHtml(datos.observaciones || 'Sin observaciones')}</td>
            <td class="text-end text-nowrap">
                <button type="button" class="btn btn-success btn-sm ver-qr-ambiente" data-qr-value="${escaparHtml(datos.qr.value)}" data-qr-name="${escaparHtml(datos.qr.name)}"><i class="bi bi-qr-code me-1"></i>Ver QR</button>
                ${puedeInventario ? '<button type="button" class="btn btn-success btn-sm registrar-inventario-ambiente" title="Registrar inventario del ambiente" aria-label="Registrar inventario del ambiente"><i class="bi bi-box-seam me-1"></i><span class="d-none d-sm-inline">Inventario</span></button>' : ''}
                ${puedeEditar ? '<button type="button" class="btn btn-warning btn-sm editar-ambiente"><i class="bi bi-pencil-square me-1"></i>Editar</button>' : ''}
                ${puedeEliminar ? '<button type="button" class="btn btn-danger btn-sm eliminar-ambiente"><i class="bi bi-trash me-1"></i>Eliminar</button>' : ''}
            </td>
        </tr>
    `;
}

function renderizarAmbientes(tabla, ambientes) {
	const filaVacia = document.getElementById('ambientes-vacio');

	if (!ambientes.length) {
		tabla.innerHTML = filaVacia?.outerHTML || '<tr id="ambientes-vacio"><td colspan="5" class="text-center py-4 text-muted">No hay ambientes registrados.</td></tr>';
		return;
	}

	filaVacia?.remove();
	tabla.innerHTML = ambientes.map(filaAmbiente).join('');
}

async function consultarAmbientes(tabla) {
	const respuesta = await fetch(tabla.closest('table').dataset.consultUrl, {
		headers: { Accept: 'application/json' },
	});
	const resultado = await respuesta.json();
	if (!respuesta.ok || !resultado.success) {
		throw new Error(resultado.message || 'No fue posible consultar los ambientes.');
	}
	renderizarAmbientes(tabla, resultado.ambientes || []);
}

document.addEventListener('DOMContentLoaded', () => {
	const formulario = document.getElementById('environment-form');
	const alerta = document.getElementById('environment-alert');
	const tabla = document.getElementById('ambientes-tabla');
	const qrModal = document.getElementById('qrViewModal');
	const qrCode = document.getElementById('qr-code');
	const qrName = document.getElementById('qr-name');
	const qrValue = document.getElementById('qr-value');
	const qrDescargar = document.getElementById('qr-descargar');
	// Canvas con margen que se muestra y se descarga (el que entrega QRCode.js no trae margen)
	let qrLienzo = null;
	const tablaAmbientes = tabla.closest('table');
	const tituloModal = document.getElementById('environmentModalLabel');
	const botonGuardar = formulario.querySelector('button[type="submit"]');
	const confirmacionModal = document.getElementById('confirmarEliminacionAmbienteModal');
	const confirmarEliminacion = document.getElementById('confirmarEliminacionAmbiente');
	let ambienteEditando = null;
	let eliminacionPendiente = null;

	if (!formulario || !alerta || !tabla) {
		return;
	}

	consultarAmbientes(tabla).catch((error) => {
		tabla.innerHTML = `<tr><td colspan="5" class="text-center text-danger py-4">${escaparHtml(error.message)}</td></tr>`;
	});

	formulario.addEventListener('submit', async (evento) => {
		evento.preventDefault();

		const mensajeError = validarFormularioAmbiente(formulario);
		if (mensajeError) {
			mostrarAlerta(alerta, mensajeError, 'danger');
			return;
		}

		const boton = formulario.querySelector('button[type="submit"]');
		boton.disabled = true;
		alerta.className = 'alert d-none';

		try {
			const datosFormulario = new FormData(formulario);
			const url = ambienteEditando ? tablaAmbientes.dataset.editUrl : formulario.action;
			if (ambienteEditando) {
				datosFormulario.append('id_ambiente', ambienteEditando.id);
			}

			const respuesta = await fetch(url, {
				method: 'POST',
				headers: {
					Accept: 'application/json',
				},
				body: datosFormulario,
			});

			const resultado = await respuesta.json();
			if (!respuesta.ok || !resultado.success) {

				// Validaciones (campos y número repetido) llegan en errors; errores de servidor llegan en message.
				const errores = resultado.errors ? Object.values(resultado.errors).flat().join(' ') : '';
				throw new Error(errores || resultado.message || 'No fue posible registrar el ambiente.');
			}

			ambienteEditando = null;
			await consultarAmbientes(tabla);
			formulario.reset();
			mostrarAlerta(alerta, resultado.message, 'success');

			setTimeout(() => {
				bootstrap.Modal.getInstance(document.getElementById('environmentModal'))?.hide();
				alerta.className = 'alert d-none';
			}, 800);
		} catch (error) {
			mostrarAlerta(alerta, error.message, 'danger');
		} finally {
			boton.disabled = false;
		}
	});

	// Descarga el QR con margen como PNG, p. ej. "qr-ambiente-101.png"
	qrDescargar?.addEventListener('click', () => {
		if (!qrLienzo) {
			return;
		}
		const nombre = (qrDescargar.dataset.nombre || 'ambiente')
			.toLowerCase()
			.normalize('NFD').replace(/[̀-ͯ]/g, '')
			.replace(/[^a-z0-9]+/g, '-')
			.replace(/^-+|-+$/g, '');
		const enlace = document.createElement('a');
		enlace.href = qrLienzo.toDataURL('image/png');
		enlace.download = `qr-${nombre || 'ambiente'}.png`;
		document.body.appendChild(enlace);
		enlace.click();
		enlace.remove();
	});

	tabla.addEventListener('click', (evento) => {
		const botonQr = evento.target.closest('.ver-qr-ambiente');
		if (botonQr && qrModal && qrCode && typeof QRCode !== 'undefined') {
			qrCode.replaceChildren();
			qrLienzo = null;

			// QRCode.js dibuja el código pegado al borde; se genera en un contenedor temporal
			// para luego copiarlo sobre un lienzo blanco con margen (quiet zone).
			const temporal = document.createElement('div');
			const generador = new QRCode(temporal, {
				text: botonQr.dataset.qrValue,
				width: 220,
				height: 220,
				colorDark: '#226318',
				colorLight: '#ffffff',
				correctLevel: QRCode.CorrectLevel.H,
			});
			const original = temporal.querySelector('canvas');

			if (original) {
				// El estándar QR pide un margen de 4 módulos; si no se conoce el número de módulos se usan 24 px
				const modulos = generador._oQRCode?.getModuleCount?.();
				const margen = modulos ? Math.ceil((original.width / modulos) * 4) : 24;

				qrLienzo = document.createElement('canvas');
				qrLienzo.width = original.width + margen * 2;
				qrLienzo.height = original.height + margen * 2;
				qrLienzo.setAttribute('role', 'img');
				qrLienzo.setAttribute('aria-label', 'Código QR');

				const contexto = qrLienzo.getContext('2d');
				contexto.fillStyle = '#ffffff';
				contexto.fillRect(0, 0, qrLienzo.width, qrLienzo.height);
				contexto.drawImage(original, margen, margen);

				qrCode.appendChild(qrLienzo);
			} else {
				// Navegador sin canvas: se muestra lo que generó QRCode.js tal cual
				qrCode.append(...temporal.childNodes);
			}

			if (qrDescargar) {
				qrDescargar.disabled = !qrLienzo;
				qrDescargar.dataset.nombre = botonQr.dataset.qrName || 'ambiente';
			}
			qrName.textContent = botonQr.dataset.qrName;
			qrValue.textContent = botonQr.dataset.qrValue;
			bootstrap.Modal.getOrCreateInstance(qrModal).show();
			return;
		}

		const botonEditar = evento.target.closest('.editar-ambiente');
		if (botonEditar) {
			const fila = botonEditar.closest('tr');
			ambienteEditando = {
				id: fila.dataset.ambienteId,
				numero_ambiente: fila.cells[0].textContent.trim(),
				capacidad: fila.cells[1].textContent.trim(),
				observaciones: fila.cells[3].textContent.trim() === 'Sin observaciones' ? '' : fila.cells[3].textContent.trim(),
			};
			formulario.elements.numero_ambiente.value = ambienteEditando.numero_ambiente;
			formulario.elements.capacidad.value = ambienteEditando.capacidad;
			formulario.elements.observaciones.value = ambienteEditando.observaciones;
			tituloModal.textContent = 'Editar Ambiente';
			botonGuardar.textContent = 'Guardar cambios';
			bootstrap.Modal.getOrCreateInstance(document.getElementById('environmentModal')).show();
			return;
		}

		const botonEliminar = evento.target.closest('.eliminar-ambiente');
		if (botonEliminar) {
			const fila = botonEliminar.closest('tr');
			const idAmbiente = fila.dataset.ambienteId;
			if (!confirmacionModal || !confirmarEliminacion) {
				return;
			}

			eliminacionPendiente = { id: idAmbiente };
			bootstrap.Modal.getOrCreateInstance(confirmacionModal).show();
		}
	});

	confirmarEliminacion?.addEventListener('click', async () => {
		if (!eliminacionPendiente) {
			return;
		}

		confirmarEliminacion.disabled = true;
		try {
			const respuesta = await fetch(tablaAmbientes.dataset.deleteUrl, {
				method: 'POST',
				headers: {
					Accept: 'application/json',
				},
				body: new URLSearchParams({
					_token: formulario.elements._token.value,
					id_ambiente: eliminacionPendiente.id,
				}),
			});
			const resultado = await respuesta.json();
			if (!respuesta.ok || !resultado.success) {
				throw new Error(resultado.message || 'No fue posible eliminar el ambiente.');
			}
			await consultarAmbientes(tabla);
			bootstrap.Modal.getInstance(confirmacionModal)?.hide();
		} catch (error) {
			mostrarAlerta(alerta, error.message, 'danger');
		} finally {
			eliminacionPendiente = null;
			confirmarEliminacion.disabled = false;
		}
	});

	document.getElementById('environmentModal')?.addEventListener('hidden.bs.modal', () => {
		ambienteEditando = null;
		formulario.reset();
		tituloModal.textContent = 'Registro de Ambientes';
		botonGuardar.textContent = 'Guardar Ambiente';
	});
});