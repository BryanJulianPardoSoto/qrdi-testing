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
    <script src="{{ asset('js/soporte/admin.js') }}" defer></script>
    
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


    <!-- VISTA SOPORTE-->


        <main class="flex-grow-1 content-area admin-content ambientes-content px-3 px-md-4 py-4">
            <h1 class="admin-page-title mb-3">Soporte</h1>

            
            
    <!-- TABLA DE REPORTES CON CONSULTA ESPECIFICA -->


            <div id="supportFeedback" class="alert d-none support-feedback" role="alert" aria-live="polite"></div>

            <section class="card ambientes-table-card shadow-sm border-0" aria-labelledby="support-table-title">
                <div class="card-body p-0">
                    <div class="table-responsive support-table-scroll support-main-table-scroll">
                        <table class="table align-middle mb-0">
                            <caption id="support-table-title" class="visually-hidden">Listado de solicitudes de soporte</caption>
                            <thead>
                                <tr>
                                    <th scope="col"># Novedad</th>
                                    <th scope="col">Nombre</th>
                                    <th scope="col">Correo</th>
                                    <th scope="col">Teléfono</th>
                                    <th scope="col">Observaciones</th>
                                    <th scope="col">Estado</th>
                                    <th scope="col"><span class="visually-hidden">Detalle</span></th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($soportes->take(5) as $soporte)
                                    <tr data-support-row="{{ $soporte->Support_ID }}">
                                        <td>{{ $soporte->Support_ID }}</td>
                                        <td>{{ $soporte->User_Name }}</td>
                                        <td>{{ $soporte->User_Email }}</td>
                                        <td>{{ $soporte->User_Phone ?: 'No registrado' }}</td>
                                        <td>{{ $soporte->User_Report }}</td>
                                        <td class="text-nowrap">
                                           <span class="badge rounded-pill {{ ($soporte->Support_Status ?? 'Pendiente') === 'Resuelto' ? 'bg-success' : (($soporte->Support_Status ?? 'Pendiente') === 'En espera' ? 'bg-warning text-dark' : 'bg-danger text-white') }} support-status-badge" data-support-status-badge="{{ $soporte->Support_ID }}">{{ $soporte->Support_Status ?? 'Pendiente' }}</span>
                                        </td>
                                        <td class="text-end text-nowrap support-actions">
                                        <button type="button" class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#cambiarestadoModal"
                                            data-support-id="{{ $soporte->Support_ID }}"
                                            data-support-name="{{ $soporte->User_Name }}"
                                            data-support-email="{{ $soporte->User_Email }}"
                                            data-support-phone="{{ $soporte->User_Phone ?: 'No registrado' }}"
                                            data-support-report="{{ $soporte->User_Report }}"
                                            data-support-solution="{{ $soporte->solution ?? '' }}">
                                        <i class="bi bi-flag"></i> Ver esta solicitud
                                        </button>
                                        <button type="button" class="btn btn-danger btn-sm delete-support-button" data-support-id="{{ $soporte->Support_ID }}" data-delete-url="{{ route('soportes.eliminar', ['id' => $soporte->Support_ID]) }}">
                                            <i class="bi bi-trash me-1"></i>Eliminar
                                        </button>
                                    </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="text-center py-4 text-muted">No hay solicitudes de soporte registradas.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>

                        <a href="#consultageneralModal" class="btn btn-success align-self-end mt-3" data-bs-toggle="modal">
                                <i class="bi bi-list-ul me-1"></i>Ver todas las solicitudes
                        </a>
                         <a href="{{ route('respuesta.soporte') }}" class="btn btn-success align-self-end mt-3">
                                <i class="bi bi-journal-check"></i> Ver Las solicitudes resueltas
                        </a>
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




    <!-- Modal visual para Consulta General -->



    <div class="modal fade" id="consultageneralModal" tabindex="-1" aria-labelledby="consultageneralModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-xl">
            <div class="modal-content all-support-modal">
                <div class="modal-header support-detail-header">
                    <div>
                        <span class="support-detail-eyebrow">Mesa de ayuda</span>
                        <h2 class="modal-title" id="consultageneralModalLabel">Todas las solicitudes</h2>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body p-0">
                    <div class="table-responsive support-table-scroll all-support-table-scroll">
                        <table class="table align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>N° Novedad</th>
                                    <th>Nombre</th>
                                    <th>Correo</th>
                                    <th>Teléfono</th>
                                    <th>Observaciones</th>
                                    <th>Estado</th>
                                    <th><span class="visually-hidden">Acciones</span></th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($soportes as $soporte)
                                    <tr data-support-row="{{ $soporte->Support_ID }}">
                                        <td>{{ $soporte->Support_ID }}</td>
                                        <td>{{ $soporte->User_Name }}</td>
                                        <td>{{ $soporte->User_Email }}</td>
                                        <td>{{ $soporte->User_Phone ?: 'No registrado' }}</td>
                                        <td>{{ $soporte->User_Report }}</td>
                                        <td class="text-nowrap">
                                            <span class="badge rounded-pill {{ ($soporte->Support_Status ?? 'Pendiente') === 'Resuelto' ? 'bg-success' : (($soporte->Support_Status ?? 'Pendiente') === 'En espera' ? 'bg-warning text-dark' : 'bg-danger text-white') }} support-status-badge" data-support-status-badge="{{ $soporte->Support_ID }}">{{ $soporte->Support_Status ?? 'Pendiente' }}</span>
                                        </td>
                                        <td class="text-end text-nowrap support-actions">
                                            <button type="button" class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#cambiarestadoModal"
                                                data-support-id="{{ $soporte->Support_ID }}"
                                                data-support-name="{{ $soporte->User_Name }}"
                                                data-support-email="{{ $soporte->User_Email }}"
                                                data-support-phone="{{ $soporte->User_Phone ?: 'No registrado' }}"
                                                data-support-report="{{ $soporte->User_Report }}"
                                                data-support-solution="{{ $soporte->solution ?? '' }}">
                                                <i class="bi bi-flag"></i> Ver solicitud
                                            </button>
                                            <button type="button" class="btn btn-danger btn-sm delete-support-button" data-support-id="{{ $soporte->Support_ID }}" data-delete-url="{{ route('soportes.eliminar', ['id' => $soporte->Support_ID]) }}">
                                                <i class="bi bi-trash me-1"></i>Eliminar
                                            </button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="7" class="text-center py-4 text-muted">No hay solicitudes de soporte registradas.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>



    <!-- Modal visual para consultar detalles y resolver observaciones -->




    <div class="modal fade" id="cambiarestadoModal" tabindex="-1" aria-labelledby="cambiarestadoModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content support-detail-modal">
                <div class="modal-header support-detail-header">
                    <div>
                        <span class="support-detail-eyebrow"> Mesa de ayuda</span>
                        <h2 class="modal-title" id="cambiarestadoModalLabel">Detalle de la solicitud</h2>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <div class="support-detail-grid">
                        <div class="support-form-field">
                            <label class="support-detail-label" for="modalSupportId"><i class="bi bi-bell-fill"></i>N° Novedad</label>
                            <input id="modalSupportId" class="form-control" type="text" readonly>
                        </div>
                        <div class="support-form-field">
                            <label class="support-detail-label" for="modalSupportName"><i class="bi bi-person-fill"></i>Nombre completo</label>
                            <input id="modalSupportName" class="form-control" type="text" readonly>
                        </div>
                        <div class="support-form-field">
                            <label class="support-detail-label" for="modalSupportEmail"><i class="bi bi-envelope-fill"></i>Correo</label>
                            <input id="modalSupportEmail" class="form-control" type="email" readonly>
                        </div>
                        <div class="support-form-field">
                            <label class="support-detail-label" for="modalSupportPhone"><i class="bi bi-telephone-fill"></i>Teléfono de contacto</label>
                            <input id="modalSupportPhone" class="form-control" type="text" readonly>
                        </div>
                        <div class="support-form-field support-detail-wide">
                            <label class="support-detail-label" for="modalSupportReport"><i class="bi bi-chat-left-text-fill"></i>Observaciones y/o reportes</label>
                            <textarea id="modalSupportReport" class="form-control" rows="3" readonly></textarea>
                        </div>
                        <div class="support-form-field support-detail-wide">
                            <label class="support-detail-label" for="supportSolution"><i class="bi bi-journal-check"></i>Dictamen </label>
                            <textarea id="supportSolution" class="form-control" rows="3" placeholder="Escriba la respuesta o solución aplicada..."></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer support-detail-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cerrar</button>
                    <button type="button" id="saveSupportChanges" class="btn btn-success" data-update-url="{{ route('soportes.actualizar_estado', ['id' => '__ID__']) }}"><i class="bi bi-check2-circle me-1"></i>Resolver solicitud</button>
                </div>
            </div>
        </div>
        

    </div>

    <div class="modal fade" id="confirmarEliminacionSoporteModal" tabindex="-1" aria-labelledby="confirmarEliminacionSoporteLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="confirmarEliminacionSoporteLabel">Eliminar reporte</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">¿Seguro que desea eliminar este reporte?</div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-danger" id="confirmarEliminacionSoporte"><i class="bi bi-trash me-1"></i>Eliminar</button>
                </div>
            </div>
        </div>
    </div>
 
</body>
</html>