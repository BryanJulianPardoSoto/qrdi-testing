<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Soporte</title>
    <link rel="icon" type="image/jpeg" href="{{ asset('img/QRDI.jpg') }}">
    <link rel="stylesheet" href="{{ asset('css/soporte_styles.css') }}">
    <link rel="stylesheet" href="{{ asset('css/marca_de_agua.css') }}">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <script src="{{ asset('js/common/loading.js') }}" defer></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="{{ asset('js/soporte/soporte.js') }}" defer></script>
</head>
<body>

    <div class="left-panel">
        <div class="top-header">
            <img src="{{ asset('img/QRDI.jpg') }}" alt="Logo QRDI" class="logo-img">
            <span class="logo-text">QRDI</span>
        </div>
        
    <!-- Formulario Soporte -->


        <div class="welcome-text">
        <h1 style="font-weight: bold;font-size: 50px;">Soporte de QRDI</h1>
            <p>Si necesita ayuda, por favor complete el siguiente formulario y nuestro equipo de soporte se pondrá en contacto con usted.</p>
        </div>
        <div class="social-links" aria-label="Redes sociales">
            <p>Contactate con nosotros</p>
            <div class="contact-methods">
                <span>Via:</span>
                <a href="https://wa.me/" target="_blank" rel="noopener noreferrer" aria-label="WhatsApp" title="WhatsApp">
                    <i class="fa-brands fa-whatsapp" aria-hidden="true"></i>
                </a>
                <a href="https://mail.google.com/mail" target="_blank" rel="noopener noreferrer" aria-label="Email" title="Correo electrónico">
                    <i class="fa-brands fa-google" aria-hidden="true"></i>
                </a>
            </div>
        </div>

        <footer class="footer">
            <p>2026 IdentiQR Dev Services. All rights reserved. Version 3.0.0</p>
        </footer>
    </div>
    <div class="right-panel">
        <nav>
            @php
                $volver = session()->has('user_id')
                    ? (session('user_role') == 5 ? '/instructor' : '/admin_dashboard')
                    : '/';
            @endphp
            <a class="support-button" href="{{ url($volver) }}">
                            <i class="fa-solid fa-arrow-left"></i> Volver
                        </a>
            <a class="questions-button" href="{{ url('/preguntas') }}">
                            <i class="fa-solid fa-question"></i> Preguntas frecuentes
                        </a>
        </nav>

        <div class="support-form-container">
            <div id="registroAlerta" class="alert d-none" role="alert"></div>
            <form class="registro-form" action="{{ route('soporte_ambiente') }}" method="POST" id="formulario_soporte">
                        @csrf
                        <div class="title">
                        <h2>Registre su novedad</h2>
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
                                <textarea id="Observaciones_registro" name="observaciones" placeholder="Ingrese sus observaciones aquí..." rows="3" required minlength="10" maxlength="2000"></textarea>
                            </div>
                            <small id="observaciones_error" class="validation-message" aria-live="polite"></small>
                        </div>
                        <div class="checkbox-field">
                            <input type="checkbox" id="terminos_registro" name="terminos" required>
                            <label for="terminos_registro">¿Acepto los Términos y Condiciones?</label>
                            <small id="terminos_error" class="validation-message" aria-live="polite"></small>
                        </div>
<button type="submit" class="btn btn-outline-success">
    <i class="fa-solid fa-paper-plane me-1" aria-hidden="true"></i> Enviar
</button>
            </form>
        </div>
    </div>
</body>
</html>