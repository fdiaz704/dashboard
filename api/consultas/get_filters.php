<?php
// api/consultas/get_filters.php
// Endpoint auxiliar para poblar Select2 con búsqueda bajo demanda
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../../auth/middleware.php';
require_once __DIR__ . '/../../config/database.php';

requerirAutenticacion();
if (!tienePermiso('ver_consultas')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Acceso denegado']);
    exit;
}

$conn = getDbConnection();
$type = trim($_GET['type'] ?? '');
$q    = trim($_GET['q']    ?? '');

try {
    switch ($type) {

        // ── Usuarios del log_estado_usuarios (para Select2 del Log de Estado) ──
        case 'usuarios_log':
            $sql    = "SELECT DISTINCT usuario_correo AS id, usuario_correo AS text
                       FROM log_estado_usuarios";
            $params = [];
            if ($q !== '') {
                $sql    .= " WHERE usuario_correo LIKE ?";
                $params[] = '%' . $q . '%';
            }
            $sql .= " ORDER BY usuario_correo LIMIT 50";
            $stmt = $conn->prepare($sql);
            $stmt->execute($params);
            echo json_encode(['results' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
            break;

        // ── Usuarios de DATALOG (para Select2 de Actividad por Usuario) ──────
        case 'usuarios_app':
            $sql    = "SELECT DISTINCT Usuario_app AS id, Usuario_app AS text
                       FROM DATALOG WHERE Usuario_app != '' AND Usuario_app IS NOT NULL";
            $params = [];
            if ($q !== '') {
                $sql    .= " AND Usuario_app LIKE ?";
                $params[] = '%' . $q . '%';
            }
            $sql .= " ORDER BY Usuario_app LIMIT 50";
            $stmt = $conn->prepare($sql);
            $stmt->execute($params);
            echo json_encode(['results' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
            break;

        // ── Acciones únicas de DATALOG ───────────────────────────────────────
        case 'acciones':
            $stmt = $conn->query(
                "SELECT DISTINCT Accion AS id, Accion AS text
                 FROM DATALOG WHERE Accion IS NOT NULL AND Accion != ''
                 ORDER BY Accion"
            );
            echo json_encode(['results' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
            break;

        // ── Plazas de un aparcabicis (desde tabla PLAZAS registrada) ─────────
        // Se usa PLAZAS en lugar de DATALOG para evitar plazas históricas/inexistentes
        case 'plazas':
            $apbi_id = isset($_GET['apbi_id']) && $_GET['apbi_id'] !== ''
                       ? (int)$_GET['apbi_id'] : null;
            if ($apbi_id !== null) {
                $stmt = $conn->prepare(
                    "SELECT pla_id AS id, pla_id AS text
                     FROM PLAZAS
                     WHERE pla_apbid = ?
                     ORDER BY pla_id + 0"
                );
                $stmt->execute([$apbi_id]);
            } else {
                // Sin filtro de aparcabicis: todas las plazas registradas
                $stmt = $conn->query(
                    "SELECT pla_id AS id, pla_id AS text
                     FROM PLAZAS
                     ORDER BY pla_apbid, pla_id + 0"
                );
            }
            echo json_encode(['results' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
            break;

        default:
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Tipo de filtro no reconocido']);
    }

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error de base de datos: ' . $e->getMessage()]);
}
