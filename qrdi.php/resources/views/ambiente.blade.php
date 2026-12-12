<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>QRDI - Instructor</title>
    <link rel="icon" type="image/jpeg" href="{{ asset('img/QRDI.jpg') }}">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet"
    integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <link rel="stylesheet" href="{{ asset('css/dashboard_styles.css') }}">
    <link rel="stylesheet" href="{{ asset('css/marca_de_agua.css') }}">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <script src="{{ asset('js/common/loading.js') }}" defer></script>
    <script src="{{ asset('js/common/navigation.js') }}" defer></script>
</head>
<body class="bg-body-tertiary instructor-page">

    <nav class="navbar navbar-expand-lg navbar-dark bg-qrdi fixed-top">
        <div class="container-fluid px-3">
            <button class="btn text-white d-lg-none p-0 me-2" type="button"
                    data-bs-toggle="offcanvas" data-bs-target="#sidebarMenu" aria-controls="sidebarMenu">
                <i class="bi bi-list fs-3"></i>
            </button>

            <a class="navbar-brand d-flex align-items-center gap-2" href="{{ url('/ambiente') }}">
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
                    <a href="#" class="btn btn-outline-success text-start d-flex align-items-center gap-2">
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
                        <a href="#" class="text-decoration-none text-muted d-flex align-items-center gap-2 py-1">
                            <i class="bi bi-tools"></i> Soporte
                        </a>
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

        
    <main class="flex-grow-1 content-area instructor-content px-3 px-md-4 py-4">

        <h1 class="h4 fw-bold mb-2">Ambiente</h1>

        <hr class="border-2 border-success opacity-100 mb-3">

        <!--
            Flujo de la vista:
            1. mi_ambiente.js consulta /ambiente/mi-asignacion al cargar.
               - Sin ambiente asignado  -> pestaña "Escanear QR" y se enciende la cámara (lector.js).
               - Con ambiente asignado  -> pestaña "Mi ambiente" y la cámara no se enciende.
            2. lector.js lee el QR y abre la modal #mostrarAmbienteModal con el ambiente y su inventario.
            3. "Aceptar asignación" registra la asignación y se pasa a la pestaña "Mi ambiente".
            4. "Terminar clase" abre #terminarAsignacionModal; la entrega queda esperando
               el visto bueno de recepción (vista Ambientes asignados).
        -->

        <!-- Pestañas -->
        <ul class="nav nav-tabs mb-3" id="ambienteTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="tab-escanear" data-bs-toggle="tab" data-bs-target="#panel-escanear"
                        type="button" role="tab" aria-controls="panel-escanear" aria-selected="true">
                    <i class="bi bi-qr-code-scan me-1"></i> Escanear QR
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="tab-mi-ambiente" data-bs-toggle="tab" data-bs-target="#panel-mi-ambiente"
                        type="button" role="tab" aria-controls="panel-mi-ambiente" aria-selected="false">
                    <i class="bi bi-door-open me-1"></i> Mi ambiente
                </button>
            </li>
        </ul>

        <div class="tab-content">

            <!-- Pestaña 1: lector QR -->
            <div class="tab-pane fade show active" id="panel-escanear" role="tabpanel" aria-labelledby="tab-escanear">

                <!-- Ayuda de escaneo: abre una ventana de la propia página (no un modal sobre otro) -->
                <div class="d-flex justify-content-end mb-2">
                    <button type="button" class="btn btn-outline-success btn-sm" data-bs-toggle="modal" data-bs-target="#ayudaEscanearModal">
                        <i class="bi bi-question-circle me-1" aria-hidden="true"></i> Ayuda
                    </button>
                </div>

                <div class="card shadow-sm border qr-card mx-auto mx-lg-0">

                    <div class="card-body d-flex flex-column align-items-center gap-3 p-4">

                        <div class="w-100 bg-success text-white text-center rounded py-2 small fw-semibold">
                            Escanear el código QR del ambiente
                        </div>

                        <i class="bi bi-arrow-down text-success fs-4"></i>

                        <!-- Lector QR -->
                        <div id="reader" class="qr-reader rounded overflow-hidden w-100"
                            data-consult-url="{{ route('consultar_ambiente_qr') }}"
                            data-assign-url="{{ route('asignar_ambiente') }}"
                            data-csrf-token="{{ csrf_token() }}"></div>

                        <p class="text-muted small text-center mb-0">
                            Apunta la cámara al código QR ubicado en el ambiente para registrar el acceso.
                        </p>

                        <!-- Mensajes del lector (esperando, consultando, errores) -->
                        <section id="resultado" class="w-100" aria-live="polite"></section>

                        <button type="button" id="reescanear-btn" class="btn btn-outline-success d-none">
                            <i class="bi bi-arrow-repeat me-1"></i> Volver a escanear
                        </button>
                    </div>

                </div>
            </div>

            <!-- Pestaña 2: ambiente asignado (lo dibuja mi_ambiente.js) -->
            <div class="tab-pane fade mi-ambiente-pane" id="panel-mi-ambiente" role="tabpanel" aria-labelledby="tab-mi-ambiente">
                <div id="mi-ambiente"
                     data-consult-url="{{ route('mi_asignacion') }}"
                     data-finish-url="{{ route('terminar_asignacion') }}"
                     data-csrf-token="{{ csrf_token() }}"
                     aria-live="polite">
                    <p class="text-muted">Consultando su ambiente...</p>
                </div>
            </div>

        </div>

    </main>
    </div>

    <script src="https://unpkg.com/html5-qrcode"></script>
    <script src="{{ asset('js/ambientes/lector.js') }}" defer></script>
    <script src="{{ asset('js/ambientes/mi_ambiente.js') }}" defer></script>

    <!-- Modal del ambiente escaneado: datos, inventario y botón para aceptar la asignación -->
    <div class="modal fade qr-confirm-modal" id="mostrarAmbienteModal" tabindex="-1" aria-labelledby="mostrarAmbienteModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg modal-fullscreen-sm-down">
            <div class="modal-content support-detail-modal">
                <div class="modal-header support-detail-header">
                    <div>
                        <span class="support-detail-eyebrow">Código QR correcto</span>
                        <h2 class="modal-title h5 mb-0" id="mostrarAmbienteModalLabel">Ambiente</h2>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <!-- lector.js dibuja aquí los datos del ambiente y la tabla de inventario -->
                    <div id="modal-ambiente-detalle"></div>
                    <div id="asignacion-resultado" class="mt-3" aria-live="polite"></div>
                </div>
                <div class="modal-footer support-detail-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" id="asignar-btn" class="btn btn-success">
                        <i class="bi bi-check2-circle me-1"></i> Aceptar asignación
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Ayuda para escanear o cargar un código QR -->
    <div class="modal fade" id="ayudaEscanearModal" tabindex="-1" aria-labelledby="ayudaEscanearModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content support-detail-modal">
                <div class="modal-header support-detail-header">
                    <h2 class="modal-title h5 mb-0" id="ayudaEscanearModalLabel">¿Cómo escanear el código QR?</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <ol class="ps-3 mb-0">
                        <li class="mb-3">
                            <strong>Dar permiso a la cámara:</strong> cuando el navegador lo pida, pulsa Permitir.
                            Si lo bloqueaste, haz clic en el candado de la barra de direcciones y habilita la cámara.
                        </li>
                        <li class="mb-3">
                            <strong>Escanear con la cámara:</strong> pulsa Iniciar escaneo y apunta al código QR del ambiente.
                            Mantén el código dentro del recuadro, a unos 15–30 cm, con buena luz y sin reflejos.
                        </li>
                        <li class="mb-3">
                            <strong>Cargar una imagen:</strong> si la cámara no funciona, pulsa Escanear una imagen,
                            elige una foto del código QR o arrástrala al recuadro.
                        </li>
                        <li class="mb-3">
                            <strong>Revisar y aceptar:</strong> cuando aparezca Código QR correcto, revisa los datos del ambiente
                            y pulsa Aceptar asignación. Si no es el ambiente correcto, cierra la ventana y vuelve a escanear.
                        </li>
                    </ol>
                </div>
                <div class="modal-footer support-detail-footer">
                    <button type="button" class="btn btn-success" data-bs-dismiss="modal">Entendido</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal para terminar la clase y entregar el ambiente -->
    <div class="modal fade" id="terminarAsignacionModal" tabindex="-1" aria-labelledby="terminarAsignacionModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content support-detail-modal">
                <div class="modal-header support-detail-header">
                    <div>
                        <span class="support-detail-eyebrow">Entrega de ambiente</span>
                        <h2 class="modal-title h5 mb-0" id="terminarAsignacionModalLabel">¿Terminar la clase?</h2>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <p class="text-secondary">Recepción revisará el ambiente y dará el visto bueno. Hasta entonces no podrás escanear otro ambiente.</p>
                    <label class="support-detail-label mb-1" for="observacion-entrega">Observación para recepción (opcional)</label>
                    <textarea id="observacion-entrega" class="form-control" rows="3" maxlength="500"
                              placeholder="Ej.: se dejó el proyector apagado, falta un marcador..."></textarea>
                    <div class="form-text text-end"><span id="observacion-contador">0</span>/500</div>
                    <div id="entrega-resultado" aria-live="polite"></div>
                </div>
                <div class="modal-footer support-detail-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" id="confirmar-entrega-btn" class="btn btn-success">
                        <i class="bi bi-box-arrow-right me-1"></i> Entregar ambiente
                    </button>
                </div>
            </div>
        </div>
    </div>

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

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"
    integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>
</body>
</html>