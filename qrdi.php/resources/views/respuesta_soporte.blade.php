<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>QRDI - Respuestas de soporte</title>
    <link rel="icon" type="image/jpeg" href="{{ asset('img/QRDI.jpg') }}">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" crossorigin="anonymous">
    <link rel="stylesheet" href="{{ asset('css/dashboard_styles.css') }}">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
</head>
<body class="bg-body-tertiary admin-dashboard">

    <nav class="navbar navbar-expand-lg admin-navbar fixed-top">
        <div class="container-fluid px-3">
            <a class="navbar-brand d-flex align-items-center gap-2" href="{{ url('/admin_dashboard') }}">
                <span class="brand-logo"><img src="{{ asset('img/QRDI.jpg') }}" alt="QRDI"></span>
                <span class="fw-bold">QRDI</span>
            </a>
        </div>
    </nav>

    <div class="d-flex" id="layout-wrapper">
        <main class="flex-grow-1 content-area admin-content ambientes-content px-3 px-md-4 py-4 mt-5">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1 class="admin-page-title mb-0">Respuestas de soporte</h1>
                <a href="{{ route('consultar_soportes') }}" class="btn btn-success">
                    <i class="bi bi-arrow-left me-1"></i> Volver a soporte
                </a>
            </div>

            <section class="card ambientes-table-card shadow-sm border-0">
                <div class="card-body p-0">
                    <div class="table-responsive support-table-scroll support-main-table-scroll">
                        <table class="table align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>N° Novedad</th>
                                    <th>Solicitante</th>
                                    <th>Correo</th>
                                    <th>Teléfono de contacto</th>
                                    <th>Observaciones y/o reportes</th>
                                    <th>Respuesta</th>
                                    <th>Resuelto por</th>
                                    <th>Fecha de creación</th>
                                    <th>Fecha de resolución</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($soportes as $soporte)
                                    <tr>
                                        <td>{{ $soporte->Support_ID }}</td>
                                        <td>{{ $soporte->Requester_Name ?: $soporte->User_Name }}</td>
                                        <td>{{ $soporte->User_Email }}</td>
                                        <td>{{ $soporte->User_Phone ?: 'No registrado' }}</td>
                                        <td>{{ $soporte->User_Report }}</td>
                                        <td>{{ $soporte->solution ?: 'Sin respuesta aún' }}</td>
                                        <td>{{ $soporte->Resolved_By ?: 'No registrado' }}</td>
                                        <td>{{ $soporte->Created_At ?: 'No registrado' }}</td>
                                        <td>{{ $soporte->Resolved_At ?: 'No registrado' }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="9" class="text-center py-4 text-muted">No hay soportes resueltos registrados.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>
        </main>
    </div>
</body>
</html>

