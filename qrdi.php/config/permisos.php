<?php

// Se definen los permisos y los roles que tienen acceso a cada uno de ellos
// Roles: 1 Administrador, 2 Coordinación Admin, 3 Coordinador, 4 Recepción, 5 Instructor

return [
    'panel.ver'          => [1, 2, 3, 4],
    'graficos.usuarios'  => [1],

    'ambientes.ver'      => [1, 2, 3, 4],
    'ambientes.crear'    => [1, 2],
    'ambientes.editar'   => [1, 2],
    'ambientes.eliminar' => [1, 2],
    'ambientes.escanear' => [5],
    'ambientes.asignados' => [1, 4],  // Vista "Ambientes asignados" (visto bueno de entregas)

    'usuarios.ver'       => [1, 2, 3],
    'usuarios.crear'     => [1],
    'usuarios.editar'    => [1],
    'usuarios.eliminar'  => [1],

    'soportes.gestionar' => [1],
    'consulta.tablas'    => [1],
    'inventario.ver'     => [1],
    'inventario.modificar' => [1, 2],

    'instructor.panel'   => [5],
];