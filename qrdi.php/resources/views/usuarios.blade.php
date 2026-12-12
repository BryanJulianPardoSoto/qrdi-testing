<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>QRDI</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet"
    integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <link rel="stylesheet" href="{{ asset('css/dashboard_styles.css') }}">
    <link rel="stylesheet" href="{{ asset('css/marca_de_agua.css') }}">
    <link rel="icon" type="image/jpeg" href="{{ asset('img/QRDI.jpg') }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <script src="{{ asset('js/common/loading.js') }}" defer></script>
    <script src="{{ asset('js/common/navigation.js') }}" defer></script>
    <script src="{{ asset('js/common/password.js') }}" defer></script>
    <script src="{{ asset('js/common/transiciones.js') }}" defer></script>
    <script src="{{ asset('js/usuarios/validators.js') }}" defer></script>
    <script src="{{ asset('js/usuarios/list.js') }}" defer></script>
    <script src="{{ asset('js/usuarios/modal.js') }}" defer></script>
    <script src="{{ asset('js/usuarios/register.js') }}" defer></script>
</head>
<body class="bg-body-tertiary admin-dashboard usuarios-page">

    <nav class="navbar navbar-expand-lg admin-navbar fixed-top">
        <div class="container-fluid px-3">
            <button class="btn admin-menu-toggle d-lg-none p-0 me-2" type="button"
                    data-bs-toggle="offcanvas" data-bs-target="#sidebarMenu" aria-controls="sidebarMenu">
                <i class="bi bi-list fs-3"></i>
            </button>

            <a class="navbar-brand d-flex align-items-center gap-2" href="{{ url('/admin_dashboard') }}">
                <span class="brand-logo">
                    <img src="{{ asset('img/QRDI.jpg') }}" alt="QRDI">
                </span>
                <span class="fw-bold">QRDI</span>
            </a>

        </div>
    </nav>

    <div class="d-flex" id="layout-wrapper">

        <div class="offcanvas offcanvas-lg offcanvas-start bg-white border-end sidebar-qrdi"
            tabindex="-1" id="sidebarMenu" aria-labelledby="sidebarMenuLabel">

            <div class="offcanvas-header d-lg-none border-bottom">
                <h6 class="offcanvas-title text-muted mb-0" id="sidebarMenuLabel">Panel de Control</h6>
                <button type="button" class="btn-close" data-bs-dismiss="offcanvas"
                        data-bs-target="#sidebarMenu" aria-label="Cerrar"></button>
            </div>

            <div class="offcanvas-body d-flex flex-column p-3">
                <p class="text-muted small fw-semibold d-none d-lg-block mb-3">Panel de Control</p>

                <div class="nav flex-column gap-2 mb-auto">
                    @puede('panel.ver')
                    <a href="{{ url('/admin_dashboard') }}" class="btn {{ request()->is('admin_dashboard') ? 'btn-outline-success' : 'btn-success' }} text-start d-flex align-items-center gap-2" @if(request()->is('admin_dashboard')) aria-current="page" @endif>
                        <i class="bi bi-info-circle"></i> Panel de inf.
                    </a>
                    @endpuede

                    @puede('ambientes.ver')
                    <a href="{{ url('/ambientes') }}" class="btn {{ request()->is('ambientes') ? 'btn-outline-success' : 'btn-success' }} text-start d-flex align-items-center gap-2" @if(request()->is('ambientes')) aria-current="page" @endif>
                        <i class="bi bi-house"></i> Ambientes
                    </a>
                    @endpuede

                    @puede('ambientes.asignados')
                    <a href="{{ route('ambientes_asignados') }}" class="btn {{ request()->is('ambientes_asignados') ? 'btn-outline-success' : 'btn-success' }} text-start d-flex align-items-center gap-2" @if(request()->is('ambientes_asignados')) aria-current="page" @endif>
                        <i class="bi bi-door-open"></i> Ambientes asignados
                    </a>
                    @endpuede

                    {{--
                    <a href="#" class="btn btn-success text-start d-flex align-items-center gap-2">
                        <i class="bi bi-envelope"></i> Reportes
                    </a>
                    --}}

                    @puede('usuarios.ver')
                    <a href="{{ url('/usuarios') }}" class="btn {{ request()->is('usuarios') ? 'btn-outline-success' : 'btn-success' }} text-start d-flex align-items-center gap-2" @if(request()->is('usuarios')) aria-current="page" @endif>
                        <i class="bi bi-people"></i> Usuarios
                    </a>
                    @endpuede

                    @puede('soportes.gestionar')
                    <a href="{{ url('/soportes') }}" class="btn {{ request()->is('soportes') ? 'btn-outline-success' : 'btn-success' }} text-start d-flex align-items-center gap-2" @if(request()->is('soportes')) aria-current="page" @endif>
                        <i class="bi bi-tools"></i> Soporte
                    </a>
                    @else
                    <a href="{{ url('/soporte') }}" class="btn btn-success text-start d-flex align-items-center gap-2">
                        <i class="bi bi-tools"></i> Soporte
                    </a>
                    @endpuede

                    @puede('inventario.ver')
                    <a href="{{ route('inventario') }}" class="btn btn-success text-start d-flex align-items-center gap-2">
                        <i class="bi bi-box-seam"></i> Inventario
                    </a>
                    @endpuede
                    @puede('consulta.tablas')
                    <a href="{{ route('consulta_tablas') }}" class="btn btn-success text-start d-flex align-items-center gap-2">
                        <i class="bi bi-table"></i> Mis Reportes
                    </a>
                    @endpuede
                </div>

                <footer>
                    <hr>
                    <div class="nav flex-column gap-2">
                        <a href="#" class="admin-sidebar-link text-decoration-none d-flex align-items-center gap-2 py-1">
                            <i class="bi bi-gear"></i> Ajustes
                        </a>
                        <button type="button" class="button-28 logout-trigger" data-bs-target="#logoutConfirmModal">
                            <i class="bi bi-box-arrow-right"></i> Cerrar sesión
                        </button>
                    </div>
                </footer>

            </div>
        </div>

        <main class="flex-grow-1 content-area admin-content ambientes-content px-3 px-md-4 py-4">
            <h1 class="admin-page-title mb-3">Usuarios</h1>
            <div id="registroAlertaPagina" class="alert d-none" role="alert" aria-live="polite"></div>
            <div class="ambientes-toolbar mb-4">
                
                <div class="ambientes-actions">
                    @puede('usuarios.crear')
                    <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#environmentModal">
                        <i class="bi bi-plus-lg me-1"></i> Agregar Usuarios
                    </button>
                    @endpuede
                </div>
            </div>

            <section class="card ambientes-table-card shadow-sm border-0" aria-labelledby="ambientes-title">
                <div class="card-body p-0">
                    <div class="table-responsive table-horizontal-only">
                        <table class="table align-middle mb-0" id="usuarios-table" data-url="{{ route('consultar_usuarios') }}">
                            <caption id="ambientes-title" class="visually-hidden">Listado de ambientes</caption>
                            <thead>
                                <tr>
                                    <th scope="col">N°</th>
                                    <th scope="col">Nombre</th>
                                    <th scope="col">Documento</th>
                                    <th scope="col">Teléfono</th>
                                    <th scope="col">Correo</th>
                                    <th scope="col">Profesión</th>
                                    <th scope="col">Rol</th>
                                    <th scope="col">Estado</th>
                                    <th scope="col">Fecha de creación</th>
                                </tr>
                            </thead>
                            <tbody id="usuarios-tabla">
                                <tr>
                                    <td colspan="9" class="text-center py-4">Cargando usuarios...</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>

            <button type="button" class="btn inventory-button mt-3" data-bs-toggle="modal" data-bs-target="#verUsuariosModal">
                <i class="bi bi-people me-1"></i> Ver Usuarios
            </button>
        </main>
    </div>

    <div class="modal fade" id="qrEnvironmentModal" tabindex="-1" aria-labelledby="qrEnvironmentModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="qrEnvironmentModalLabel">Registro QR Ambientes</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <label for="environment-qr" class="form-label">Código QR del ambiente</label>
                    <input id="environment-qr" type="text" class="form-control" placeholder="Ingrese o escanee el código">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-primary">Consultar</button>
                </div>
            </div>
        </div>
    </div>

