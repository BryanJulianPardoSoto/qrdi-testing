{{-- Vista del login antiguo en PHP (ya no se usa). El login lo sirve Java (Spring Boot).
     Ojo: route('iniciar_sesion') ya no existe; si se vuelve a renderizar, descomentar las rutas en routes/web.php. --}}
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ingreso</title>
    <link rel="icon" type="image/jpeg" href="{{ asset('img/QRDI.jpg') }}">
    <link rel="stylesheet" href="{{ asset('css/ingreso_style.css') }}">
    <link rel="stylesheet" href="{{ asset('css/marca_de_agua.css') }}">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <script src="{{ asset('js/common/loading.js') }}" defer></script>
    <script src="{{ asset('js/common/password.js') }}" defer></script>
    <script src="{{ asset('js/login/login.js') }}" defer></script>
</head>
<body>
    <div class="left-panel">
        <div class="top-header">
            <img src="{{ asset('img/QRDI.jpg') }}" alt="Logo QRDI" class="logo-img">
           <a href="{{ url('/') }}" class="logo-link">
                <span class="logo-text">QRDI</span> <style>
                    .logo-link {
                        text-decoration: none;
                        color: inherit;
                    }
                </style>
            </a>
        </div>

        <div class="welcome-text">
            <h1 style="font-weight: bold;font-size: 50px;">Bienvenido a QRDI</h1>
            <p>QRDI es un sistema de información propuesto para el registro de instructores y gestión de inventarios dentro del SENA C.S.F.</p>
        </div>

        <footer class="footer">
            
            <b>
            <p>Pagina oficial del SENA: <a href="https://www.sena.edu.co/" target="_blank">Pagina web</a></p>
            <P>Blog oficial del Centro de Servicios Financieros: <a href="https://serviciosfinancierosena.blogspot.com/" target="_blank">Blog</a></P>
           
            <p> Sede principal:
                <br>
                <a href="https://maps.app.goo.gl/o37n5xYTMUUqRgNA7" target="_blank">Calle 13 # 37-00, Bogotá, Colombia</a>
                <i class="fa-solid fa-location-dot"></i>
            </p>
            <br>


             </b>
            <p> © 2026 IdentiQR Dev Services. © All rights reserved. Version 1.1.2</p>
        </footer>
    </div>
    <div class="right-panel">
        <nav>
            <a class="support-button" href="{{ url('/soporte') }}">
                <i class="fa-solid fa-headset" aria-hidden="true"></i>
                <span>Soporte</span>
            </a>
            <a class="questions-button" href="{{ url('/preguntas') }}">
                <i class="fa-solid fa-question"></i>
                <span>Preguntas frecuentes</span>
            </a>
        </nav>

        <div class="flip-card">
            <div class="flip-card__inner">
                <div class="flip-card__front">
                    <div class="title">
                        <h2>Iniciar Sesión</h2>
                    </div>
                    <div id="login-alert" class="alert d-none" role="alert" aria-live="polite"></div>
                    <form action="{{ route('iniciar_sesion') }}" method="POST" id="formulario_inicio">
                        @csrf
                        <div class="input-field">
                            <label for="correo_login">Correo:</label>
                            <div class="input-icon">
                                <i class="fa-solid fa-envelope"></i>
                                <input id="correo_login" type="email" name="correo" placeholder="example@email.com" required>
                            </div>
                            <small id="correo_login_error" class="validation-message" aria-live="polite"></small>
                        </div>

                        <div class="input-field">
                            <label for="password_login">Contraseña:</label>
                            <div class="group">
                                <svg stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg" class="icon">
                                    <path d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z" stroke-linejoin="round" stroke-linecap="round"></path>
                                </svg>
                                <input class="input" id="password_login" type="password" name="contraseña" placeholder="Contraseña" required title="Debe tener al menos 8 caracteres, una mayúscula, una minúscula y un número">
                                <button class="toggle-password" type="button" data-password-target="password_login" aria-label="Mostrar contraseña" title="Mostrar contraseña">
                                    <i class="fa-solid fa-eye" aria-hidden="true"></i>
                                </button>
                            </div>
                            <small id="password_login_error" class="validation-message" aria-live="polite"></small>
                        </div>

                        <div class="input-field d-none" id="rol_login_container">
                            <label for="rol_login">Seleccione el rol con el que desea ingresar:</label>
                            <div class="input-icon">
                                <i class="fa-solid fa-user-tag"></i>
                                <select class="form-select" id="rol_login" name="rol_id"></select>
                            </div>
                            <small id="rol_login_error" class="validation-message" aria-live="polite"></small>
                        </div>

                       <div class="checkbox-field">
                            <input type="checkbox" id="terminos_registro" name="terminos" required>
                            <label for="terminos_registro">¿Acepto los Términos y Condiciones?</label>
                            <small id="terminos_error" class="validation-message" aria-live="polite"></small>
                        </div>

                        <button type="button" class="forgot-password" id="openResetModal">
                            ¿Olvidó su contraseña?
                        </button>


                        <button class="flip-card__btn" type="submit">Ingresar</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="loading-screen" id="pantallaCarga" role="status" aria-live="polite" aria-label="Cargando panel" hidden>
        <div class="loading-spinner" aria-hidden="true"></div>
        <p>Preparando su panel...</p>
    </div>

    <div class="modal-overlay" id="resetModal" role="dialog" aria-modal="true" aria-labelledby="resetModalTitle" hidden>
        <div class="reset-modal">
            <button class="modal-close" type="button" id="closeResetModal" aria-label="Cerrar ventana">
                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
            </button>
            <div class="modal-icon" aria-hidden="true">
                <i class="fa-solid fa-key"></i>
            </div>
            <h2 id="resetModalTitle">Recupere su contraseña</h2>
            <p class="modal-description">Ingrese el correo asociado a su cuenta y le indicaremos cómo recuperar el acceso.</p>

            <form id="resetPasswordForm">
                <label for="resetEmail">Correo electrónico</label>
                <div class="modal-input">
                    <i class="fa-solid fa-envelope" aria-hidden="true"></i>
                    <input id="resetEmail" type="email" placeholder="example@email.com" required>
                </div>
                <p class="modal-status" id="resetStatus" role="status" aria-live="polite"></p>
                <button class="flip-card__btn modal-submit" type="submit">
                    <i class="fa-solid fa-paper-plane" aria-hidden="true"></i>
                    Solicitar recuperación
                </button>
            </form>
        </div>
    </div>

    <aside class="cookie-banner" id="cookieBanner" aria-labelledby="cookieTitle" hidden>
        <div class="cookie-icon" aria-hidden="true">
            <i class="fa-solid fa-cookie-bite"></i>
        </div>
        <div class="cookie-content">
            <h2 id="cookieTitle">Usamos cookies</h2>
            <p>Utilizamos cookies necesarias para que QRDI funcione correctamente. Puede aceptar o rechazar las cookies opcionales.</p>
            <a href="{{ url('/preguntas') }}">Conoce más</a>
        </div>
        <div class="cookie-actions">
            <button type="button" class="cookie-reject" id="rejectCookies">Rechazar</button>
            <button type="button" class="cookie-accept" id="acceptCookies">Aceptar</button>
        </div>
    </aside>

</body>
</html>