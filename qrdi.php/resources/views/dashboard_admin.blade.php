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
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    @puede('graficos.usuarios') 
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
    @endpuede
    <script src="{{ asset('js/common/loading.js') }}" defer></script>
    <script src="{{ asset('js/common/navigation.js') }}" defer></script>
    @puede('graficos.usuarios')
    <script src="{{ asset('js/dashboard/admin.js') }}" defer></script>
    @endpuede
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

        <main class="flex-grow-1 content-area admin-content px-3 px-md-4 py-4">
            <section class="admin-welcome mb-4" aria-labelledby="welcome-title">
                <p class="small text-uppercase fw-semibold mb-2">Panel de {{ $nombreRol }}</p>
                <h1 id="welcome-title" class="h3 fw-bold mb-0">
                    ¡Bienvenido {{ $nombreUsuario }}!
                </h1>
            </section>

            <h2 class="admin-brand-title">QRDI</h2>

            <form class="admin-search mb-4" role="search">
                <label class="visually-hidden" for="dashboard-search">Buscar</label>
                <i class="bi bi-search" aria-hidden="true"></i>
                <input id="dashboard-search" type="search" placeholder="Buscar en el panel">
            </form>

            @puede('graficos.usuarios')
            <section class="card admin-charts-card shadow-sm border-0" aria-labelledby="charts-title">
                <div class="card-body p-3 p-md-4">
                    <h2 id="charts-title" class="h5 fw-bold mb-4">Gráficos</h2>
                    <div class="row g-4">
                        <div class="col-12 col-xl-7">
                            <div class="admin-chart-panel">
                                <h3 class="h6 fw-semibold">Ingreso Usuarios</h3>
                                <div class="admin-chart-wrapper admin-bar-chart">
                                    <canvas id="user-entry-chart" aria-label="Gráfico de barras de ingreso de usuarios"></canvas>
                                </div>
                            </div>
                        </div>
                        <div class="col-12 col-xl-5">
                            <div class="admin-chart-panel">
                                <h3 class="h6 fw-semibold">Distribución de usuarios</h3>
                                <div class="admin-chart-wrapper admin-pie-chart">
                                    <canvas id="user-distribution-chart" aria-label="Gráfico circular de distribución de usuarios"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
            @endpuede
        </main>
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