<!-- modal visual para ver usuarios -->
<div class="modal fade" id="verUsuariosModal" tabindex="-1" aria-labelledby="verUsuariosModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-xl">
        <div class="modal-content border-0 shadow">
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="verUsuariosModalLabel">Usuarios registrados</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div class="table-responsive usuarios-modal-scroll">
                        <table class="table table-striped align-middle mb-0" id="usuarios-modal-table"
                            data-url="{{ route('consulta_general_usuarios') }}"
                            data-edit-url="{{ url('/usuarios/editar') }}"
                            data-delete-url="{{ route('eliminar_usuarios') }}"
                            @puede('usuarios.editar') data-puede-editar="1" @endpuede
                            @puede('usuarios.eliminar') data-puede-eliminar="1" @endpuede>
                        <thead>
                            <tr>
                                <th scope="col">N°</th>
                                <th scope="col">Nombre</th>
                                <th scope="col">Documento</th>
                                <th scope="col">Teléfono</th>
                                <th scope="col">Correo</th>
                                <th scope="col">Profesión</th>
                                <th scope="col">Rol</th>
                                <th scope="col">Estado</th>
                                <th scope="col">Fecha de creación</th>
                                <th scope="col">Fecha de modificación</th>
                                @puede('usuarios.editar')<th scope="col" class="text-center">Acciones</th>@endpuede
                            </tr>
                        </thead>
                        <tbody id="usuarios-tabla-modal">
                            <tr>
                                <td colspan="11" class="text-center py-4">Cargando usuarios...</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="button-28" data-bs-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="confirmarEliminacionUsuarioModal" tabindex="-1" aria-labelledby="confirmarEliminacionUsuarioLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="confirmarEliminacionUsuarioLabel">Eliminar usuario</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">¿Desea eliminar este usuario?</div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-danger" id="confirmarEliminacionUsuario"><i class="bi bi-trash me-1"></i>Eliminar</button>
            </div>
        </div>
    </div>
