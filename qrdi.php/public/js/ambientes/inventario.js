document.addEventListener('DOMContentLoaded', () => {
    const tabla = document.getElementById('ambientes-tabla');
    if (!tabla) {
        return;
    }

    const modal = document.getElementById('inventarioModal');
    const formulario = document.getElementById('inventario-form');
    const ambienteId = document.getElementById('inventario-ambiente-id');
    const titulo = document.getElementById('inventarioModalLabel');
    const alerta = document.getElementById('inventario-alert');
    const botonGuardar = document.getElementById('inventario-guardar');
    const productos = Array.from(document.querySelectorAll('.inventario-producto'));
    const filasPorProducto = new Map(
        Array.from(document.querySelectorAll('.inventario-producto-detalle'))
            .map((fila) => [fila.dataset.productoDetalle, fila])
    );

    // Alerta verde de Bootstrap fuera de la modal (como en el módulo de inventario de Spring).
    // Reemplaza al alert() nativo del navegador. Se oculta sola a los 5 segundos.
    const alertaPagina = document.getElementById('inventario-pagina-alert');
    let temporizadorAlerta = null;
    function mostrarAlertaPagina(mensaje) {
        if (!alertaPagina) {
            return;
        }
        clearTimeout(temporizadorAlerta);
        alertaPagina.className = 'alert alert-success';
        alertaPagina.textContent = mensaje;
        temporizadorAlerta = setTimeout(() => {
            alertaPagina.className = 'alert d-none';
            alertaPagina.textContent = '';
        }, 5000);
    }

    function filaProducto(producto) {
        return filasPorProducto.get(producto.dataset.productId);
    }

    function sincronizarPareja(producto) {
        const pareja = producto.dataset.pairGroup;
        if (!pareja) {
            return;
        }

        const seleccionados = productos.filter((item) =>
            item.checked && item.dataset.pairGroup === pareja
        );
        if (seleccionados.length < 2) {
            return;
        }

        const cantidad = filaProducto(producto).querySelector('.inventario-cantidad').value;
        seleccionados.forEach((item) => {
            filaProducto(item).querySelector('.inventario-cantidad').value = cantidad;
        });
    }

    function actualizarProducto(producto, sincronizar = false) {
        const fila = filaProducto(producto);
        fila.classList.toggle('d-none', !producto.checked);
        fila.querySelectorAll('input, select, textarea').forEach((campo) => {
            campo.disabled = !producto.checked;
        });

        // Se recalcula el badge del tipo con cada check (y al abrir el modal) para ver cuántos van marcados sin abrir el desplegable.
        const desplegable = producto.closest('details');
        const contadorTipo = desplegable.querySelector('.inventario-tipo-contador');
        const marcados = desplegable.querySelectorAll('.inventario-producto:checked').length;
        contadorTipo.textContent = marcados;
        contadorTipo.classList.toggle('d-none', marcados === 0);

        if (producto.checked && sincronizar) {
            const otraSeleccionada = productos.find((item) =>
                item !== producto
                && item.checked
                && item.dataset.pairGroup === producto.dataset.pairGroup
                && producto.dataset.pairGroup
            );
            if (otraSeleccionada) {
                const cantidadAnterior = filaProducto(otraSeleccionada).querySelector('.inventario-cantidad').value;
                fila.querySelector('.inventario-cantidad').value = cantidadAnterior;
            }
            sincronizarPareja(producto);
        }
    }

    productos.forEach((producto) => {
        producto.addEventListener('change', () => actualizarProducto(producto, true));
    });

    document.querySelectorAll('.inventario-cantidad').forEach((cantidad) => {
        cantidad.addEventListener('input', () => {
            const producto = productos.find(
                (item) => item.dataset.productId === cantidad.dataset.cantidadProducto
            );
            if (producto) {
                sincronizarPareja(producto);
            }
        });
    });

    document.querySelectorAll('.inventario-description').forEach((descripcion) => {
        const contador = descripcion.closest('.col-12').querySelector('.inventario-description-contador');
        descripcion.addEventListener('input', () => {
            contador.textContent = `${descripcion.value.length}/1000`;
        });
    });

    // Abre el modal desde el boton creado nuevamente por ambientes.js.
    tabla.addEventListener('click', (evento) => {
        const boton = evento.target.closest('.registrar-inventario-ambiente');
        if (!boton) {
            return;
        }

        const fila = boton.closest('tr');
        formulario.reset();
        ambienteId.value = fila.dataset.ambienteId;
        titulo.textContent = `Registrar inventario del ambiente ${fila.cells[0].textContent.trim()}`;
        alerta.className = 'alert d-none';
        alerta.textContent = '';

        productos.forEach((producto) => {
            actualizarProducto(producto);
            filaProducto(producto).querySelector('.inventario-description-contador').textContent = '0/1000';
        });

        bootstrap.Modal.getOrCreateInstance(modal).show();
    });

    // Recolecta solo los productos seleccionados y envia sus datos individuales a Laravel.
    formulario?.addEventListener('submit', async (evento) => {
        evento.preventDefault();

        alerta.className = 'alert d-none';

        const productosSeleccionados = productos
            .filter((producto) => producto.checked)
            .map((producto) => {
                const fila = filaProducto(producto);
                return {
                    product_id: Number(producto.dataset.productId),
                    quantity: Number(fila.querySelector('.inventario-cantidad').value),
                    product_state: fila.querySelector('.inventario-estado').value,
                    product_description: fila.querySelector('.inventario-description').value,
                };
            });

        // Se valida antes de deshabilitar el botón para no bloquearlo ni enviar una petición vacía.
        if (!productosSeleccionados.length) {
            alerta.className = 'alert alert-danger';
            alerta.textContent = 'Seleccione al menos un producto.';
            return;
        }

        botonGuardar.disabled = true;

        const datos = new FormData(formulario);
        datos.delete('ambiente_id');
        datos.append('ambiente_id', ambienteId.value);
        productosSeleccionados.forEach((producto, indice) => {
            datos.append(`productos[${indice}][product_id]`, String(producto.product_id));
            datos.append(`productos[${indice}][quantity]`, String(producto.quantity));
            datos.append(`productos[${indice}][product_state]`, producto.product_state);
            datos.append(`productos[${indice}][product_description]`, producto.product_description);
        });

        try {
            const respuesta = await fetch(formulario.action, {
                method: 'POST',
                headers: { Accept: 'application/json' },
                body: datos,
            });
            const resultado = await respuesta.json();

            if (!respuesta.ok || !resultado.success) {
                const errores = resultado.errors ? Object.values(resultado.errors).flat().join(' ') : '';
                throw new Error(errores || resultado.message || 'No fue posible registrar el inventario.');
            }

            bootstrap.Modal.getOrCreateInstance(modal).hide();
            mostrarAlertaPagina(resultado.message);
        } catch (error) {
            alerta.className = 'alert alert-danger';
            alerta.textContent = error.message;
        } finally {
            botonGuardar.disabled = false;
        }
    });
});
