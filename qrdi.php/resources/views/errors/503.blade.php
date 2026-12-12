<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Error 503 - Mantenimiento</title>
    <link rel="icon" type="image/jpeg" href="{{ asset('img/QRDI.jpg') }}">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" 
    integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">    
    <link rel="stylesheet" href="{{ asset('css/errores.css') }}">
    <link rel="stylesheet" href="{{ asset('css/marca_de_agua.css') }}">
    <script src="{{ asset('js/common/loading.js') }}" defer></script>
</head>
<body class="error_503 d-flex flex-column justify-content-center align-items-center min-vh-100 p-3 m-0">

    <div class="error-card text-center p-4 p-md-5 my-auto">
        <h1>Error</h1>
        <img src="{{ asset('img/error_503.png') }}" alt="Mantenimiento" class="error503 img-fluid">
        <h2>Estamos en mantenimiento</h2>
        <p>En este momento estamos trabajando para mejorar su experiencia. Por favor, vuelva a intentarlo más tarde.</p>
        
        <br>
        <a href="#" class="btn-custom btn">Reintentar</a>
    </div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>    
</body>
</html>