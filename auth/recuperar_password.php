<?php
// auth/recuperar_password.php
if (file_exists(__DIR__ . '/../includes/security_headers.php')) {
    require_once __DIR__ . '/../includes/security_headers.php';
}
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/config.php';

if (verificarSesionActiva()) {
    header("Location: " . BASE_URL . DASHBOARD_URL);
    exit();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recuperar Contraseña</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.4.0/css/all.min.css" rel="stylesheet">
    <link href="../assets/css/login.css" rel="stylesheet">
</head>
<body>
    <div class="container-fluid d-flex align-items-center justify-content-center" style="min-height: 100vh;">
        <div class="login-card">
            <div class="logo-header">
                <i class="fas fa-key"></i>
            </div>
            <h1 class="login-title">Recuperar Contraseña</h1>
            <p class="login-subtitle">Ingresa tu email y te enviaremos un enlace</p>
            
            <div id="alert-container"></div>
            
            <form id="form-recuperar" method="POST" action="">
                <input type="hidden" id="csrf_token" value="<?php echo generarTokenCSRF(); ?>">
                
                <div class="form-group mb-4">
                    <label class="form-label" for="email">Correo Electrónico</label>
                    <div class="input-container">
                        <i class="fas fa-envelope input-icon"></i>
                        <input type="email" id="email" class="form-control" required autofocus>
                    </div>
                </div>
                
                <button type="submit" id="btn-enviar" class="btn-submit mb-3">
                    <i class="fas fa-paper-plane me-2" id="btn-icon"></i><span id="btn-text">Enviar enlace</span>
                </button>
                
                <div class="text-center">
                    <a href="login.php" class="primary-link link-small"><i class="fas fa-arrow-left me-1"></i> Volver a login</a>
                </div>
            </form>
        </div>
    </div>
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script>
    $(document).ready(function() {
        $('#form-recuperar').on('submit', function(e) {
            e.preventDefault();
            const email = $('#email').val().trim();
            const csrf = $('#csrf_token').val();
            
            if (!email) return;
            
            const btn = $('#btn-enviar');
            const btnText = $('#btn-text');
            const btnIcon = $('#btn-icon');
            
            $.ajax({
                url: '../ajax/auth/solicitar_recuperacion.php',
                method: 'POST',
                data: { email: email, csrf_token: csrf },
                dataType: 'json',
                beforeSend: function() {
                    btn.prop('disabled', true).addClass('loading');
                    btnIcon.removeClass('fa-paper-plane').addClass('spinner');
                    btnText.text('Enviando...');
                    $('#alert-container').html('<div class="alert-custom alert-info"><i class="fas fa-info-circle"></i> Procesando solicitud...</div>');
                },
                success: function(response) {
                    $('#alert-container').html('<div class="alert-custom alert-success"><i class="fas fa-check-circle"></i> ' + response.mensaje + '</div>');
                    btn.prop('disabled', false).removeClass('loading');
                    btnIcon.removeClass('spinner').addClass('fa-paper-plane');
                    btnText.text('Enviar enlace');
                    $('#email').val('');
                },
                error: function() {
                    $('#alert-container').html('<div class="alert-custom alert-error"><i class="fas fa-wifi"></i> Error de red</div>');
                    btn.prop('disabled', false).removeClass('loading');
                    btnIcon.removeClass('spinner').addClass('fa-paper-plane');
                    btnText.text('Enviar enlace');
                }
            });
        });
    });
    </script>
</body>
</html>
