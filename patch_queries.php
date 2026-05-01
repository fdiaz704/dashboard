<?php
$files = [
    'ajax/auth/procesar_login.php',
    'ajax/auth/verificar_codigo_mfa.php',
    'ajax/auth/reenviar_codigo.php',
    'ajax/auth/solicitar_recuperacion.php',
    'ajax/auth/procesar_restablecimiento.php',
    'ajax/auth/cambiar_password.php',
    'config/session.php',
    'auth/restablecer_password.php'
];

$replacements = [
    'SELECT id, password_hash, activo, mfa_habilitado, bloqueado_hasta, rol, nombre_completo, intentos_fallidos FROM usuarios_admin WHERE email = ?' 
        => 'SELECT idUsuario AS id, contrasena AS password_hash, activo, mfa_habilitado, bloqueado_hasta, rol, nombre_completo, intentos_fallidos FROM usuarios WHERE usuario = ?',
    'SELECT id, email, nombre_completo, rol FROM usuarios_admin WHERE id = ?'
        => 'SELECT idUsuario AS id, usuario AS email, nombre_completo, rol FROM usuarios WHERE idUsuario = ?',
    'SELECT nombre_completo FROM usuarios_admin WHERE id = ?'
        => 'SELECT nombre_completo FROM usuarios WHERE idUsuario = ?',
    'SELECT password_hash, email FROM usuarios_admin WHERE id = ?'
        => 'SELECT contrasena AS password_hash, usuario AS email FROM usuarios WHERE idUsuario = ?',
    'SELECT id, nombre_completo, activo FROM usuarios_admin WHERE email = ?'
        => 'SELECT idUsuario AS id, nombre_completo, activo FROM usuarios WHERE usuario = ?',
    'SELECT id, email, nombre_completo FROM usuarios_admin WHERE reset_token = ? AND reset_expira > NOW()'
        => 'SELECT idUsuario AS id, usuario AS email, nombre_completo FROM usuarios WHERE reset_token = ? AND reset_expira > NOW()',
    'SELECT id, email, nombre_completo, rol, bloqueado_hasta FROM usuarios_admin WHERE id = ? AND activo = 1'
        => 'SELECT idUsuario AS id, usuario AS email, nombre_completo, rol, bloqueado_hasta FROM usuarios WHERE idUsuario = ? AND activo = 1',
    'SELECT id FROM usuarios_admin WHERE reset_token = ? AND reset_expira > NOW()'
        => 'SELECT idUsuario AS id FROM usuarios WHERE reset_token = ? AND reset_expira > NOW()',

    'UPDATE usuarios_admin SET intentos_fallidos = ? WHERE id = ?' 
        => 'UPDATE usuarios SET intentos_fallidos = ? WHERE idUsuario = ?',
    'UPDATE usuarios_admin SET intentos_fallidos = ?, bloqueado_hasta = DATE_ADD(NOW(), INTERVAL ? SECOND) WHERE id = ?' 
        => 'UPDATE usuarios SET intentos_fallidos = ?, bloqueado_hasta = DATE_ADD(NOW(), INTERVAL ? SECOND) WHERE idUsuario = ?',
    'UPDATE usuarios_admin SET intentos_fallidos = 0, bloqueado_hasta = NULL WHERE id = ?' 
        => 'UPDATE usuarios SET intentos_fallidos = 0, bloqueado_hasta = NULL WHERE idUsuario = ?',
    'UPDATE usuarios_admin SET ultimo_acceso = NOW() WHERE id = ?' 
        => 'UPDATE usuarios SET ultimo_acceso = NOW() WHERE idUsuario = ?',
    'UPDATE usuarios_admin SET password_hash = ? WHERE id = ?' 
        => 'UPDATE usuarios SET contrasena = ? WHERE idUsuario = ?',
    'UPDATE usuarios_admin SET reset_token = ?, reset_expira = DATE_ADD(NOW(), INTERVAL 1 HOUR) WHERE id = ?' 
        => 'UPDATE usuarios SET reset_token = ?, reset_expira = DATE_ADD(NOW(), INTERVAL 1 HOUR) WHERE idUsuario = ?',
    'UPDATE usuarios_admin SET password_hash = ?, reset_token = NULL, reset_expira = NULL, intentos_fallidos = 0, bloqueado_hasta = NULL WHERE id = ?' 
        => 'UPDATE usuarios SET contrasena = ?, reset_token = NULL, reset_expira = NULL, intentos_fallidos = 0, bloqueado_hasta = NULL WHERE idUsuario = ?',
    'UPDATE usuarios_admin SET bloqueado_hasta = DATE_ADD(NOW(), INTERVAL ? SECOND) WHERE id = ?' 
        => 'UPDATE usuarios SET bloqueado_hasta = DATE_ADD(NOW(), INTERVAL ? SECOND) WHERE idUsuario = ?'
];

foreach($files as $file) {
    if (!file_exists($file)) continue;
    $content = file_get_contents($file);
    foreach ($replacements as $search => $replace) {
        $content = str_replace($search, $replace, $content);
    }
    file_put_contents($file, $content);
}
echo "Patched APIs.";
?>
