package qrdi.java.models;

import java.io.IOException;
import java.io.InputStream;
import java.sql.Connection;
import java.sql.DriverManager;
import java.sql.PreparedStatement;
import java.sql.ResultSet;
import java.sql.SQLException;
import java.util.Properties;
import jakarta.activation.DataHandler;
import jakarta.mail.Authenticator;
import jakarta.mail.Message;
import jakarta.mail.MessagingException;
import jakarta.mail.PasswordAuthentication;
import jakarta.mail.Session;
import jakarta.mail.Transport;
import jakarta.mail.internet.InternetAddress;
import jakarta.mail.internet.MimeBodyPart;
import jakarta.mail.internet.MimeMessage;
import jakarta.mail.internet.MimeMultipart;
import jakarta.mail.util.ByteArrayDataSource;

public class CorreosModel {

    // Atributos privados para el servicio de correo de recuperar contraseña:

    private String correoUsuarioRecuperarContraseña;
    private String url;
    private String usuarioBd;
    private String claveBd;

    // Metodo de inicialización:

    public void inicializarUsuario(String correo){

        correoUsuarioRecuperarContraseña = correo;

    }

    public void configurarConexion(String url, String usuarioBd, String claveBd) {

        this.url = url;
        this.usuarioBd = usuarioBd;
        this.claveBd = claveBd;

    }

    // Abre una conexión nueva a la base de datos.

    private Connection conectar() throws SQLException {

        return DriverManager.getConnection(url, usuarioBd, claveBd);

    }


    // Metodo de busqueda de usurio:

    public Boolean validarCorreoRecuperarContraseña(){

        if(correoUsuarioRecuperarContraseña == null || correoUsuarioRecuperarContraseña.isBlank()){

            return false;
        }

        return true;

    }

    // Los procedimientos devuelven los datos que el controlador necesita para
    // enviar el código y continuar el proceso de recuperación.

    public String[] CorrreoSolicitado() throws SQLException {
        try (Connection conexion = conectar();
             PreparedStatement buscar = conexion.prepareStatement("CALL RECOVER_PASSWORD_SEARCH_USER(?)")) {
            buscar.setString(1, correoUsuarioRecuperarContraseña);
            try (ResultSet datos = buscar.executeQuery()) {
                if (!datos.next()) {
                    return null;
                }
                return new String[] {
                    datos.getString("User_ID"),
                    datos.getString("Email_Address"),
                    datos.getString("User_Name")
                };
            }
        }
    }

    public void insertarToken(int userId, String codigo) throws SQLException {
        try (Connection conexion = conectar();
             PreparedStatement sentencia = conexion.prepareStatement(
                     "CALL INSERTAR_TOKEN(?, ?, DATE_ADD(NOW(), INTERVAL 5 MINUTE))")) {
            sentencia.setInt(1, userId);
            sentencia.setString(2, codigo);
            sentencia.execute();
        }
    }

    public boolean verificarCodigo(String correo, String codigo, String token) throws SQLException {
        try (Connection conexion = conectar();
             PreparedStatement sentencia = conexion.prepareStatement("CALL VERIFICAR_CODIGO(?, ?, ?)")) {
            sentencia.setString(1, correo);
            sentencia.setString(2, codigo);
            sentencia.setString(3, token);
            try (ResultSet datos = sentencia.executeQuery()) {
                if (!datos.next()) {
                    throw new SQLException("VERIFICAR_CODIGO no devolvió un resultado.");
                }
                return datos.getInt("resultado") == 1;
            }
        }
    }

    public boolean actualizarContrasena(String token, String hash) throws SQLException {
        try (Connection conexion = conectar();
             PreparedStatement sentencia = conexion.prepareStatement("CALL ACTUALIZAR_CONTRASENA(?, ?)")) {
            sentencia.setString(1, token);
            sentencia.setString(2, hash);
            try (ResultSet datos = sentencia.executeQuery()) {
                if (!datos.next()) {
                    throw new SQLException("ACTUALIZAR_CONTRASENA no devolvió un resultado.");
                }
                return datos.getInt("resultado") == 1;
            }
        }
    }

