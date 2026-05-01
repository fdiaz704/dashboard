-- auth_schema.sql
-- Script de inicialización de la base de datos para el sistema de autenticación

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;

-- Tabla principal de usuarios (usuarios_admin)
-- NOTA: Como mencionabas la tabla "usuarios" en el paso 1.1, pero "usuarios_admin" en el resto
-- he creado "usuarios_admin". Puedes renombrarla a "usuarios" si prefieres y hacer un REPLACE.
CREATE TABLE IF NOT EXISTS `usuarios_admin` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nombre_completo` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `rol` enum('admin','supervisor','operador') DEFAULT 'operador',
  `activo` tinyint(1) DEFAULT 1,
  `mfa_habilitado` tinyint(1) DEFAULT 1,
  `intentos_fallidos` int(11) DEFAULT 0,
  `bloqueado_hasta` datetime DEFAULT NULL,
  `ultimo_acceso` datetime DEFAULT NULL,
  `reset_token` varchar(64) DEFAULT NULL,
  `reset_expira` datetime DEFAULT NULL,
  `created_at` timestamp DEFAULT current_timestamp(),
  `updated_at` timestamp DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `email_unico` (`email`),
  KEY `idx_reset_token` (`reset_token`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Usuario admin por defecto (Password por defecto: Admin123! para test_autenticacion.php)
-- Hasheado con password_hash de PHP
INSERT IGNORE INTO `usuarios_admin` (`nombre_completo`, `email`, `password_hash`, `rol`, `mfa_habilitado`) VALUES
('Administrador', 'admin@admin.com', '$2y$10$T87s29nC5A//Zq1fL7O/T.A3r/c.h8N6y85I1O3I2qWk9A/w3L81y', 'admin', 1);

-- Tabla de Códigos MFA
CREATE TABLE IF NOT EXISTS `codigos_mfa` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `usuario_admin_id` int(11) NOT NULL,
  `codigo` varchar(6) NOT NULL,
  `ip_address` varchar(45) NOT NULL,
  `user_agent` varchar(255) NOT NULL,
  `usado` tinyint(1) DEFAULT 0,
  `usado_en` datetime DEFAULT NULL,
  `expira_en` datetime NOT NULL,
  `created_at` timestamp DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_usuario_codigo` (`usuario_admin_id`, `codigo`),
  CONSTRAINT `fk_codigos_usuario` FOREIGN KEY (`usuario_admin_id`) REFERENCES `usuarios_admin` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabla de Sesiones Activas
CREATE TABLE IF NOT EXISTS `sesiones_activas` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `usuario_admin_id` int(11) NOT NULL,
  `session_id` varchar(128) NOT NULL,
  `ip_address` varchar(45) NOT NULL,
  `user_agent` varchar(255) NOT NULL,
  `ultima_actividad` datetime NOT NULL,
  `created_at` timestamp DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `session_id_unico` (`session_id`),
  CONSTRAINT `fk_sesiones_usuario` FOREIGN KEY (`usuario_admin_id`) REFERENCES `usuarios_admin` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabla de Log de Accesos
CREATE TABLE IF NOT EXISTS `log_accesos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `usuario_admin_id` int(11) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `accion` varchar(50) NOT NULL,
  `ip_address` varchar(45) NOT NULL,
  `user_agent` varchar(255) NOT NULL,
  `detalles` text DEFAULT NULL,
  `created_at` timestamp DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_accion` (`accion`),
  KEY `idx_created_at` (`created_at`),
  CONSTRAINT `fk_logs_usuario` FOREIGN KEY (`usuario_admin_id`) REFERENCES `usuarios_admin` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabla de Rate Limiting
CREATE TABLE IF NOT EXISTS `rate_limiting` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tipo` varchar(50) NOT NULL,
  `identificador` varchar(255) NOT NULL,
  `intentos` int(11) DEFAULT 1,
  `ultima_vez` datetime NOT NULL,
  `bloqueado_hasta` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_tipo_identificador` (`tipo`,`identificador`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Procedimientos Almacenados
DELIMITER $$
CREATE PROCEDURE IF NOT EXISTS `limpiar_codigos_mfa_expirados`()
BEGIN
    DELETE FROM codigos_mfa WHERE expira_en < NOW() AND usado = 0;
END$$

CREATE PROCEDURE IF NOT EXISTS `limpiar_sesiones_inactivas`(IN timeout_seconds INT)
BEGIN
    DELETE FROM sesiones_activas WHERE ultima_actividad < DATE_SUB(NOW(), INTERVAL timeout_seconds SECOND);
END$$
DELIMITER ;

-- Eventos de Mantenimiento
-- Habilitar los eventos (puede requerir privilegios SUPER)
-- SET GLOBAL event_scheduler = ON;

DELIMITER $$
CREATE EVENT IF NOT EXISTS `evt_limpiar_mfa_expirados`
ON SCHEDULE EVERY 1 HOUR
DO BEGIN
    CALL limpiar_codigos_mfa_expirados();
END$$
DELIMITER ;

COMMIT;
