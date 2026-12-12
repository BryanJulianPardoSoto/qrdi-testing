<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>QRDI</title>
    <link rel="icon" type="image/jpeg" href="{{ asset('img/QRDI.jpg') }}">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet"
    integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <link rel="stylesheet" href="{{ asset('css/dashboard_styles.css') }}">
    <link rel="stylesheet" href="{{ asset('css/marca_de_agua.css') }}">
    <link rel="stylesheet" href="{{ asset('css/soporte_styles.css') }}">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <script src="{{ asset('js/common/loading.js') }}" defer></script>
    <script src="{{ asset('js/common/navigation.js') }}" defer></script>
</head>
<body class="bg-body-tertiary">

    <nav class="navbar navbar-expand-lg navbar-dark bg-qrdi fixed-top">
        <div class="container-fluid px-3">
            <button class="btn text-white d-lg-none p-0 me-2" type="button"
                    data-bs-toggle="offcanvas" data-bs-target="#sidebarMenu" aria-controls="sidebarMenu">
                <i class="bi bi-list fs-3"></i>
            </button>

            <a class="navbar-brand d-flex align-items-center gap-2" href="{{ url('/instructor') }}">
                <span class="brand-logo">
                    <img src="{{ asset('img/QRDI.jpg') }}" alt="QRDI">
                </span>
                <span class="fw-bold">QRDI</span>
            </a>

            <div class="ms-auto d-flex align-items-center gap-3 text-white fs-5">
                <a href="/" class="text-white" title="Inicio"><i class="bi bi-house"></i></a>
                <a href="#" class="text-white" title="Notificaciones"><i class="bi bi-bell"></i></a>
                <a href="#" class="text-white" title="Cuenta"><i class="bi bi-person-circle"></i></a>
            </div>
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
                    <a href="{{ route('ambiente') }}" class="btn btn-success text-start d-flex align-items-center gap-2">
                        <i class="bi bi-house"></i> Ambiente
                    </a>
                    {{--
                    <a href="#" class="btn btn-success text-start d-flex align-items-center gap-2">
                        <i class="bi bi-envelope"></i> Reportes
                    </a>
                    --}}
                </div>

                <footer>
                    <hr>
                    <div class="nav flex-column gap-2">
                        <button type="button" class="btn btn-link text-decoration-none text-muted d-flex align-items-center gap-2 py-1 px-0" data-bs-toggle="modal" data-bs-target="#instructorSupportModal">
                            <i class="bi bi-tools"></i> Soporte
                        </button>
                        <a href="#" class="text-decoration-none text-muted d-flex align-items-center gap-2 py-1">
                            <i class="bi bi-gear"></i> Ajustes
                        </a>
                        <button type="button" class="btn btn-danger btn-sm logout-trigger" data-bs-target="#logoutConfirmModal">
                            <i class="bi bi-box-arrow-right"></i> Cerrar sesión
                        </button>
                    </div>                    
                </footer>

            </div>
        </div>

        <main class="flex-grow-1 content-area px-3 px-md-4 py-4">
            <section class="admin-welcome mb-4" aria-labelledby="welcome-title">
                <p class="small text-uppercase fw-semibold mb-2">Panel de {{ $nombreRol }}</p>
                <h1 id="welcome-title" class="h3 fw-bold mb-0">
                    ¡Bienvenido {{ $nombreUsuario }}!
                </h1>
            </section>
        </main>
    </div>

    <div class="modal fade" id="instructorSupportModal" tabindex="-1" aria-labelledby="instructorSupportModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="instructorSupportModalLabel">Registre su novedad</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <div class="support-form-container">
                        <div id="registroAlerta" class="alert d-none" role="alert"></div>
                        <form class="registro-form" action="#" method="POST" id="formulario_soporte">
                            @csrf
                            <div class="title">
                                <h2>Registre su novedad :</h2>
                            </div>
                            <div class="input-field">
                                <label for="nombre_registro">Nombre completo:</label>
                                <div class="input-icon">
                                    <i class="fa-solid fa-circle-user"></i>
                                    <input id="nombre_registro" type="text" name="nombre" placeholder="John Doe" required>
                                </div>
                                <small id="nombre_error" class="validation-message" aria-live="polite"></small>
                            </div>
                            <div class="input-field">
                                <label for="correo_registro">Correo:</label>
                                <div class="input-icon">
                                    <i class="fa-solid fa-envelope"></i>
                                    <input id="correo_registro" type="email" name="email" placeholder="example@email.com" required>
                                </div>
                                <small id="correo_error" class="validation-message" aria-live="polite"></small>
                            </div>
                            <div class="input-field">
                                <label for="celular_registro">Teléfono de contacto:</label>
                                <div class="input-icon">
                                    <i class="fa-solid fa-phone"></i>
                                    <input id="celular_registro" type="number" name="celular" placeholder="000 000 0000" required min="0" max="9999999999">
                                </div>
                                <small id="celular_error" class="validation-message" aria-live="polite"></small>
                            </div>
                            <div class="input-field">
                                <label for="observaciones_registro">Observaciones:</label>
                                <div class="input-icon">
                                    <i class="fa-solid fa-comment"></i>
                                    <textarea id="observaciones_registro" name="observaciones" placeholder="Ingrese sus observaciones aquí..." rows="3" required minlength="10" maxlength="2000"></textarea>
                                </div>
                                <small id="observaciones_error" class="validation-message" aria-live="polite"></small>
                            </div>
                            <div class="checkbox-field">
                                <input type="checkbox" id="terminos_registro" name="terminos" required>
                                <label for="terminos_registro">¿Acepto los Términos y Condiciones?</label>
                                <small id="terminos_error" class="validation-message" aria-live="polite"></small>
                            </div>
                            <button class="flip-card__btn" type="submit">Enviar</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- MODAL CONFIRMAR CERRAR SESION -->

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
                        <button type="submit" class="button-28">
                            <i class="bi bi-box-arrow-right me-1"></i> Cerrar sesión
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

</body>
</html>