<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;


class IngresoModel extends Model{

    private $contraseña;
    private $email;
    
    public function __construct(Request $datos_usuario){

        $this->contraseña = $datos_usuario->contraseña ?? null;
        $this->email = $datos_usuario->correo ?? null;
    }
    
    // El login antiguo en PHP (iniciar_sesion / seleccionar_rol) se eliminó: el login
    // lo hace Java (Spring Boot). Ese código creaba un administrador con datos
    // personales y contraseña escritos en el código; queda solo en el historial de Git.

}
