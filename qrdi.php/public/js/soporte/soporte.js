
// Referencias a los campos del formulario de soporte.

const nombreSoporte = document.getElementById('nombre_registro');
const correoSoporte = document.getElementById('correo_registro');
const celularSoporte = document.getElementById('celular_registro');
const observacionesSoporte = document.getElementById('Observaciones_registro');
const terminosSoporte = document.getElementById('terminos_registro');
const registroAlerta = document.getElementById('registroAlerta');


function mostrarAlerta(mensaje, tipo) {
    if (window.Swal) {
        return window.Swal.fire({
            title: tipo === 'success' ? '¡Enviado!' : 'No fue posible enviar',
            text: mensaje,
            icon: tipo === 'success' ? 'success' : 'error',
            confirmButtonText: 'Aceptar',
            confirmButtonColor: tipo === 'success' ? '#2b7e1f' : '#c62828'
        });
    }

    console.error('SweetAlert2 no está cargado.');
    registroAlerta.className = `support-alert support-alert-${tipo}`;
    registroAlerta.textContent = mensaje;
    registroAlerta.hidden = false;
}

function mostrarError(campo, mensaje, idError) {
    const contenedor = campo.closest('.input-field, .checkbox-field');
    const mensajeError = document.getElementById(idError);
    const tieneError = mensaje.length > 0;

    campo.classList.toggle('input-validation-error', tieneError);
    contenedor.classList.toggle('has-validation-error', tieneError);
    mensajeError.textContent = mensaje;

    return !tieneError;
}

// Validar campos del formulario de soporte:

function validarNombre() {
    const nombre = nombreSoporte.value.trim();
    const valido = /^[A-Za-zÁÉÍÓÚáéíóúÑñ ]{3,200}$/.test(nombre);

    return mostrarError(
        nombreSoporte,
        valido ? '' : 'Ingrese un nombre válido de 3 a 200 caracteres.',
        'nombre_error'
    );
}

function validarCorreo() {
    const valido = /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(correoSoporte.value.trim());

    return mostrarError(
        correoSoporte,
        valido ? '' : 'Ingrese un correo electrónico válido.',
        'correo_error'
    );
}

function validarCelular() {
    const valido = /^\d{7,10}$/.test(celularSoporte.value.trim());

    return mostrarError(
        celularSoporte,
        valido ? '' : 'Ingrese un teléfono de 7 a 10 dígitos.',
        'celular_error'
    );
}

function validarObservaciones() {
    const observaciones = observacionesSoporte.value.trim();
    const valido = observaciones.length >= 10 && observaciones.length <= 2000;

    return mostrarError(
        observacionesSoporte,
        valido ? '' : 'Escriba entre 10 y 2000 caracteres.',
        'observaciones_error'
    );
}

function validarTerminos() {
    const contenedor = terminosSoporte.closest('.checkbox-field');
    const mensajeError = document.getElementById('terminos_error');
    const valido = terminosSoporte.checked;

    contenedor.classList.toggle('has-validation-error', !valido);
    mensajeError.textContent = valido ? '' : 'Debe aceptar los términos y condiciones.';

    return valido;
}

const formularioSoporte = document.getElementById('formulario_soporte');
const botonEnviar = formularioSoporte?.querySelector('button[type="submit"]');

formularioSoporte?.addEventListener('submit', async function (event) {

    // Previene el envío normal para validar manualmente el formulario.

    event.preventDefault();

    
    const formularioValido = [
        validarNombre(),
        validarCorreo(),
        validarCelular(),
        validarObservaciones(),
        validarTerminos()
    ].every(Boolean);

    if (!formularioValido) {
        return;
    }

    if (botonEnviar) {
        botonEnviar.disabled = true;
    }

    try {

        const respuesta = await fetch(formularioSoporte.action, {
            method: 'POST',
            body: new FormData(formularioSoporte),
            headers: {
                Accept: 'application/json'
            }
        });
        const resultado = await respuesta.json();

        //
        
        if (resultado.success) {
            await mostrarAlerta(resultado.message, 'success');
            formularioSoporte.reset();
        } else {
            await mostrarAlerta(resultado.message, 'error');
        }

    } catch (error) {

        console.error('Error al enviar el reporte de soporte:', error);
        mostrarAlerta('No fue posible enviar el reporte. Inténtelo nuevamente.', 'error');
    } finally {
        if (botonEnviar) {
            botonEnviar.disabled = false;
        }
    }
});