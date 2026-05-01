-- =============================================================
-- db_schema.sql
-- Módulo: Analítica Avanzada — WebControl Dashboard
-- =============================================================
-- Descripción: Documentación del esquema de base de datos para
--              el módulo de analítica avanzada. Define las tablas
--              de sesiones, eventos y snapshots que serán la fuente
--              de datos para analytics_engine.py.
--
-- Convenciones:
--   - Prefijo de tabla: analytics_
--   - Charset: utf8mb4 / Collation: utf8mb4_unicode_ci
--   - Todas las tablas incluyen created_at con DEFAULT CURRENT_TIMESTAMP
--   - Los IDs foráneos referencian las tablas del sistema principal
--     (usuarios, plazas, biciparking) pero NO usan FK explícitas
--     para mantener flexibilidad de migración.
--
-- Uso:
--   mysql -u [user] -p [database] < db_schema.sql
--
-- Estado: BORRADOR — Pendiente de especificaciones del propietario
-- =============================================================


-- -------------------------------------------------------------
-- TABLA: analytics_sessions
-- -------------------------------------------------------------
-- Registra cada sesión de uso de plaza completa.
-- Una sesión va desde la reserva/activación hasta la liberación.
--
-- TODO: Confirmar campos y fuente de datos (migración desde
--       tabla histórica de sesiones del sistema principal vs.
--       captura en tiempo real)
-- -------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `analytics_sessions` (
    `id`              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    -- Referencias al sistema principal (sin FK explícita)
    `usuario_id`      INT UNSIGNED    NOT NULL COMMENT 'ID del usuario (ref. tabla usuarios)',
    `plaza_id`        INT UNSIGNED    NOT NULL COMMENT 'Número de plaza',
    `biciparking_id`  INT UNSIGNED    NOT NULL COMMENT 'ID del BiciParking',
    -- Tiempos de sesión
    `inicio`          DATETIME        NOT NULL COMMENT 'Timestamp de inicio de sesión',
    `fin`             DATETIME        NULL     COMMENT 'Timestamp de fin (NULL = sesión activa)',
    `duracion_min`    DECIMAL(10,2)   GENERATED ALWAYS AS (
                          TIMESTAMPDIFF(SECOND, `inicio`, IFNULL(`fin`, NOW())) / 60
                      ) STORED COMMENT 'Duración calculada en minutos',
    -- Estado y clasificación
    `estado`          ENUM(
                          'completada',   -- Finalizada correctamente
                          'activa',       -- En curso
                          'expirada',     -- Terminada por timeout de Redis/sistema
                          'sancionada'    -- Finalizó con sanción aplicada
                      ) NOT NULL DEFAULT 'activa',
    `origen`          ENUM('app','admin','api') NOT NULL DEFAULT 'app' COMMENT 'Canal de inicio',
    -- Datos de sanción (si aplica)
    `sancion_aplicada` TINYINT(1)     NOT NULL DEFAULT 0,
    `sancion_tipo`     VARCHAR(50)    NULL     COMMENT 'Tipo de sanción según umbrales config',
    -- Metadatos
    `created_at`      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (`id`),
    INDEX `idx_usuario`     (`usuario_id`),
    INDEX `idx_plaza`       (`plaza_id`, `biciparking_id`),
    INDEX `idx_inicio`      (`inicio`),
    INDEX `idx_estado`      (`estado`),
    INDEX `idx_bici_inicio` (`biciparking_id`, `inicio`)

) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci
  COMMENT='Registro completo de sesiones de uso de plazas';


