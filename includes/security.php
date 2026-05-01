<?php
// includes/security.php

function sanitizarInput($data, $type = 'string') {
    if ($data === null) return '';
    
    switch ($type) {
        case 'email':
            $data = trim($data);
            $data = filter_var($data, FILTER_SANITIZE_EMAIL);
            break;
        case 'int':
            $data = filter_var($data, FILTER_SANITIZE_NUMBER_INT);
            $data = (int)$data;
            break;
        case 'string':
        default:
            $data = trim($data);
            $data = strip_tags($data);
            $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
            break;
    }
    return $data;
}

function verificarRateLimit($conn, $identificador, $tipo, $maxIntentos, $tiempoBloqueo) {
    // Sistema global de bloqueos por IP desactivado por petición explícita
    // "estamos hablando de operadores que pueden tener tantos intentos como sea necesario"
    return true;
}
