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
    <script src="{{ asset('js/common/loading.js') }}" defer></script>
    <script src="{{ asset('js/common/navigation.js') }}" defer></script>
    <script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js"></script>
    <script src="{{ asset('js/ambientes/ambientes.js') }}" defer></script>
    <script src="{{ asset('js/ambientes/inventario.js') }}" defer></script>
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

        <main class="flex-grow-1 content-area admin-content ambientes-content px-3 px-md-4 py-4">
            <h1 class="admin-page-title mb-3">Ambientes</h1>
            <!-- Alerta de página: la usa js/ambientes/inventario.js al registrar inventario,
                 porque la alerta de la modal deja de verse cuando la modal se cierra. -->
            <div id="inventario-pagina-alert" class="alert d-none" role="status" aria-live="polite"></div>
            <div class="ambientes-toolbar mb-4">
                
                <div class="ambientes-actions">
                    @puede('ambientes.crear')
                    <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#environmentModal">
                        <i class="bi bi-plus-lg me-1"></i> Agregar Ambiente
                    </button>
                    @endpuede
                </div>
            </div>

            <!-- Tabla de ambientes -->

            <section class="card ambientes-table-card shadow-sm border-0" aria-labelledby="ambientes-title">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table align-middle mb-0"
                            data-consult-url="{{ route('consultar_ambientes') }}"
                            data-edit-url="{{ route('editar_ambiente') }}"
                            data-delete-url="{{ route('eliminar_ambiente') }}"
                            @puede('ambientes.editar') data-puede-editar="1" @endpuede
                            @puede('ambientes.eliminar') data-puede-eliminar="1" @endpuede
                            @puede('inventario.modificar') data-puede-inventario="1" @endpuede>
                            <caption id="ambientes-title" class="visually-hidden">Listado de ambientes</caption>
                            <thead>
                                <tr>
                                    <th scope="col">N° Ambiente</th>
                                    <th scope="col">Capacidad</th>
                                    <th scope="col">Estado</th>
                                    <th scope="col">Descripción</th>
                                    <th scope="col" class="text-end">Acciones</th>
                                </tr>
                            </thead>
                            <tbody id="ambientes-tabla">
                                <tr id="ambientes-vacio">
                                    <td colspan="5" class="text-center py-4 text-muted">No hay ambientes registrados.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>

                    <button type="button" class="button-29" data-bs-toggle="modal" data-bs-target="#qrEnvironmentModal">
                        <i class="bi bi-qr-code-scan me-1"></i> Ver inventario de su  ambiente
                    </button>
        </main>
    </div>
    <!-- MODAL INVENTARIO -->
    <div class="modal fade" id="inventarioModal" tabindex="-1" aria-labelledby="inventarioModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="inventarioModalLabel">Registrar inventario</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <!-- El form va entre modal-content y modal-body; d-flex y overflow-hidden permiten que modal-dialog-scrollable deje el scroll solo en el cuerpo -->
                <form id="inventario-form" class="d-flex flex-column overflow-hidden" method="POST" action="{{ route('registrar_inventario') }}">
                    @csrf
                    <input id="inventario-ambiente-id" name="ambiente_id" type="hidden">
                    <div class="modal-body">
                        <div id="inventario-alert" class="alert d-none" role="alert" aria-live="polite"></div>
                        <p class="text-muted">Seleccione los productos que desea registrar.</p>
                        @forelse($productosPorTipo as $tipo => $productosTipo)
                        <details class="mb-3">
                            <summary class="btn btn-outline-secondary w-100 text-start">
                                {{ $tipo }}
                                <span class="badge rounded-pill text-bg-success ms-2 d-none inventario-tipo-contador">0</span>
                            </summary>
                            <div class="row g-2 border rounded p-3 mt-2">
                                @foreach($productosTipo as $producto)
                                <div class="col-12">
                                    <div class="border border-light-subtle rounded p-2">
                                        <div class="form-check">
                                            <input class="form-check-input inventario-producto" type="checkbox"
                                                   id="inventario-producto-{{ $producto['Product_ID'] }}"
                                                   data-product-id="{{ $producto['Product_ID'] }}"
                                                   data-pair-group="{{ $producto['Pair_Group'] ?? '' }}">
                                            <label class="form-check-label" for="inventario-producto-{{ $producto['Product_ID'] }}">{{ $producto['Product_Name'] }}</label>
                                        </div>
                                        <!-- Formulario del producto: se muestra debajo de su check solo cuando está marcado -->
                                        <div class="inventario-producto-detalle mt-2 d-none"
                                             data-producto-detalle="{{ $producto['Product_ID'] }}">
                                            <div class="row g-2">
                                                <div class="col-4 col-md-2">
                                                    <label class="form-label small mb-1" for="inventario-cantidad-{{ $producto['Product_ID'] }}">Cantidad</label>
                                                    <input class="form-control form-control-sm inventario-cantidad"
                                                           id="inventario-cantidad-{{ $producto['Product_ID'] }}"
                                                           type="number" min="1" max="50" step="1" value="1"
                                                           data-cantidad-producto="{{ $producto['Product_ID'] }}"
                                                           required disabled>
                                                </div>
                                                <div class="col-8 col-md-5">
                                                    <label class="form-label small mb-1" for="inventario-estado-{{ $producto['Product_ID'] }}">Estado</label>
                                                    <select class="form-select form-select-sm inventario-estado"
                                                            id="inventario-estado-{{ $producto['Product_ID'] }}"
                                                            required disabled>
                                                        <option value="">Seleccione un estado</option>
                                                        <option value="Buen estado">Buen estado</option>
                                                        <option value="Mal estado">Mal estado</option>
                                                    </select>
                                                </div>
                                                <div class="col-12">
                                                    <label class="form-label small mb-1" for="inventario-descripcion-{{ $producto['Product_ID'] }}">Descripción (marca, modelo, observaciones)</label>
                                                    <textarea class="form-control form-control-sm inventario-description"
                                                              id="inventario-descripcion-{{ $producto['Product_ID'] }}"
                                                              rows="2" maxlength="1000"
                                                              placeholder="Marca, modelo, observaciones"
                                                              disabled></textarea>
                                                    <small class="d-block text-end text-muted inventario-description-contador">0/1000</small>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                @endforeach
                            </div>
                        </details>
                        @empty
                        <p class="text-muted">No hay productos disponibles en el catálogo.</p>
                        @endforelse
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
                        <button id="inventario-guardar" type="submit" class="btn btn-success">Guardar</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <!-- MODAL CONSULTA DE AMBIENTE -->
    <div class="modal fade" id="qrEnvironmentModal" tabindex="-1" aria-labelledby="qrEnvironmentModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="qrEnvironmentModalLabel">Consulta especifica</h2>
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
    <!--MODAL REGISTRO DE AMBIENTE-->
    <div class="modal fade" id="environmentModal" tabindex="-1" aria-labelledby="environmentModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="environmentModalLabel">Registro de Ambientes</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <form method="POST" action="{{ route('registrar_ambiente') }}" id="environment-form">
                    @csrf
                    <div class="modal-body">
                    <div id="environment-alert" class="alert d-none" role="alert" aria-live="polite"></div>
                    <div class="mb-3">
                        <label for="environment-number" class="form-label">Número de ambiente</label>
                        <input id="environment-number" name="numero_ambiente" type="number" class="form-control" min="1" max="99" step="1" required>
                    </div>
                    <div class="mb-3">
                        <label for="environment-capacity" class="form-label">Capacidad</label>
                        <input id="environment-capacity" name="capacidad" type="number" class="form-control" min="1" step="1" required>
                    </div>
                    <div>
                        <label for="environment-description" class="form-label">Descripción</label>
                        <textarea id="environment-description" name="observaciones" class="form-control" rows="3" maxlength="500"></textarea>
                    </div>
                    </div>
                    <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-success">Guardar Ambiente</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<!-- MODAL CODIGO QR AMBIENTE -->
    <div class="modal fade" id="qrViewModal" tabindex="-1" aria-labelledby="qrViewModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="qrViewModalLabel">Código QR del ambiente</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body text-center">
                    <div id="qr-code" class="d-flex justify-content-center mb-3" aria-label="Código QR"></div>
                    <p id="qr-name" class="fw-semibold mb-1"></p>
                    <p id="qr-value" class="small text-muted text-break mb-0"></p>
                </div>
                <div class="modal-footer">
                    <button type="button" id="qr-descargar" class="btn btn-success btn-sm">
                        <i class="bi bi-download me-1"></i>Descargar QR
                    </button>
                </div>
            </div>
        </div>
    </div>
    <!-- MODAL ELIMINAR AMBIENTE -->

    <div class="modal fade" id="confirmarEliminacionAmbienteModal" tabindex="-1" aria-labelledby="confirmarEliminacionAmbienteLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="confirmarEliminacionAmbienteLabel">Eliminar ambiente</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">¿Desea eliminar este ambiente y su código QR?</div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-danger" id="confirmarEliminacionAmbiente"><i class="bi bi-trash me-1"></i>Eliminar</button>
                </div>
            </div>
        </div>
    </div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"
    integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>
    <!--MODAL CIERRE DE SESION-->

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