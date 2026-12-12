function mostrarErrorUsuario(campo, mensaje, idError) {

    // Validación visual de cada campo del formulario de usuarios.
    // Marca el input con la clase de error y coloca el mensaje asociado.
    const contenedor = campo?.closest('.input-field');
    const mensajeError = document.getElementById(idError);
    const tieneError = mensaje.length > 0;

    campo?.classList.toggle('input-validation-error', tieneError);
    contenedor?.classList.toggle('has-validation-error', tieneError);
    if (mensajeError) {
        mensajeError.textContent = mensaje;
    }

    return !tieneError;
}

// Script para validar campos de registro y edición de usuarios.
function validarFormularioUsuario(formulario, prefijo, incluirContrasena = false) {

    // Mapa de campos por formulario: registro y edición.
    const idsRegistro = {
        nombre: 'nombre_registro',
        direccion: 'direccion_registro',
        cedula: 'cedula_registro',
        celular: 'celular_registro',
        profesion: 'profesion_registro',
        rol: 'rol_registro',
        correo: 'correo_registro',
        password: 'password_registro',
        contraseña: 'password_registro',
    };

    const campoId = (nombre) => prefijo === 'registro' ? idsRegistro[nombre] : `${prefijo}_${nombre}`;
    const campo = (nombre) => document.getElementById(campoId(nombre));
    const texto = (nombre) => campo(nombre)?.value.trim() || '';
    const resultado = [];
    const errorId = (nombre) => prefijo === 'registro' ? `${campoId(nombre)}_error` : `${prefijo}_${nombre}_error`;
    const validar = (nombre, valido, mensaje) => resultado.push(mostrarErrorUsuario(campo(nombre), valido ? '' : mensaje, errorId(nombre)));

    // Validación de patrones expresiones regulares.
    validar('nombre', /^[A-Za-zÁÉÍÓÚáéíóúÑñ ]{2,200}$/.test(texto('nombre')), 'Ingrese un nombre válido de 2 a 200 caracteres.');
    validar('direccion', texto('direccion').length >= 1 && texto('direccion').length <= 100, 'Ingrese una dirección de máximo 100 caracteres.');
    validar('cedula', /^\d{1,10}$/.test(texto('cedula')), 'Ingrese una cédula de 1 a 10 dígitos.');
    validar('celular', /^\d{1,10}$/.test(texto('celular')), 'Ingrese un celular de 1 a 10 dígitos.');
    validar('profesion', texto('profesion').length >= 5 && texto('profesion').length <= 200, 'Ingrese una profesión de 5 a 200 caracteres.');
    validar('rol', (campo('rol')?.selectedOptions?.length || 0) > 0, 'Seleccione al menos un rol.');
    validar('correo', /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(texto('correo')) && texto('correo').length <= 100, 'Ingrese un correo válido de máximo 100 caracteres.');

    if (incluirContrasena) {
        const contrasena = texto('contraseña');
        const cumpleLongitud = contrasena.length >= 8 && contrasena.length <= 255;
        const cumpleMayuscula = /[A-Z]/.test(contrasena);
        const cumpleMinuscula = /[a-z]/.test(contrasena);
        const cumpleNumero = /\d/.test(contrasena);
        const cumpleSimbolo = /[^A-Za-z0-9]/.test(contrasena);

        validar('contraseña', cumpleLongitud && cumpleMayuscula && cumpleMinuscula && cumpleNumero && cumpleSimbolo, 'La contraseña debe tener entre 8 y 255 caracteres, incluir al menos 1 mayúscula, 1 minúscula, 1 número y 1 símbolo.');
    }

    return resultado.every(Boolean);
}