</div>

<!-- modal Edición de Usuarios -->
<div class="modal fade" id="editarUsuarioModal" tabindex="-1" aria-labelledby="editarUsuarioModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="editarUsuarioModalLabel">Editar usuario</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <form class="registro-form user-registration-form" id="formularioEditarUsuario" action="{{ route('editar_usuarios') }}" method="POST" novalidate>
                    @csrf
                    <input type="hidden" id="editar_usuario_id" name="id_usuario">

                    <div class="input-field">
                        <label for="editar_nombre">Nombre completo:</label>
                        <div class="input-icon">
                            <i class="fa-solid fa-circle-user"></i>
                            <input class="form-control" id="editar_nombre" type="text" name="nombre" required minlength="2" maxlength="200">
                            <small id="editar_nombre_error" class="validation-message" aria-live="polite"></small>
                        </div>
                    </div>

                    <div class="input-field">
                        <label for="editar_direccion">Dirección:</label>
                        <div class="input-icon">
                            <i class="fa-solid fa-location-dot"></i>
                            <input class="form-control address-input" id="editar_direccion" type="text" name="direccion" required maxlength="100">
                            <small id="editar_direccion_error" class="validation-message" aria-live="polite"></small>
                        </div>
                    </div>

                    <div class="input-field">
                        <label for="editar_cedula">Cédula:</label>
                        <div class="input-icon">
                            <i class="fa-solid fa-id-card-clip"></i>
                            <input class="form-control" id="editar_cedula" type="text" name="cedula" required inputmode="numeric" pattern="[0-9]{1,10}" maxlength="10">
                            <small id="editar_cedula_error" class="validation-message" aria-live="polite"></small>
                        </div>
                    </div>

                    <div class="input-field">
                        <label for="editar_celular">Celular:</label>
                        <div class="input-icon">
                            <i class="fa-solid fa-phone"></i>
                            <input class="form-control" id="editar_celular" type="text" name="celular" required inputmode="numeric" pattern="[0-9]{1,10}" maxlength="10">
                            <small id="editar_celular_error" class="validation-message" aria-live="polite"></small>
                        </div>
                    </div>

                    <div class="input-field">
                        <label for="editar_profesion">Profesión:</label>
                        <div class="input-icon">
                            <i class="fa-solid fa-briefcase"></i>
                            <input class="form-control" id="editar_profesion" type="text" name="profesion" required minlength="5" maxlength="200">
                            <small id="editar_profesion_error" class="validation-message" aria-live="polite"></small>
                        </div>
                    </div>

                    <div class="input-field">
                        <label for="editar_rol">Roles:</label>
                        <div class="input-icon">
                            <i class="fa-solid fa-user-tag"></i>
                            <select class="form-select" id="editar_rol" name="roles[]" multiple required>
                                <option value="1">Administrador</option>
                                <option value="2">Coordinación Admin</option>
                                <option value="3">Coordinador</option>
                                <option value="4">Recepción</option>
                                <option value="5">Instructor</option>
                            </select>
                            <small class="form-text">Mantén presionada Ctrl (Cmd en Mac) para seleccionar varios roles.</small>
                            <small id="editar_rol_error" class="validation-message" aria-live="polite"></small>
                        </div>
                    </div>

                    <div class="input-field">
                        <label for="editar_correo">Correo:</label>
                        <div class="input-icon">
                            <i class="fa-solid fa-envelope"></i>
                            <input class="form-control" id="editar_correo" type="email" name="email" required maxlength="100">
                            <small id="editar_correo_error" class="validation-message" aria-live="polite"></small>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                <button type="button" class="btn btn-success" id="actualizarUsuarioBtn">Actualizar usuario</button>
            </div>
        </div>
    </div>
