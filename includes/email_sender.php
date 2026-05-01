<?php
// includes/email_sender.php

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../config/email.php';
require_once __DIR__ . '/../config/config.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

class EmailSender {
    private $mailer;
    private $errores = [];

    public function __construct() {
        EmailConfig::validate();
        
        $this->mailer = new PHPMailer(true);
        try {
            // Configuración del servidor SMTP
            $this->mailer->isSMTP();
            $this->mailer->Host       = 'smtp.buzondecorreo.com';
            $this->mailer->SMTPAuth   = true;
            $this->mailer->Username   = EmailConfig::USERNAME;
            $this->mailer->Password   = EmailConfig::PASSWORD;
            $this->mailer->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
            $this->mailer->Port       = 465;

            $this->mailer->setFrom(EmailConfig::FROM_EMAIL, EmailConfig::FROM_NAME);
            $this->mailer->CharSet = 'UTF-8';
            
            // Modo debug desactivado en producción
            $this->mailer->SMTPDebug = (SECURITY_NIVEL === 'bajo') ? 2 : 0;
            $this->mailer->Timeout = 10;
        } catch (Exception $e) {
            $this->errores[] = "Error al configurar PHPMailer: " . $this->mailer->ErrorInfo;
        }
    }

    public function enviarCodigoMFA($destinatario, $nombreDestinatario, $codigo) {
        try {
            $this->mailer->clearAddresses();
            $this->mailer->clearAttachments();
            $this->mailer->addAddress($destinatario, $nombreDestinatario);

            $logoPath = __DIR__ . '/../assets/biciespai 1024x500.png';
            if (file_exists($logoPath)) {
                $this->mailer->addEmbeddedImage($logoPath, 'logo_mfa', 'biciespai.png', 'base64', 'image/png');
            }
            
            $this->mailer->Subject = 'Código de verificación - aparcabicis SMAP';
            $this->mailer->isHTML(true);
            
            $this->mailer->Body = $this->plantillaCodigoMFA($nombreDestinatario, $codigo);
            // Versión de texto plano
            $this->mailer->AltBody = "Hola $nombreDestinatario,\n\nTu código de verificación es:\n\n--- $codigo ---\n\nEste código expirará en 5 minutos.\nSi no lo solicitaste, ignora este mensaje.";
            
            return $this->mailer->send();
        } catch (Exception $e) {
            $this->errores[] = "No se pudo enviar el correo de verificación. Error: {$this->mailer->ErrorInfo}";
            $this->errores[] = "Excepción: " . $e->getMessage();
            return false;
        }
    }

    private function plantillaCodigoMFA($nombre, $codigo) {
        $year = date('Y');
        $logoUrl = 'cid:logo_mfa';
        // Plantilla HTML Responsive con estilos integrados
        return <<<HTML
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Código de verificación</title>
<style>
    body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif; background-color: #f4f4f4; margin: 0; padding: 0; }
    .container { max-width: 600px; margin: 20px auto; background: #ffffff; border-radius: 8px; overflow: hidden; box-shadow: 0 4px 10px rgba(0,0,0,0.1); }
    .header { background: #ffffff; color: #333333; text-align: center; padding: 20px; }
    .logo { display: block; margin: 0 auto; max-width: 100%; height: auto; max-height: 72px; }
    .content { padding: 30px; color: #333333; line-height: 1.6; }
    .code-box { background-color: #f8f9fa; border-radius: 6px; padding: 20px; text-align: center; margin: 20px 0; }
    .code { font-size: 32px; font-family: monospace; font-weight: bold; letter-spacing: 5px; color: #1e40af; }
    .footer { background-color: #f1f1f1; color: #777777; text-align: center; padding: 15px; font-size: 12px; }
</style>
</head>
<body>
    <div class="container">
        <div class="header">
            <img class="logo" src="$logoUrl" alt="Logo">
        </div>
        <div class="content">
            <p>Hola $nombre,</p>
            <p>Hemos recibido una solicitud de acceso a tu cuenta. Usa el siguiente código de verificación:</p>
            <div class="code-box">
                <span class="code">$codigo</span>
            </div>
            <p><strong>Este código expirará en 5 minutos.</strong></p>
            <p style="font-size: 13px; color: #666;">Si no solicitaste este código, ignora este mensaje y considera cambiar tu contraseña inmediatamente.</p>
        </div>
        <div class="footer">
            <p>&copy; $year</p>
            <p>Este es un mensaje automático, por favor no responder.</p>
        </div>
    </div>
</body>
</html>
HTML;
    }

    public function enviarRecuperacionPassword($destinatario, $nombre, $token) {
        try {
            $this->mailer->clearAddresses();
            $this->mailer->addAddress($destinatario, $nombre);
            
            $this->mailer->Subject = 'Recuperación de contraseña - Dashboard Aparcabicis';
            $this->mailer->isHTML(true);
            
            $url = rtrim(BASE_URL, '/') . '/auth/restablecer_password.php?token=' . $token;
            $year = date('Y');
            
            $body = <<<HTML
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<style>
    body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif; background-color: #f4f4f4; margin: 0; padding: 0; }
    .container { max-width: 600px; margin: 20px auto; background: #ffffff; border-radius: 8px; overflow: hidden; box-shadow: 0 4px 10px rgba(0,0,0,0.1); }
    .header { background: linear-gradient(135deg, #667eea, #764ba2); color: #ffffff; text-align: center; padding: 20px; }
    .content { padding: 30px; color: #333333; line-height: 1.6; text-align: center; }
    .btn { display: inline-block; background-color: #2563eb; color: #ffffff !important; padding: 14px 28px; text-decoration: none; border-radius: 6px; font-weight: bold; margin: 20px 0; }
    .footer { background-color: #f1f1f1; color: #777777; text-align: center; padding: 15px; font-size: 12px; }
</style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h2>Dashboard Aparcabicis</h2>
        </div>
        <div class="content">
            <p>Hola $nombre,</p>
            <p>Hemos recibido una solicitud para restablecer la contraseña de tu cuenta.</p>
            <a href="$url" class="btn">Restablecer Contraseña</a>
            <p>O copia y pega este enlace en tu navegador:</p>
            <p style="font-size: 12px; word-break: break-all; color: #1e40af;">$url</p>
            <p><strong>Este enlace expirará en 1 hora.</strong></p>
        </div>
        <div class="footer">
            <p>&copy; $year Dashboard Aparcabicis</p>
        </div>
    </div>
</body>
</html>
HTML;
            $this->mailer->Body = $body;
            $this->mailer->AltBody = "Hola $nombre,\nHaz clic en el enlace para restablecer tu contraseña:\n$url\nEste enlace expira en 1 hora.";
            
            return $this->mailer->send();
        } catch (Exception $e) {
            $this->errores[] = "Error de envío en recuperación: " . $this->mailer->ErrorInfo;
            return false;
        }
    }

    public function enviarNotificacionAcceso($destinatario, $nombre, $ip, $fecha, $navegador) {
        // Implementación opcional sugerida por instrucciones
        return true;
    }

    public function validarEmail($email) {
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return false;
        }
        return true;
    }

    public function getErrores() {
        return $this->errores;
    }
}
