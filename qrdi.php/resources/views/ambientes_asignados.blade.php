<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>QRDI</title>
    <link rel="icon" type="image/jpeg" href="{{ asset('img/QRDI.jpg') }}">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet"
    integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <link rel="stylesheet" href="{{ asset('css/dashboard_styles.css') }}">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <script src="{{ asset('js/common/loading.js') }}" defer></script>
    <script src="{{ asset('js/common/navigation.js') }}" defer></script>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <script src="{{ asset('js/ambientes/asignados.js') }}" defer></script>
    <script src="{{ asset('js/ambientes/aceptadas.js') }}" defer></script>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>
     <link rel="stylesheet" href="{{ asset('css/marca_de_agua.css') }}">
</head>
<body class="bg-body-tertiary admin-dashboard">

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

    <!-- SLIDE BAR -->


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


    <!-- FOOTER -->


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



    <!-- VISTA AMBIENTES ASIGNADOS -->
    <!--
        Flujo de la vista (asignados.js):
        1. Al cargar consulta /ambientes_asignados/consultar (Laravel -> Java -> ASIGNACION_LISTAR).
        2. Llena dos tablas: entregas pendientes de visto bueno y ambientes en clase.
        3. "Dar visto bueno" abre #vistoBuenoModal con la observación del instructor.
        4. Al confirmar se envía a /ambientes_asignados/aceptar (ASIGNACION_ACEPTAR_ENTREGA)
           y el ambiente queda libre para otro instructor.
        5. El historial de aceptadas (aceptadas.js) consulta /ambientes_asignados/aceptadas
           (ASIGNACION_LISTAR_ACEPTADAS) con filtro por ambiente y nombre del instructor.
    -->

        <main class="flex-grow-1 content-area admin-content ambientes-content px-3 px-md-4 py-4"
              id="ambientesAsignados"
              data-consult-url="{{ route('consultar_asignaciones') }}"
              data-accept-url="{{ route('aceptar_entrega') }}"
              data-accepted-url="{{ route('consultar_aceptadas') }}">

            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <h1 class="admin-page-title mb-0">Ambientes asignados</h1>
                <button type="button" id="actualizarAsignaciones" class="btn btn-outline-success">
                    <i class="bi bi-arrow-repeat me-1"></i> Actualizar
                </button>
            </div>

            <div id="asignacionesFeedback" class="alert d-none support-feedback" role="alert" aria-live="polite"></div>

    <!-- TABLA DE ENTREGAS PENDIENTES DE VISTO BUENO -->

            <h2 class="h6 fw-bold mb-2">
                Entregas pendientes de visto bueno
                <span id="contadorPendientes" class="badge rounded-pill bg-warning text-dark ms-1">0</span>
            </h2>

            <section class="card ambientes-table-card shadow-sm border-0 mb-4" aria-labelledby="pendientes-title">
                <div class="card-body p-0">
                    <div class="table-responsive support-table-scroll">
                        <table class="table align-middle mb-0">
                            <caption id="pendientes-title" class="visually-hidden">Entregas pendientes de visto bueno</caption>
                            <thead>
                                <tr>
                                    <th scope="col">Ambiente</th>
                                    <th scope="col">Instructor</th>
                                    <th scope="col">Asignado desde</th>
                                    <th scope="col">Entregado</th>
                                    <th scope="col">Observación del instructor</th>
                                    <th scope="col"><span class="visually-hidden">Acción</span></th>
                                </tr>
                            </thead>
                            <tbody id="tablaPendientes">
                                <tr><td colspan="6" class="text-center py-4 text-muted">Cargando...</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>

    <!-- TABLA DE AMBIENTES EN CLASE -->

            <h2 class="h6 fw-bold mb-2">Ambientes en clase</h2>

            <section class="card ambientes-table-card shadow-sm border-0" aria-labelledby="en-clase-title">
                <div class="card-body p-0">
                    <div class="table-responsive support-table-scroll">
                        <table class="table align-middle mb-0">
                            <caption id="en-clase-title" class="visually-hidden">Ambientes en clase</caption>
                            <thead>
                                <tr>
                                    <th scope="col">Ambiente</th>
                                    <th scope="col">Instructor</th>
                                    <th scope="col">Asignado desde</th>
                                    <th scope="col">Estado</th>
                                </tr>
                            </thead>
                            <tbody id="tablaEnClase">
                                <tr><td colspan="4" class="text-center py-4 text-muted">Cargando...</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>

    <!-- TABLA DE ASIGNACIONES ACEPTADAS (HISTORIAL CON FILTROS) -->

            <h2 class="h6 fw-bold mb-2 mt-4">
                Asignaciones aceptadas
                <span id="contadorAceptadas" class="badge rounded-pill bg-secondary ms-1">0</span>
            </h2>

            <form id="filtroAceptadas" class="row g-2 align-items-end mb-3" novalidate>
                <div class="col-12 col-sm-4 col-lg-3">
                    <label for="filtroAmbiente" class="form-label small mb-1">Número de ambiente</label>
                    <input id="filtroAmbiente" name="ambiente" class="form-control" type="number" min="1" step="1" inputmode="numeric" placeholder="Ej: 101">
                </div>
                <div class="col-12 col-sm-8 col-lg-5">
                    <label for="filtroInstructor" class="form-label small mb-1">Nombre del instructor</label>
                    <input id="filtroInstructor" name="instructor" class="form-control" type="text" maxlength="255" placeholder="Ej: Juan">
                </div>
                <div class="col-12 col-lg-4 d-flex gap-2">
                    <button type="submit" class="btn btn-success">
                        <i class="bi bi-funnel me-1"></i> Filtrar
                    </button>
                    <button type="button" id="limpiarFiltroAceptadas" class="btn btn-outline-secondary">
                        <i class="bi bi-x-circle me-1"></i> Limpiar
                    </button>
                </div>
            </form>

            <section class="card ambientes-table-card shadow-sm border-0" aria-labelledby="aceptadas-title">
                <div class="card-body p-0">
                    <div class="table-responsive support-table-scroll">
                        <table class="table align-middle mb-0">
                            <caption id="aceptadas-title" class="visually-hidden">Asignaciones aceptadas</caption>
                            <thead>
                                <tr>
                                    <th scope="col">Ambiente</th>
                                    <th scope="col">Instructor</th>
                                    <th scope="col">Asignado desde</th>
                                    <th scope="col">Entregado</th>
                                    <th scope="col">Aceptado</th>
                                    <th scope="col">Recibió</th>
                                    <th scope="col">Observación del instructor</th>
                                </tr>
                            </thead>
                            <tbody id="tablaAceptadas">
                                <tr><td colspan="7" class="text-center py-4 text-muted">Cargando...</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>
        </main>
    </div>

    <!--   Modal para confirmar cierre de sesión -->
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

    <!-- Modal para dar el visto bueno a la entrega del ambiente -->
    <div class="modal fade" id="vistoBuenoModal" tabindex="-1" aria-labelledby="vistoBuenoModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content support-detail-modal">
                <div class="modal-header support-detail-header">
                    <div>
                        <span class="support-detail-eyebrow">Entrega de ambiente</span>
                        <h2 class="modal-title h5 mb-0" id="vistoBuenoModalLabel">Dar visto bueno</h2>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <div class="support-detail-grid">
                        <div class="support-form-field">
                            <label class="support-detail-label" for="vistoBuenoAmbiente"><i class="bi bi-door-open-fill"></i>Ambiente</label>
                            <input id="vistoBuenoAmbiente" class="form-control" type="text" readonly>
                        </div>
                        <div class="support-form-field">
                            <label class="support-detail-label" for="vistoBuenoInstructor"><i class="bi bi-person-fill"></i>Instructor</label>
                            <input id="vistoBuenoInstructor" class="form-control" type="text" readonly>
                        </div>
                        <div class="support-form-field support-detail-wide">
                            <label class="support-detail-label" for="vistoBuenoObservacion"><i class="bi bi-chat-left-text-fill"></i>Observación del instructor</label>
                            <textarea id="vistoBuenoObservacion" class="form-control" rows="3" readonly></textarea>
                        </div>
                    </div>
                    <p class="text-secondary small mt-3 mb-0">Al dar el visto bueno el ambiente queda libre para otro instructor.</p>
                </div>
                <div class="modal-footer support-detail-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" id="confirmarVistoBueno" class="btn btn-success">
                        <i class="bi bi-check2-circle me-1"></i> Dar visto bueno
                    </button>
                </div>
            </div>
        </div>
    </div>

</body>
</html>
