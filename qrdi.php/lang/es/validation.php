<?php

// Mensajes de validación en español (tratamiento de usted).
// Los mensajes específicos de cada campo van en 'custom'.

return [

    'accepted' => 'Debe aceptar :attribute.',
    'array' => 'El campo :attribute debe ser una lista.',
    'boolean' => 'El campo :attribute debe ser verdadero o falso.',
    'distinct' => 'El campo :attribute tiene un valor repetido.',
    'digits_between' => 'El campo :attribute debe tener entre :min y :max dígitos.',
    'email' => 'Ingrese un correo electrónico válido en :attribute.',
    'exists' => 'El valor seleccionado en :attribute no es válido.',
    'in' => 'El valor seleccionado en :attribute no es válido.',
    'integer' => 'El campo :attribute debe ser un número entero.',
    'max' => [
        'array' => 'El campo :attribute no puede tener más de :max elementos.',
        'numeric' => 'El campo :attribute no puede ser mayor que :max.',
        'string' => 'El campo :attribute no puede superar los :max caracteres.',
    ],
    'min' => [
        'array' => 'Seleccione al menos :min elemento en :attribute.',
        'numeric' => 'El campo :attribute debe ser de al menos :min.',
        'string' => 'El campo :attribute debe tener al menos :min caracteres.',
    ],
    'regex' => 'El formato del campo :attribute no es válido.',
    'required' => 'El campo :attribute es obligatorio.',
    'string' => 'El campo :attribute debe ser texto.',
    'unique' => 'El valor ingresado en :attribute ya se encuentra registrado.',

    'custom' => [
        'cedula' => [
            'unique' => 'La cédula ingresada ya se encuentra registrada.',
        ],
        'email' => [
            'unique' => 'El correo electrónico ingresado ya se encuentra registrado.',
        ],
        'numero_ambiente' => [
            'unique' => 'El número de ambiente ingresado ya se encuentra registrado.',
            'exists' => 'El ambiente seleccionado no existe.',
        ],
        'id_ambiente' => [
            'exists' => 'El ambiente no existe o ya fue eliminado.',
        ],
        'id_usuario' => [
            'exists' => 'El usuario no existe o ya fue eliminado.',
        ],
        'productos.*.product_id' => [
            'distinct' => 'No puede seleccionar el mismo producto más de una vez.',
            'in' => 'El producto seleccionado no existe en el catálogo.',
        ],
        'productos.*.quantity' => [
            'max' => 'La cantidad no puede ser mayor que :max.',
            'min' => 'La cantidad debe ser de al menos :min.',
        ],
        'ambiente_id' => [
            'exists' => 'El ambiente seleccionado no existe o está inactivo.',
        ],
        'qr' => [
            'required' => 'El código QR no puede estar vacío.',
        ],
    ],

    'attributes' => [
        'ambiente' => 'el número de ambiente',
        'ambiente_id' => 'el ambiente',
        'capacidad' => 'la capacidad',
        'cedula' => 'la cédula',
        'celular' => 'el celular',
        'contraseña' => 'la contraseña',
        'correo' => 'el correo electrónico',
        'direccion' => 'la dirección',
        'email' => 'el correo electrónico',
        'id_ambiente' => 'el ambiente',
        'id_usuario' => 'el usuario',
        'nombre' => 'el nombre',
        'numero_ambiente' => 'el número de ambiente',
        'observaciones' => 'las observaciones',
        'profesion' => 'la profesión',
        'qr' => 'el código QR',
        'roles' => 'los roles',
        'rol' => 'el rol',
        'solution' => 'la solución',
        'observacion' => 'la observación',
        'assignmentId' => 'la asignación',
        'instructor' => 'el nombre del instructor',
        'productos' => 'los productos',
        'productos.*.product_description' => 'la descripción del producto',
        'productos.*.product_state' => 'el estado del producto',
        'productos.*.quantity' => 'la cantidad',
        'productos.*.product_id' => 'el producto',
        'user_estate' => 'el estado del usuario',
    ],
];