-- -------------------------------------------------------------
-- TABLA: analytics_events
-- -------------------------------------------------------------
-- Registra eventos discretos ocurridos durante o fuera de sesiones.
-- Granularidad fina para análisis de comportamiento y auditoría.
--
-- TODO: Definir catálogo completo de event_type con el equipo.
--       Determinar si se capturan eventos del sistema principal
--       en tiempo real (trigger/hook) o por batch nocturno.
-- -------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `analytics_events` (
    `id`             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    -- Relación opcional con sesión
    `session_id`     BIGINT UNSIGNED NULL     COMMENT 'ID de analytics_sessions (puede ser NULL para eventos de sistema)',
    -- Referencias al sistema principal
    `usuario_id`     INT UNSIGNED    NULL     COMMENT 'ID del usuario implicado',
    `plaza_id`       INT UNSIGNED    NULL     COMMENT 'Plaza implicada (si aplica)',
    `biciparking_id` INT UNSIGNED    NULL     COMMENT 'BiciParking implicado',
    -- Datos del evento
    `event_type`     VARCHAR(80)     NOT NULL COMMENT 'Tipo de evento (ver catálogo)',
    -- Catálogo de tipos de evento esperados (TODO: ampliar):
    --   session_start      → Inicio de sesión
    --   session_end        → Fin de sesión
    --   session_expired    → Expiración por timeout
    --   sanction_applied   → Sanción registrada
    --   login              → Login de usuario
    --   logout             → Logout de usuario
    --   door_open          → Apertura de puerta/plaza
    --   door_failed        → Fallo en apertura
    --   reservation_made   → Reserva creada
    --   reservation_cancel → Reserva cancelada
    `event_data`     JSON            NULL     COMMENT 'Payload JSON con detalles específicos del evento',
    `severity`       ENUM('info','warning','error','critical') NOT NULL DEFAULT 'info',
    `source`         VARCHAR(50)     NULL     COMMENT 'Módulo/script que generó el evento',
    -- Timestamp del evento (puede diferir de created_at en inserciones batch)
    `occurred_at`    DATETIME        NOT NULL COMMENT 'Momento real del evento',
    `created_at`     DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Momento de inserción en BD',

    PRIMARY KEY (`id`),
    INDEX `idx_session`    (`session_id`),
    INDEX `idx_usuario`    (`usuario_id`),
    INDEX `idx_event_type` (`event_type`),
    INDEX `idx_occurred`   (`occurred_at`),
    INDEX `idx_severity`   (`severity`),
    INDEX `idx_bici_evt`   (`biciparking_id`, `occurred_at`)

) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci
  COMMENT='Log granular de eventos del sistema para análisis de comportamiento';


-- -------------------------------------------------------------
-- TABLA: analytics_snapshots
-- -------------------------------------------------------------
-- Capturas periódicas del estado global del sistema.
-- Permiten reconstruir el estado en cualquier punto del tiempo
-- y analizar tendencias sin recalcular desde eventos raw.
-- Generadas por un proceso batch (cron / scheduled task).
--
-- TODO: Definir frecuencia de snapshot (horaria recomendada).
--       Definir exactamente qué métricas incluye el JSON de metrics.
-- -------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `analytics_snapshots` (
    `id`              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    -- Ámbito del snapshot
    `biciparking_id`  INT UNSIGNED    NULL     COMMENT 'NULL = snapshot global del sistema',
    `snapshot_type`   ENUM(
                          'global',         -- Estado de todo el sistema
                          'biciparking',    -- Estado de un BiciParking específico
                          'daily_summary',  -- Resumen diario consolidado
                          'weekly_summary'  -- Resumen semanal consolidado
                      ) NOT NULL DEFAULT 'global',
    -- Período representado
    `period_start`    DATETIME        NOT NULL COMMENT 'Inicio del período capturado',
    `period_end`      DATETIME        NOT NULL COMMENT 'Fin del período capturado',
    -- Métricas del snapshot (JSON flexible para evolución del schema)
    `metrics`         JSON            NOT NULL COMMENT 'Objeto JSON con métricas del período',
    -- Estructura esperada de metrics (TODO: definir con equipo):
    -- {
    --   "total_sesiones":     number,
    --   "sesiones_activas":   number,
    --   "ocupacion_media_pct": number,
    --   "duracion_media_min":  number,
    --   "sanciones_aplicadas": number,
    --   "plazas_disponibles":  number,
    --   "plazas_totales":      number,
    --   "top_plazas":          [ { "plaza_id": n, "sesiones": n } ],
    --   "eventos_por_tipo":    { "session_start": n, "door_failed": n, ... }
    -- }
    `generated_by`    VARCHAR(100)    NULL     COMMENT 'Script o proceso que generó el snapshot',
    `created_at`      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (`id`),
    INDEX `idx_biciparking`   (`biciparking_id`),
    INDEX `idx_type_period`   (`snapshot_type`, `period_start`),
    INDEX `idx_period_start`  (`period_start`),
    UNIQUE KEY `uq_snapshot`  (`biciparking_id`, `snapshot_type`, `period_start`)

) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci
  COMMENT='Snapshots periódicos del estado del sistema para análisis histórico eficiente';


-- =============================================================
-- ÍNDICES ADICIONALES PARA CONSULTAS ANALÍTICAS FRECUENTES
-- (Añadir según patrones de consulta identificados)
-- =============================================================

-- TODO: Evaluar índices compuestos adicionales una vez definidas
--       las consultas principales en analytics_engine.py

-- =============================================================
-- NOTAS DE IMPLEMENTACIÓN
-- =============================================================
-- 1. Las tablas no usan FK para permitir datos históricos aunque
--    la entidad referenciada sea eliminada del sistema principal.
-- 2. El campo event_data y metrics usan JSON nativo de MySQL 5.7+.
--    Verificar compatibilidad con la versión de MariaDB en producción.
-- 3. analytics_snapshots::metrics debe versionarse: añadir campo
--    schema_version si el formato del JSON evoluciona.
-- 4. Considerar particionamiento por RANGE(period_start) para
--    analytics_events cuando el volumen supere ~10M filas.
-- =============================================================
