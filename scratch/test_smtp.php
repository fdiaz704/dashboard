<?php
// scratch/test_smtp.php
require_once __DIR__ . '/../includes/email_sender.php';
require_once __DIR__ . '/../config/email.php';

// Forzar modo debug
class TestEmailSender extends EmailSender {
    public function __construct() {
        parent::__construct();
        // Accedemos a la propiedad privada mailer via Reflection o simplemente re-configuramos uno nuevo para el test
    }
    
    public function testConnection($to) {
        $mail = new PHPMailer\PHPMailer\PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host       = 'smtp.gmail.com'; 
            $mail->SMTPAuth   = true;
            $mail->Username   = EmailConfig::USERNAME;
            $mail->Password   = EmailConfig::PASSWORD;
            $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS; 
            $mail->Port       = 587;
            $mail->SMTPDebug  = 2; // Output detallado
            $mail->Debugoutput = 'echo';

            $mail->setFrom(EmailConfig::USERNAME, 'Test Dashboard');
            $mail->addAddress($to);
            $mail->Subject = 'Test SMTP Connectivity';
            $mail->Body    = 'Si recibes este correo, la configuración SMTP funciona correctamente.';

            echo "Intentando enviar correo a $to...\n";
            $res = $mail->send();
            echo "\n¡Éxito! El correo ha sido enviado.\n";
            return $res;
        } catch (Exception $e) {
            echo "\nError al enviar: " . $mail->ErrorInfo . "\n";
            return false;
        }
    }
}

$tester = new TestEmailSender();
// Usamos el mismo email de la config para el test
$tester->testConnection(EmailConfig::USERNAME);
