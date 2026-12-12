<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Error 404 - Página no encontrada</title>
    <link rel="icon" type="image/jpeg" href="{{ asset('img/QRDI.jpg') }}">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" 
    integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">    
    <link rel="stylesheet" href="{{ asset('css/errores.css') }}">
    <link rel="stylesheet" href="{{ asset('css/marca_de_agua.css') }}">
    <script src="{{ asset('js/common/loading.js') }}" defer></script>
</head>
<body class="error_404 d-flex flex-column justify-content-center align-items-center min-vh-100 p-3 m-0">

    <div class="error-card text-center p-4 p-md-5 my-auto">
        <h1>Error!!</h1>
        <img src="{{ asset('img/error_404.png') }}" alt="Error 404" class="error404 img-fluid">        
        <h2>Página no encontrada</h2>
        <p>Lo sentimos, la página que intentas solicitar no existe o ha sido movida.</p>
        
        <br>
        <a href="/" class="btn-custom btn">Volver al inicio</a>
    </div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>    
</body>
</html>