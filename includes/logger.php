<?php
// includes/logger.php

function logSecurityEvent($conn, $accion, $nivel, $usuario_id = null, $email = null, $ip = '', $user_agent = '', $detalles = '') {
    try {
        if (!$ip) $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        if (!$user_agent) $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
        
        $detalles_json = json_encode([
            'nivel' => $nivel,
            'info' => $detalles
        ]);

        $stmt = $conn->prepare("INSERT INTO log_accesos (usuario_admin_id, email, accion, ip_address, user_agent, detalles) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$usuario_id, $email, $accion, $ip, $user_agent, $detalles_json]);

        // Opcional log a archivo (Si existe carpeta de logs con permisos)
        $log_file = __DIR__ . '/../logs/security.log';
        if (@is_writable(dirname($log_file))) {
            $fecha = date('Y-m-d H:i:s');
            $linea = "[$fecha] [$nivel] $accion | IP: $ip | Email: $email | Detalles: $detalles" . PHP_EOL;
            @file_put_contents($log_file, $linea, FILE_APPEND);
        }
    } catch (Exception $e) {
        // Ignorar falla de logs
    }
}
