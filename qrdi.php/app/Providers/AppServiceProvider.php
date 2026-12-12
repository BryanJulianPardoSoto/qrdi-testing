<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Compositor de vistas para pasar el nombre del usuario y el rol a las vistas del dashboard
        View::composer(['dashboard_admin', 'dashboard_instructor'], function ($view) {
            
            // Verificar si la vista es la del dashboard del instructor
            $esInstructor = $view->getName() === 'dashboard_instructor';

            // Obtener el nombre del usuario y el nombre del rol desde la base de datos
            $nombreUsuario = DB::table('USERS')
                ->where('User_ID', session('user_id'))
                ->value('User_Name');

            // Obtener el nombre del rol desde la base de datos
            $nombreRol = DB::table('ROLES')
                ->where('Rol_ID', session('user_role'))
                ->value('Rol_name');

            // Pasar los datos a la vista
            $view->with([

                // Si no se encuentra el nombre del usuario o del rol, asignar valores predeterminados según el tipo de dashboard
                'nombreUsuario' => $nombreUsuario ?? ($esInstructor ? 'Instructor' : 'Administrador'),
                'nombreRol' => $nombreRol ?? ($esInstructor ? 'instructor' : 'administración'),
            ]);
        });

        // Definir la directiva Blade personalizada @puede
        Blade::if('puede', function (string $permiso) { 

            // Obtener los permisos desde el archivo de configuración
            $permisos = config('permisos');

            // Verificar si el permiso existe en la configuración
            if (!array_key_exists($permiso, $permisos)) {

                // Si el permiso no existe, lanzar una excepción en modo debug o retornar false en producción
                if (config('app.debug')) {
                    
                    throw new \InvalidArgumentException("El permiso '{$permiso}' no existe en config/permisos.php");
                }
                return false;
            }
            
            // Verificar si el rol del usuario actual tiene el permiso requerido
            return in_array((int) session('user_role'), config('permisos')[$permiso] ?? [], true);
        });
    }
}
