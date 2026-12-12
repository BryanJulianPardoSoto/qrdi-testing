<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Preguntas Frecuentes</title>
    <link rel="icon" type="image/jpeg" href="{{ asset('img/QRDI.jpg') }}">
    <link rel="stylesheet" href="{{ asset('css/preguntas_styles.css') }}">
    <link rel="stylesheet" href="{{ asset('css/watermark.css') }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <script src="{{ asset('js/common/loading.js') }}" defer></script>
</head>
<body>
    <main class="faq-page">
        <nav class="faq-nav" aria-label="Navegación principal">
            @php
                $volver = session()->has('user_id')
                    ? (session('user_role') == 5 ? '/instructor' : '/admin_dashboard')
                    : '/';
            @endphp
            <a class="text-link" href="{{ url($volver) }}">            
                <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
                Volver
            </a>
            <a class="support-button" href="{{ url('/soporte') }}">
                <i class="fa-solid fa-headset" aria-hidden="true"></i>
                Soporte
            </a>
        </nav>

        <section class="faq-layout">
            <header class="faq-intro">  
                <img src="{{ asset('img/qrdi.png') }}" alt="Estudiantes del SENA" class="faq-image" title="Estudiantes del SENA">
                <p class="eyebrow">Centro de ayuda QRDI</p>
                <h1>Preguntas Frecuentes</h1>
                <p class="intro-copy">Encuentre orientación sobre su cuenta, el acceso al sistema y la gestión de sus datos.</p>
            </header>

            <section class="faq-list" aria-labelledby="faq-title">
                <div class="section-heading">
                    <p class="eyebrow">¿Algo no le queda claro o alguna duda?</p>
                    <h2 id="faq-title">Consulte si su duda ya la resolvimos aquí.</h2>
                </div>

                <details class="faq-item" open>
                    <summary><span>¿Qué tipos de correo puedo ingresar?</span><i class="fa-solid fa-plus" aria-hidden="true"></i></summary>
                    <p>Utiliza un correo electrónico válido y activo. Lo necesitarás para identificarte y recibir información importante del sistema.
                    generalmente, se recomienda usar un correo institucional o personal que revises con frecuencia.</p>
                </details>
                <details class="faq-item">
                    <summary><span>¿Olvidé mi contraseña, qué hago?</span><i class="fa-solid fa-plus" aria-hidden="true"></i></summary>
                    <p>Comuníquese con el equipo de soporte desde el formulario de soporte para solicitar ayuda con la recuperación de su acceso.
                        recuerde proporcionar su correo electrónico registrado para agilizar el proceso de verificación y recuperación de su cuenta.</p>
                    
                </details>
                <details class="faq-item">
                    <summary><span>¿Cómo ingreso como administrador?</span><i class="fa-solid fa-plus" aria-hidden="true"></i></summary>
                    <p>El acceso de administrador depende de los permisos asignados a su cuenta. Si necesita habilitarlo, 
                        solicita autorización al equipo encargado. no olvides que esos roles son exclusivamente para personal autorizado.</p>
                </details>
                <details class="faq-item">
                    <summary><span>¿Cómo cambio mis datos de usuario?</span><i class="fa-solid fa-plus" aria-hidden="true"></i></summary>
                    <p>Inicie sesión y diríjase a la sección de perfil o configuración para actualizar
                    la información disponible de su cuenta.</p>
                </details>
                <details class="faq-item">
                    <summary><span>¿Cómo cambio mi contraseña?</span><i class="fa-solid fa-plus" aria-hidden="true"></i></summary>
                    <p>Desde su perfil, selecciona la opción para cambiar la contraseña y
                        crea una nueva que combine letras, números y caracteres seguros. recuerda que debe tener al menos 8 caracteres, una mayúscula, una minúscula y un número.</p>
                </details>
                <details class="faq-item">
                    <summary><span>¿Por qué no puedo cambiar el ambiente?</span><i class="fa-solid fa-plus" aria-hidden="true"></i></summary>
                    <p>El cambio de ambiente puede depender de su rol y permisos. 
                        Si la opción no aparece, contacte a soporte para revisar su configuración e intentar resolver el problema lo antes posible.</p>
                </details>
            </section>
        </section>
    </main>
</body>
</html>