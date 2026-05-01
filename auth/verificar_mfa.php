<?php
// auth/verificar_mfa.php
if (file_exists(__DIR__ . '/../includes/security_headers.php')) {
    require_once __DIR__ . '/../includes/security_headers.php';
}
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['mfa_pendiente'])) {
    header("Location: " . BASE_URL . LOGIN_URL);
    exit();
}

if (isset($_GET['cancel_mfa'])) {
    unset($_SESSION['mfa_pendiente'], $_SESSION['mfa_email'], $_SESSION['mfa_usuario_id'], $_SESSION['mfa_intentos'], $_SESSION['mfa_codigo_enviado_at']);
    header("Location: " . BASE_URL . LOGIN_URL);
    exit();
}

$email = $_SESSION['mfa_email'] ?? '';
$tiempo_enviado = $_SESSION['mfa_codigo_enviado_at'] ?? time();
$segundos_restantes = max(0, MFA_CODIGO_EXPIRACION - (time() - $tiempo_enviado));

function ocultarEmail($email) {
    if (!$email) return '';
    $parts = explode("@", $email);
    if (count($parts) < 2) return $email;
    
    $user = $parts[0];
    $domain = $parts[1];
    
    $hidden_user = substr($user, 0, 1) . str_repeat('*', max(0, strlen($user) - 2)) . substr($user, -1);
    
    $domain_parts = explode('.', $domain);
    $ext = array_pop($domain_parts);
    $domain_name = implode('.', $domain_parts);
    
    $hidden_domain = substr($domain_name, 0, 1) . str_repeat('*', max(0, strlen($domain_name) - 2)) . substr($domain_name, -1);
    
    return $hidden_user . '@' . $hidden_domain . '.' . $ext;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Verificación MFA - Dashboard Aparcabicis</title>
    
    <!-- CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.4.0/css/all.min.css" rel="stylesheet">
    <link href="../assets/css/login.css" rel="stylesheet">
</head>
<body>
    <div class="container-fluid d-flex align-items-center justify-content-center" style="min-height: 100vh;">
        <div class="login-card">
            <div class="logo-header">
                <i class="fas fa-shield-alt"></i>
            </div>
            <h1 class="login-title">Verificación de Seguridad</h1>
            <p class="login-subtitle">Hemos enviado un código de verificación a: <br><strong><span class="text-primary"><?php echo htmlspecialchars(ocultarEmail($email)); ?></span></strong></p>
            
            <div id="alert-container"></div>
            
            <form id="form-verificar-mfa" method="POST" action="">
                <input type="hidden" id="csrf_token" value="<?php echo generarTokenCSRF(); ?>">
                
                <div class="form-group mb-4">
                    <input type="text" id="codigo_mfa" name="codigo" class="form-control mfa-input" maxlength="6" pattern="[0-9]{6}" placeholder="000000" required autofocus autocomplete="one-time-code" inputmode="numeric">
                </div>
                
                <div id="countdown-timer" class="timer-container">
                    Código válido por: <span id="timer-display">05:00</span>
                </div>
                
                <button type="submit" id="btn-verificar" class="btn-submit">
                    <i class="fas fa-check-circle me-2" id="btn-icon"></i><span id="btn-text">Verificar Código</span>
                </button>
                
                <div class="text-center mt-4">
                    <a href="#" id="btn-reenviar-codigo" class="primary-link link-small d-block mb-3">¿No recibiste el código? Reenviar</a>
                    <a href="?cancel_mfa=1" class="text-secondary link-small text-decoration-none" style="font-size: 0.85rem;"><i class="fas fa-arrow-left me-1"></i> Cancelar e iniciar sesión de nuevo</a>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Scripts -->
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script>
    $(document).ready(function() {
        let tiempoRestante = <?php echo $segundos_restantes; ?>;
        let countdownInterval;
        let cooldownReenvio = 0;
        let cooldownInterval;
        
        function formatearTiempo(segundos) {
            const m = Math.floor(segundos / 60);
            const s = segundos % 60;
            return (m < 10 ? '0' : '') + m + ':' + (s < 10 ? '0' : '') + s;
        }
        
        function iniciarCountdown() {
            clearInterval(countdownInterval);
            actualizarDisplayTimer();
            
            if (tiempoRestante <= 0) return caducarCodigo();
            
            countdownInterval = setInterval(() => {
                tiempoRestante--;
                actualizarDisplayTimer();
                
                if (tiempoRestante <= 0) {
                    clearInterval(countdownInterval);
                    caducarCodigo();
                }
            }, 1000);
        }
        
        function actualizarDisplayTimer() {
            const display = $('#timer-display');
            display.text(formatearTiempo(tiempoRestante));
            
            if (tiempoRestante <= 30) {
                display.removeClass('timer-warning').addClass('timer-critical');
            } else if (tiempoRestante <= 60) {
                display.removeClass('timer-critical').addClass('timer-warning');
            } else {
                display.removeClass('timer-warning timer-critical');
            }
        }
        
        function caducarCodigo() {
            $('#codigo_mfa').prop('disabled', true);
            $('#btn-verificar').prop('disabled', true);
            $('#alert-container').html('<div class="alert-custom alert-warning"><i class="fas fa-clock"></i> Código expirado. Solicita uno nuevo.</div>');
            $('#btn-reenviar-codigo').css('font-weight', 'bold');
        }
        
        iniciarCountdown();
        
        // Input handlers
        $('#codigo_mfa').on('keypress', function(e) {
            if (e.which < 48 || e.which > 57) {
                e.preventDefault();
            }
        });
        
        $('#codigo_mfa').on('input', function() {
            let val = $(this).val().replace(/\D/g, '');
            $(this).val(val);
            $(this).removeClass('is-invalid');
            
            if (val.length === 6) {
                setTimeout(() => $('#form-verificar-mfa').submit(), 500);
            }
        });
        
        $('#codigo_mfa').on('paste', function(e) {
            e.preventDefault();
            const text = (e.originalEvent || e).clipboardData.getData('text/plain').replace(/\D/g, '').substring(0, 6);
            $(this).val(text);
            if (text.length === 6) {
                setTimeout(() => $('#form-verificar-mfa').submit(), 500);
            }
        });
        
        // Submit handler
        $('#form-verificar-mfa').on('submit', function(e) {
            e.preventDefault();
            
            if (tiempoRestante <= 0) return;
            
            const codigo = $('#codigo_mfa').val().trim();
            const csrf = $('#csrf_token').val();
            
            if (codigo.length !== 6) {
                $('#codigo_mfa').addClass('is-invalid');
                return;
            }
            
            const btn = $('#btn-verificar');
            const btnText = $('#btn-text');
            const btnIcon = $('#btn-icon');
            
            $.ajax({
                url: '../ajax/auth/verificar_codigo_mfa.php',
                method: 'POST',
                data: { codigo: codigo, csrf_token: csrf },
                dataType: 'json',
                beforeSend: function() {
                    btn.prop('disabled', true).addClass('loading');
                    btnIcon.removeClass('fa-check-circle').addClass('spinner');
                    btnText.text('Verificando...');
                    $('#alert-container').empty();
                },
                success: function(response) {
                    if (response.success) {
                        clearInterval(countdownInterval);
                        $('#alert-container').html('<div class="alert-custom alert-success"><i class="fas fa-check"></i> ' + response.mensaje + '</div>');
                        setTimeout(() => {
                            window.location.href = response.redirect || '../index.php';
                        }, 1000);
                    } else {
                        $('#alert-container').html('<div class="alert-custom alert-error"><i class="fas fa-times"></i> ' + response.mensaje + '</div>');
                        $('#codigo_mfa').val('').focus();
                        $('.login-card').addClass('shake');
                        setTimeout(() => $('.login-card').removeClass('shake'), 600);
                        
                        btn.prop('disabled', false).removeClass('loading');
                        btnIcon.removeClass('spinner').addClass('fa-check-circle');
                        btnText.text('Verificar Código');
                        
                        if (response.bloqueado) {
                            $('#codigo_mfa').prop('disabled', true);
                            btn.prop('disabled', true);
                            setTimeout(() => { window.location.href = 'login.php?msg=blocked'; }, 2000);
                        } else if (response.codigo_expirado) {
                            tiempoRestante = 0;
                            caducarCodigo();
                        }
                    }
                },
                error: function() {
                    $('#alert-container').html('<div class="alert-custom alert-error"><i class="fas fa-wifi"></i> Error de conexión.</div>');
                    btn.prop('disabled', false).removeClass('loading');
                    btnIcon.removeClass('spinner').addClass('fa-check-circle');
                    btnText.text('Verificar Código');
                }
            });
        });
        
        // Reenviar Código
        $('#btn-reenviar-codigo').click(function(e) {
            e.preventDefault();
            
            if (cooldownReenvio > 0) return;
            
            const btn = $(this);
            const originalText = btn.text();
            
            $.ajax({
                url: '../ajax/auth/reenviar_codigo.php',
                method: 'POST',
                data: { csrf_token: $('#csrf_token').val() },
                dataType: 'json',
                beforeSend: function() {
                    btn.html('<span class="spinner" style="border-width: 2px; width: 12px; height: 12px;"></span> Enviando...');
                },
                success: function(response) {
                    if (response.success) {
                        $('#alert-container').html('<div class="alert-custom alert-success"><i class="fas fa-paper-plane"></i> ' + response.mensaje + '</div>');
                        tiempoRestante = response.tiempo_expiracion || 300;
                        $('#codigo_mfa').prop('disabled', false).val('').focus();
                        $('#btn-verificar').prop('disabled', false);
                        iniciarCountdown();
                        
                        cooldownReenvio = response.proximo_reenvio_en || 60;
                        iniciarCooldown(btn, originalText);
                    } else {
                        $('#alert-container').html('<div class="alert-custom alert-error"><i class="fas fa-exclamation-triangle"></i> ' + response.mensaje + '</div>');
                        btn.text(originalText);
                    }
                },
                error: function() {
                    $('#alert-container').html('<div class="alert-custom alert-error"><i class="fas fa-wifi"></i> Error al intentar reenviar el código.</div>');
                    btn.text(originalText);
                }
            });
        });
        
        function iniciarCooldown(btn, originalText) {
            btn.css('color', 'var(--color-gray-500)').css('cursor', 'not-allowed');
            
            cooldownInterval = setInterval(() => {
                cooldownReenvio--;
                btn.text('Podrás reenviar en: ' + cooldownReenvio + 's');
                
                if (cooldownReenvio <= 0) {
                    clearInterval(cooldownInterval);
                    btn.text(originalText).css('color', '').css('cursor', '');
                }
            }, 1000);
        }
    });
    </script>
</body>
</html>