</div>

<!-- //modal Registro de Usuarios     -->
    <div class="modal fade" id="environmentModal" tabindex="-1" aria-labelledby="environmentModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="environmentModalLabel">Registro de Usuarios</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <div class="flip-card__back">
                        <div id="registroAlerta" class="alert d-none" role="alert"></div>
                        <form class="registro-form user-registration-form" action="{{ route('registrar_usuarios') }}" method="POST" id="formularioRegistro" data-url="{{ route('registrar_usuarios') }}" novalidate>
                            @csrf
                            <div class="input-field">
                                <label for="nombre_registro">Nombre completo:</label>
                                <div class="input-icon">
                                    <i class="fa-solid fa-circle-user"></i>
                                    <input class="form-control" id="nombre_registro" type="text" name="nombre" placeholder="John Doe" required minlength="2" maxlength="200">
                                    <small id="nombre_registro_error" class="validation-message" aria-live="polite"></small>
                                </div>
                            </div>

                            <div class="input-field">
                                <label for="direccion_registro">Dirección:</label>
                                <div class="input-icon">
                                    <i class="fa-solid fa-location-dot"></i>
                                    <input class="form-control address-input" id="direccion_registro" type="text" name="direccion" placeholder="Calle 123 # 45-67" required maxlength="100">
                                    <small id="direccion_registro_error" class="validation-message" aria-live="polite"></small>
                                </div>
                            </div>

                            <div class="input-field">
                                <label for="cedula_registro">Cédula:</label>
                                <div class="input-icon">
                                    <i class="fa-solid fa-id-card-clip"></i>
                                    <input class="form-control" id="cedula_registro" type="text" name="cedula" placeholder="100000000" required inputmode="numeric" pattern="[0-9]{1,10}" maxlength="10">
                                    <small id="cedula_registro_error" class="validation-message" aria-live="polite"></small>
                                </div>
                            </div>

                            <div class="input-field">
                                <label for="celular_registro">Celular:</label>
                                <div class="input-icon">
                                    <i class="fa-solid fa-phone"></i>
                                    <input class="form-control" id="celular_registro" type="text" name="celular" placeholder="000 000 0000" required inputmode="numeric" pattern="[0-9]{1,10}" maxlength="10">
                                    <small id="celular_registro_error" class="validation-message" aria-live="polite"></small>
                                </div>
                            </div>

                            <div class="input-field">
                                <label for="profesion_registro">Profesión:</label>
                                <div class="input-icon">
                                    <i class="fa-solid fa-briefcase"></i>
                                    <input class="form-control" id="profesion_registro" type="text" name="profesion" placeholder="Ingeniero de sistemas" required minlength="5" maxlength="200">
                                    <small id="profesion_registro_error" class="validation-message" aria-live="polite"></small>
                                </div>
                            </div>

                            <div class="input-field">
                                <label for="password_registro">Contraseña:</label>
                                <div class="input-icon password-input">
                                    <i class="fa-solid fa-lock" aria-hidden="true"></i>
                                    <input class="input form-control" id="password_registro" type="password" name="contraseña" placeholder="Contraseña" required minlength="8" maxlength="255">
                                    <button class="toggle-password" type="button" data-password-target="password_registro" aria-label="Mostrar contraseña" title="Mostrar contraseña">
                                        <i class="fa-solid fa-eye" aria-hidden="true"></i>
                                    </button>
                                </div>
                                <small id="password_registro_error" class="validation-message" aria-live="polite"></small>
                            </div>

                            <div class="input-field">
                                <label for="rol_registro">Roles:</label>
                                <div class="input-icon">
                                    <i class="fa-solid fa-user-tag"></i>
                                    <select class="flip-card__input form-select" id="rol_registro" name="roles[]" multiple required>
                                        <option value="1">Administrador</option>
                                        <option value="2">Coordinación Admin</option>
                                        <option value="3">Coordinador</option>
                                        <option value="4">Recepción</option>
                                        <option value="5">Instructor</option>
                                    </select>
                                </div>
                                <small class="form-text">Mantén presionada Ctrl (Cmd en Mac) para seleccionar varios roles.</small>
                                <small id="rol_registro_error" class="validation-message" aria-live="polite"></small>
                            </div>

                            <div class="input-field">
                                <label for="correo_registro">Correo:</label>
                                <div class="input-icon">
                                    <i class="fa-solid fa-envelope"></i>
                                    <input class="form-control" id="correo_registro" type="email" name="email" placeholder="example@email.com" required maxlength="100">
                                    <small id="correo_registro_error" class="validation-message" aria-live="polite"></small>
                                </div>
                            </div>

                            <button class="flip-card__btn btn btn-success" type="submit">Registrar</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"
    integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>

    <div class="modal fade" id="logoutConfirmModal" tabindex="-1" aria-labelledby="logoutConfirmModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content support-detail-modal">
                <div class="modal-header support-detail-header">
                    <div>
                        <h2 class="modal-title h5 mb-0" id="logoutConfirmModalLabel">¿Seguro que desea cerrar sesión?</h2>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body text-center py-4">
                    <p class="mb-0 text-secondary">Si sales, tendrás que iniciar sesión nuevamente para entrar.</p>
                </div>
                <div class="modal-footer justify-content-center border-0 pb-4">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
                    <form method="POST" action="{{ route('cerrar_sesion') }}">
                        @csrf
                        <button type="submit" class="btn btn-danger">
                        <i class="bi bi-box-arrow-right me-1"></i> Cerrar sesión
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

</body>
</html>