    public String EnviarCorreo(String destinatario, String nombre, String codigo) {

        String remitente = System.getenv("QRDI_MAIL_USERNAME");
        String password = System.getenv("QRDI_MAIL_PASSWORD");
        if (remitente == null || remitente.isBlank() || password == null || password.isBlank()) {
            throw new IllegalStateException(
                    "Configure variables de entorno de identificación.");
        }
        if (destinatario == null || destinatario.isBlank()) {
            throw new IllegalArgumentException("El correo destinatario es obligatorio.");
        }

        Properties props = new Properties();
        props.put("mail.smtp.host", "smtp.gmail.com");
        props.put("mail.smtp.port", "587");
        props.put("mail.smtp.auth", "true");
        props.put("mail.smtp.starttls.enable", "true");

        // Crear Sesión SMTP con autenticación

        Session session = Session.getInstance(props, new Authenticator() {
            @Override
            protected PasswordAuthentication getPasswordAuthentication() {
                return new PasswordAuthentication(remitente, password);
            }
        });

        try {
            Message message = new MimeMessage(session);
            message.setFrom(new InternetAddress(remitente));

            message.setRecipients(
                    Message.RecipientType.TO,
                    InternetAddress.parse(destinatario));

            message.setSubject("QRDI Recuperación de Contraseña");
            String html = """
<!DOCTYPE html>
<html lang="es" xmlns:th="http://www.thymeleaf.org">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="light">
    <title>Recuperación de contraseña | QRDI</title>
    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 32px 16px;
            background: #f2f5f2;
            color: #23332d;
            font-family: Arial, Helvetica, sans-serif;
        }

        .email-card {
            width: 100%;
            max-width: 560px;
            margin: 0 auto;
            overflow: hidden;
            border: 1px solid #e1e9e1;
            border-radius: 16px;
            background: #ffffff;
            box-shadow: 0 12px 32px rgba(24, 50, 43, 0.08);
        }

        .email-header {
            padding: 28px 32px;
            border-bottom: 1px solid #edf1ed;
            text-align: center;
        }

        .logo {
            display: block;
            width: 68px;
            height: 68px;
            margin: 0 auto 12px;
            border-radius: 14px;
            object-fit: cover;
        }

        .brand {
            margin: 0;
            color: #2b7e1f;
            font-size: 22px;
            font-weight: 700;
            letter-spacing: 1px;
        }

        .team-image {
            display: block;
            width: 150px;
            max-width: 100%;
            height: auto;
            margin: 20px auto 0;
            border-radius: 12px;
        }

        .email-content {
            padding: 32px;
        }

        h1 {
            margin: 0 0 16px;
            color: #18322b;
            font-size: 24px;
            line-height: 1.3;
        }

        p {
            margin: 0 0 16px;
            color: #586760;
            font-size: 15px;
            line-height: 1.65;
        }

        .code-label {
            margin: 24px 0 10px;
            color: #586760;
            font-size: 13px;
            font-weight: 700;
            letter-spacing: 0.5px;
            text-align: center;
            text-transform: uppercase;
        }

        .verification-code {
            margin: 0 0 24px;
            padding: 18px 12px;
            border: 1px dashed #9bc594;
            border-radius: 12px;
            background: #f3f8f1;
            color: #226318;
            font-size: 32px;
            font-weight: 700;
            letter-spacing: 8px;
            text-align: center;
            overflow-wrap: anywhere;
        }

        .security-note {
            padding: 14px 16px;
            border-left: 3px solid #83b878;
            border-radius: 4px;
            background: #f6f8f6;
            font-size: 13px;
        }

        .email-footer {
            padding: 18px 32px;
            border-top: 1px solid #edf1ed;
            color: #78847e;
            font-size: 12px;
            line-height: 1.5;
            text-align: center;
        }

        .email-footer p {
            margin: 0;
            color: inherit;
            font-size: inherit;
        }

        @media (max-width: 480px) {
            body {
                padding: 16px 10px;
            }

            .email-header,
            .email-content {
                padding: 24px 20px;
            }

            .email-footer {
                padding: 16px 20px;
            }

            h1 {
                font-size: 21px;
            }

            .verification-code {
                font-size: 27px;
                letter-spacing: 5px;
            }
        }
    </style>
</head>
<body>
    <main class="email-card">
        <header class="email-header">
            <img class="logo"
                 src="cid:qrdiLogo"
                 alt="Logo de QRDI"
                 width="68"
                 height="68">
            <p class="brand">QRDI</p>
            <img class="team-image"
                 src="cid:qrdiTeamImage"
                 alt="Equipo QRDI"
                 width="150"
                 style="display:block;width:150px;max-width:100%;height:auto;margin:20px auto 0;border-radius:12px;">
        </header>

        <section class="email-content">
            <h1>Recupere el acceso a su cuenta</h1>
            <p>Hola, <strong>{{nombre}}</strong>.</p>
            <p>Use este código para continuar con el restablecimiento de su contraseña:</p>

            <p class="code-label">Código de verificación</p>
            <p class="verification-code">{{codigo}}</p>

            <p class="security-note">
                El código vence en 5 minutos. Si no solicitó este cambio, ignore este mensaje
                y no compartas el código con nadie.
            </p>
        </section>

        <footer class="email-footer">
            <p>Mensaje automático de QRDI. Por favor, no responda a este correo.</p>
        </footer>
    </main>
</body>
</html>
                    """;
            html = html.replace("{{codigo}}", escaparHtml(codigo))
                    .replace("{{nombre}}", escaparHtml(nombre));

            byte[] logo;
            try (InputStream imageStream = getClass().getResourceAsStream("/static/img/QRDI.jpg")) {
                if (imageStream == null) {
                    throw new IllegalStateException("No se encontró el logo QRDI en los recursos de la aplicación.");
                }

                logo = imageStream.readAllBytes();
            } catch (IOException exception) {
                throw new IllegalStateException("No se pudo leer el logo QRDI.", exception);
                
            }

            byte[] teamImage;
            try (InputStream imageStream = getClass().getResourceAsStream("/static/img/qrdi.png")) {
                if (imageStream == null) {
                    throw new IllegalStateException("No se encontró la imagen qrdi.png en los recursos de la aplicación.");
                }

                teamImage = imageStream.readAllBytes();
            } catch (IOException exception) {
                throw new IllegalStateException("No se pudo leer la imagen qrdi.png.", exception);
            }

            MimeBodyPart htmlPart = new MimeBodyPart();
            htmlPart.setContent(html, "text/html; charset=UTF-8");

            MimeBodyPart logoPart = new MimeBodyPart();
            logoPart.setDataHandler(new DataHandler(new ByteArrayDataSource(logo, "image/jpeg")));
            logoPart.setHeader("Content-ID", "<qrdiLogo>");
            logoPart.setDisposition(MimeBodyPart.INLINE);
            logoPart.setFileName("QRDI.jpg");

            MimeBodyPart teamImagePart = new MimeBodyPart();
            teamImagePart.setDataHandler(new DataHandler(new ByteArrayDataSource(teamImage, "image/png")));
            teamImagePart.setHeader("Content-ID", "<qrdiTeamImage>");
            teamImagePart.setDisposition(MimeBodyPart.INLINE);
            teamImagePart.setFileName("qrdi.png");

            MimeMultipart multipart = new MimeMultipart("related");
            multipart.addBodyPart(htmlPart);
            multipart.addBodyPart(logoPart);
            multipart.addBodyPart(teamImagePart);
            message.setContent(multipart);

            Transport.send(message);
            return "Correo enviado exitosamente.";

        } catch (MessagingException e) {
            throw new IllegalStateException("Falló el envío del correo por SMTP.", e);
        }
    }

    private String escaparHtml(String valor) {
        return valor.replace("&", "&amp;").replace("<", "&lt;")
                .replace(">", "&gt;").replace("\"", "&quot;").replace("'", "&#39;");
    }
}


    
    
