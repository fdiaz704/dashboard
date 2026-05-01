<?php
// auth/restablecer_password.php
if (file_exists(__DIR__ . '/../includes/security_headers.php')) {
    require_once __DIR__ . '/../includes/security_headers.php';
}
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/session.php';

$token = $_GET['token'] ?? '';
$token_valido = false;
$mensaje_error = '';

if (empty($token)) {
    $mensaje_error = "Enlace inválido o expirado.";
} else {
    $conn = getDbConnection();
    try {
        $stmt = $conn->prepare("SELECT idUsuario AS id FROM usuarios WHERE reset_token = ? AND reset_expira > NOW()");
        $stmt->execute([$token]);
        if ($stmt->fetch()) {
            $token_valido = true;
        } else {
            $mensaje_error = "El enlace de recuperación ha expirado o es inválido.";
        }
    } catch (PDOException $e) {
        $mensaje_error = "Error validando el enlace de recuperación.";
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Restablecer Contraseña - Dashboard Aparcabicis</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.4.0/css/all.min.css" rel="stylesheet">
    <link href="../assets/css/login.css" rel="stylesheet">
    <style>
        .password-strength { height: 5px; margin-top: 5px; transition: all 0.3s; border-radius: 3px; }
        .strength-weak { background-color: var(--color-danger); width: 33%; }
        .strength-medium { background-color: var(--color-warning); width: 66%; }
        .strength-strong { background-color: var(--color-success); width: 100%; }
    </style>
</head>
<body>
    <div class="container-fluid d-flex align-items-center justify-content-center" style="min-height: 100vh;">
        <div class="login-card">
            <div class="logo-header">
                <i class="fas fa-unlock-alt"></i>
            </div>
            <h1 class="login-title">Restablecer Contraseña</h1>
            
            <div id="alert-container">
                <?php if (!$token_valido): ?>
                    <div class="alert-custom alert-error mb-4">
                        <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($mensaje_error); ?>
                    </div>
                    <div class="text-center">
                        <a href="recuperar_password.php" class="btn btn-outline-primary mb-3 w-100">Solicitar nuevo enlace</a>
                        <a href="login.php" class="primary-link link-small w-100 d-block">Volver a login</a>
                    </div>
                <?php endif; ?>
            </div>
            
            <?php if ($token_valido): ?>
            <p class="login-subtitle">Ingresa tu nueva contraseña</p>
            <form id="form-restablecer" method="POST" action="">
                <input type="hidden" id="csrf_token" value="<?php echo generarTokenCSRF(); ?>">
                <input type="hidden" id="reset_token" value="<?php echo htmlspecialchars($token); ?>">
                
                <div class="form-group mb-3">
                    <label class="form-label" for="password_nueva">Nueva Contraseña</label>
                    <div class="input-container">
                        <i class="fas fa-lock input-icon"></i>
                        <input type="password" id="password_nueva" class="form-control" required autofocus minlength="8" placeholder="Mínimo 8 caracteres">
                        <i class="fas fa-eye toggle-password toggle-pwd1"></i>
                    </div>
                    <div id="strength-bar" class="password-strength bg-light"></div>
                    <small id="strength-text" class="text-muted d-block mt-1" style="font-size: 0.75rem; text-align: right;"></small>
                </div>
                
                <div class="form-group mb-4">
                    <label class="form-label" for="password_confirmar">Confirmar Contraseña</label>
                    <div class="input-container">
                        <i class="fas fa-lock input-icon"></i>
                        <input type="password" id="password_confirmar" class="form-control" required minlength="8" placeholder="Repite la nueva contraseña">
                        <i class="fas fa-eye toggle-password toggle-pwd2"></i>
                        <div id="password-error" class="invalid-feedback">Las contraseñas no coinciden</div>
                    </div>
                </div>
                
                <button type="submit" id="btn-restablecer" class="btn-submit">
                    <i class="fas fa-save me-2" id="btn-icon"></i><span id="btn-text">Restablecer Contraseña</span>
                </button>
            </form>
            <?php endif; ?>
        </div>
    </div>
    
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script>
    $(document).ready(function() {
        $('.toggle-pwd1').click(function() {
            const input = $('#password_nueva');
            if (input.attr('type') === 'password') {
                input.attr('type', 'text'); $(this).removeClass('fa-eye').addClass('fa-eye-slash');
            } else {
                input.attr('type', 'password'); $(this).removeClass('fa-eye-slash').addClass('fa-eye');
            }
        });
        $('.toggle-pwd2').click(function() {
            const input = $('#password_confirmar');
            if (input.attr('type') === 'password') {
                input.attr('type', 'text'); $(this).removeClass('fa-eye').addClass('fa-eye-slash');
            } else {
                input.attr('type', 'password'); $(this).removeClass('fa-eye-slash').addClass('fa-eye');
            }
        });

        $('#password_nueva').on('input', function() {
            const val = $(this).val();
            const bar = $('#strength-bar');
            const text = $('#strength-text');
            bar.removeClass('strength-weak strength-medium strength-strong');
            
            if (val.length === 0) {
                text.text('');
            } else if (val.length < 8) {
                bar.addClass('strength-weak'); text.text('Débil').css('color', 'var(--color-danger)');
            } else {
                let score = 0;
                if (/[A-Z]/.test(val)) score++;
                if (/[a-z]/.test(val)) score++;
                if (/[0-9]/.test(val)) score++;
                if (/[^A-Za-z0-9]/.test(val)) score++;
                
                if (val.length >= 11 && score >= 3) {
                    bar.addClass('strength-strong'); text.text('Fuerte').css('color', 'var(--color-success)');
                } else {
                    bar.addClass('strength-medium'); text.text('Media').css('color', 'var(--color-warning)');
                }
            }
            
            if ($('#password_confirmar').val() !== '') {
                validarCoincidencia();
            }
        });
        
        $('#password_confirmar').on('input', validarCoincidencia);
        
        function validarCoincidencia() {
            const p1 = $('#password_nueva').val();
            const p2 = $('#password_confirmar').val();
            if (p2.length > 0 && p1 !== p2) {
                $('#password_confirmar').addClass('is-invalid');
                return false;
            } else {
                $('#password_confirmar').removeClass('is-invalid');
                return true;
            }
        }
        
        $('#form-restablecer').on('submit', function(e) {
            e.preventDefault();
            
            const pwd1 = $('#password_nueva').val();
            const pwd2 = $('#password_confirmar').val();
            const token = $('#reset_token').val();
            const csrf = $('#csrf_token').val();
            
            if (!validarCoincidencia() || pwd1.length < 8) return;
            
            const btn = $('#btn-restablecer');
            const btnText = $('#btn-text');
            const btnIcon = $('#btn-icon');
            
            $.ajax({
                url: '../ajax/auth/procesar_restablecimiento.php',
                method: 'POST',
                data: { token: token, password_nueva: pwd1, password_confirmar: pwd2, csrf_token: csrf },
                dataType: 'json',
                beforeSend: function() {
                    btn.prop('disabled', true).addClass('loading');
                    btnIcon.removeClass('fa-save').addClass('spinner');
                    btnText.text('Procesando...');
                    $('#alert-container').empty();
                },
                success: function(response) {
                    if (response.success) {
                        $('#alert-container').html('<div class="alert-custom alert-success"><i class="fas fa-check-circle"></i> ' + response.mensaje + '</div>');
                        $('#form-restablecer').slideUp();
                        setTimeout(() => { window.location.href = 'login.php'; }, 2000);
                    } else {
                        $('#alert-container').html('<div class="alert-custom alert-error"><i class="fas fa-exclamation-triangle"></i> ' + response.mensaje + '</div>');
                        btn.prop('disabled', false).removeClass('loading');
                        btnIcon.removeClass('spinner').addClass('fa-save');
                        btnText.text('Restablecer Contraseña');
                    }
                },
                error: function() {
                    $('#alert-container').html('<div class="alert-custom alert-error"><i class="fas fa-wifi"></i> Error crítico del lado del cliente/servidor.</div>');
                    btn.prop('disabled', false).removeClass('loading');
                    btnIcon.removeClass('spinner').addClass('fa-save');
                    btnText.text('Restablecer Contraseña');
                }
            });
        });
    });
    </script>
</body>
</html>
