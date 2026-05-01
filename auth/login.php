<?php
// auth/login.php
if (file_exists(__DIR__ . '/../includes/security_headers.php')) {
    require_once __DIR__ . '/../includes/security_headers.php';
}
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/config.php';

if (verificarSesionActiva()) {
    header("Location: " . BASE_URL . DASHBOARD_URL);
    exit();
}

$msg_alert = '';
if (isset($_GET['msg'])) {
    if ($_GET['msg'] === 'logout') {
        $msg_alert = '<div class="alert-custom alert-success"><i class="fas fa-check-circle"></i> Sesión cerrada correctamente</div>';
    } elseif ($_GET['msg'] === 'timeout') {
        $msg_alert = '<div class="alert-custom alert-warning"><i class="fas fa-exclamation-triangle"></i> Sesión expirada por inactividad</div>';
    } elseif ($_GET['msg'] === 'blocked') {
        $msg_alert = '<div class="alert-custom alert-error"><i class="fas fa-ban"></i> Cuenta bloqueada temporalmente</div>';
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Dashboard Aparcabicis Login">
    <meta name="robots" content="noindex, nofollow">
    <title>Login - Dashboard Aparcabicis</title>
    
    <!-- CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.4.0/css/all.min.css" rel="stylesheet">
    <link href="../assets/css/login.css?v=<?= filemtime('../assets/css/login.css') ?>" rel="stylesheet">
</head>
<body>
    <!-- Inicio: Video de fondo -->
    <video autoplay muted loop playsinline id="bg-video" style="position: fixed; top: 0; left: 0; width: 100vw; height: 100vh; z-index: -100; object-fit: fill; filter: brightness(0.65);">
        <source src="../../assets/img/video.mp4" type="video/mp4">
    </video>
    <!-- Fin: Video de fondo -->

    <div class="container-fluid d-flex align-items-center justify-content-center" style="min-height: 100vh;">
        <div class="login-card">
            <div class="logo-header">
                <img class="login-logo" src="../assets/biciespai 1024x500.png" alt="Logo" style="max-width: 100%; max-height: 6rem; width: 100%; height: auto; object-fit: contain;">
            </div>
            
            <div id="alert-container">
                <?php echo $msg_alert; ?>
            </div>
            
            <form id="form-login" method="POST" action="" novalidate autocomplete="on">
                <input type="hidden" name="csrf_token" id="csrf_token" value="<?php echo generarTokenCSRF(); ?>">
                
                <div class="form-group">
                    <label class="form-label" for="email">Correo Electrónico</label>
                    <div class="input-container">
                        <i class="fas fa-envelope input-icon"></i>
                        <input type="email" id="email" name="email" class="form-control" placeholder="tu-email@ejemplo.com" required autofocus autocomplete="email" maxlength="255">
                        <div id="email-error" class="invalid-feedback">El correo electrónico es inválido</div>
                    </div>
                </div>
                
                <div class="form-group">
                    <label class="form-label" for="password">Contraseña</label>
                    <div class="input-container">
                        <i class="fas fa-lock input-icon"></i>
                        <input type="password" id="password" name="password" class="form-control" placeholder="••••••••" required autocomplete="current-password" minlength="6">
                        <i class="fas fa-eye toggle-password" id="toggle-pwd"></i>
                        <div id="password-error" class="invalid-feedback">La contraseña debe tener al menos 6 caracteres</div>
                    </div>
                </div>
                
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div class="checkbox-container m-0">
                        <input type="checkbox" id="recordar" name="recordar">
                        <label for="recordar">Recordar mi email</label>
                    </div>
                </div>
                
                <button type="submit" id="btn-login" class="btn-submit">
                    <i class="fas fa-sign-in-alt me-2" id="btn-icon"></i><span id="btn-text">Iniciar Sesión</span>
                </button>
            </form>
            
            <div class="login-footer">
                &copy; <?php echo date('Y'); ?> Dashboard Aparcabicis SMAP Palma<br>R3RECYMED S.L. Todos los derechos reservados.
            </div>
        </div>
    </div>
    
    <!-- Scripts -->
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script>
    $(document).ready(function() {
        $('#toggle-pwd').click(function() {
            const input = $('#password');
            const icon = $(this);
            if (input.attr('type') === 'password') {
                input.attr('type', 'text');
                icon.removeClass('fa-eye').addClass('fa-eye-slash');
            } else {
                input.attr('type', 'password');
                icon.removeClass('fa-eye-slash').addClass('fa-eye');
            }
        });
        
        if (localStorage.getItem('remember_email')) {
            $('#email').val(localStorage.getItem('remember_email'));
            $('#recordar').prop('checked', true);
            $('#password').focus();
        }
        
        $('#form-login').on('submit', function(e) {
            e.preventDefault();
            
            const email = $('#email').val().trim();
            const password = $('#password').val();
            const csrf = $('#csrf_token').val();
            
            let isValid = true;
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!email || !emailRegex.test(email)) {
                $('#email').addClass('is-invalid');
                isValid = false;
            } else {
                $('#email').removeClass('is-invalid');
            }
            
            if (!password || password.length < 6) {
                $('#password').addClass('is-invalid');
                isValid = false;
            } else {
                $('#password').removeClass('is-invalid');
            }
            
            if (!isValid) return;
            
            if ($('#recordar').is(':checked')) {
                localStorage.setItem('remember_email', email);
            } else {
                localStorage.removeItem('remember_email');
            }
            
            const btn = $('#btn-login');
            const btnText = $('#btn-text');
            const btnIcon = $('#btn-icon');
            
            $.ajax({
                url: '../ajax/auth/procesar_login.php',
                method: 'POST',
                data: { email: email, password: password, csrf_token: csrf },
                dataType: 'json',
                beforeSend: function() {
                    btn.prop('disabled', true).addClass('loading');
                    btnIcon.removeClass('fa-sign-in-alt').addClass('spinner');
                    btnText.text('Iniciando sesión...');
                    $('#alert-container').empty();
                },
                success: function(response) {
                    if (response.success) {
                        if (response.mfa_requerido) {
                            $('#alert-container').html('<div class="alert-custom alert-info"><i class="fas fa-envelope"></i> ' + response.mensaje + '</div>');
                            setTimeout(() => {
                                window.location.href = 'verificar_mfa.php';
                            }, 1500);
                        } else {
                            window.location.href = response.redirect || '../index.php';
                        }
                    } else {
                        $('#alert-container').html('<div class="alert-custom alert-error"><i class="fas fa-exclamation-triangle"></i> ' + response.mensaje + '</div>');
                        $('#password').val('').focus();
                        btn.prop('disabled', false).removeClass('loading');
                        btnIcon.removeClass('spinner').addClass('fa-sign-in-alt');
                        btnText.text('Iniciar Sesión');
                        $('.login-card').addClass('shake');
                        setTimeout(() => $('.login-card').removeClass('shake'), 600);
                    }
                },
                error: function(xhr) {
                    let errorMessage = 'Error de conexión. Verifica tu red.';
                    if (xhr.status === 429 && xhr.responseJSON && xhr.responseJSON.mensaje) {
                        errorMessage = xhr.responseJSON.mensaje;
                    } else if (xhr.status >= 500) {
                        errorMessage = 'Error del servidor. Inténtalo más tarde.';
                    }
                    $('#alert-container').html('<div class="alert-custom alert-error"><i class="fas fa-exclamation-triangle"></i> ' + errorMessage + '</div>');
                    btn.prop('disabled', false).removeClass('loading');
                    btnIcon.removeClass('spinner').addClass('fa-sign-in-alt');
                    btnText.text('Iniciar Sesión');
                }
            });
        });
        
        $('input').on('input', function() {
            $(this).removeClass('is-invalid');
        });
    });
    </script>
</body>
</html>
