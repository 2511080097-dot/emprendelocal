-- =====================================================================
-- EmprendeLocal - Migracion v2
-- Agrega planes, suscripciones, solicitudes de tienda y proteccion de
-- devolucion de stock. Se puede ejecutar mas de una vez.
-- Selecciona la base emprendelocal antes de ejecutar este archivo.
-- =====================================================================

USE emprendelocal;

CREATE TABLE IF NOT EXISTS planes (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  codigo        VARCHAR(30) NOT NULL,
  nombre        VARCHAR(60) NOT NULL,
  precio        DECIMAL(8,2) NOT NULL DEFAULT 0.00,
  max_productos INT UNSIGNED NULL,
  prioridad     TINYINT UNSIGNED NOT NULL DEFAULT 0,
  destacado     TINYINT(1) NOT NULL DEFAULT 0,
  estadisticas  TINYINT(1) NOT NULL DEFAULT 0,
  descripcion   VARCHAR(500) NOT NULL,
  UNIQUE KEY uq_planes_codigo (codigo),
  CONSTRAINT chk_planes_precio CHECK (precio >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO planes (id, codigo, nombre, precio, max_productos, prioridad, destacado, estadisticas, descripcion) VALUES
(1, 'gratis', 'Gratis', 0.00, 10, 0, 0, 0, 'Ideal para comenzar en EmprendeLocal. Hasta 10 productos y presencia en el directorio.'),
(2, 'impulso', 'Impulso', 10.00, 30, 1, 1, 0, 'Hasta 30 productos, aparece en Destacados, prioridad en listados e insignia visible.'),
(3, 'premium', 'Premium', 25.00, NULL, 2, 1, 1, 'Productos ilimitados, banner en portada, insignia Premium, estadísticas y soporte prioritario.')
ON DUPLICATE KEY UPDATE
  codigo = VALUES(codigo),
  nombre = VALUES(nombre),
  precio = VALUES(precio),
  max_productos = VALUES(max_productos),
  prioridad = VALUES(prioridad),
  destacado = VALUES(destacado),
  estadisticas = VALUES(estadisticas),
  descripcion = VALUES(descripcion);

DELIMITER $$
DROP PROCEDURE IF EXISTS aplicar_migracion_v2$$
CREATE PROCEDURE aplicar_migracion_v2()
BEGIN
  IF NOT EXISTS (
    SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tiendas' AND COLUMN_NAME = 'plan_id'
  ) THEN
    ALTER TABLE tiendas ADD COLUMN plan_id INT UNSIGNED NOT NULL DEFAULT 1 AFTER usuario_id;
  END IF;

  IF NOT EXISTS (
    SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tiendas' AND COLUMN_NAME = 'plan_inicio'
  ) THEN
    ALTER TABLE tiendas ADD COLUMN plan_inicio DATE NULL AFTER estado;
  END IF;

  IF NOT EXISTS (
    SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tiendas' AND COLUMN_NAME = 'plan_fin'
  ) THEN
    ALTER TABLE tiendas ADD COLUMN plan_fin DATE NULL AFTER plan_inicio;
  END IF;

  IF NOT EXISTS (
    SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tiendas' AND COLUMN_NAME = 'visitas'
  ) THEN
    ALTER TABLE tiendas ADD COLUMN visitas INT UNSIGNED NOT NULL DEFAULT 0 AFTER plan_fin;
  END IF;

  IF NOT EXISTS (
    SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tiendas' AND COLUMN_NAME = 'telefono'
  ) THEN
    ALTER TABLE tiendas ADD COLUMN telefono VARCHAR(20) NULL AFTER distrito;
  END IF;

  IF NOT EXISTS (
    SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'pedidos' AND COLUMN_NAME = 'stock_devuelto'
  ) THEN
    ALTER TABLE pedidos ADD COLUMN stock_devuelto TINYINT(1) NOT NULL DEFAULT 0 AFTER notas;
  END IF;

  UPDATE tiendas SET plan_id = 1
  WHERE plan_id IS NULL OR plan_id NOT IN (SELECT id FROM planes);

  IF NOT EXISTS (
    SELECT 1 FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tiendas' AND COLUMN_NAME = 'plan_id'
  ) THEN
    ALTER TABLE tiendas ADD INDEX idx_tiendas_plan (plan_id);
  END IF;

  IF NOT EXISTS (
    SELECT 1 FROM information_schema.KEY_COLUMN_USAGE
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tiendas'
      AND COLUMN_NAME = 'plan_id' AND REFERENCED_TABLE_NAME = 'planes'
  ) THEN
    ALTER TABLE tiendas
      ADD CONSTRAINT fk_tiendas_plan FOREIGN KEY (plan_id) REFERENCES planes (id)
      ON DELETE RESTRICT ON UPDATE CASCADE;
  END IF;
END$$
CALL aplicar_migracion_v2()$$
DROP PROCEDURE aplicar_migracion_v2$$
DELIMITER ;

CREATE TABLE IF NOT EXISTS suscripciones (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tienda_id      INT UNSIGNED NOT NULL,
  plan_id        INT UNSIGNED NOT NULL,
  monto          DECIMAL(8,2) NOT NULL DEFAULT 0.00,
  estado         ENUM('activa', 'cancelada', 'vencida') NOT NULL DEFAULT 'activa',
  fecha_inicio   DATE NOT NULL,
  fecha_fin      DATE NULL,
  metodo         VARCHAR(80) NOT NULL DEFAULT 'simulado',
  fecha_creacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_suscripciones_tienda (tienda_id),
  KEY idx_suscripciones_plan (plan_id),
  CONSTRAINT fk_suscripciones_tienda FOREIGN KEY (tienda_id) REFERENCES tiendas (id)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_suscripciones_plan FOREIGN KEY (plan_id) REFERENCES planes (id)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT chk_suscripciones_monto CHECK (monto >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS solicitudes_tienda (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tienda_id      INT UNSIGNED NOT NULL,
  estado         ENUM('enviada', 'en_revision', 'aprobada', 'rechazada') NOT NULL DEFAULT 'enviada',
  motivo_rechazo TEXT NULL,
  fecha_envio    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  fecha_revision DATETIME NULL,
  revisado_por   INT UNSIGNED NULL,
  KEY idx_solicitudes_tienda (tienda_id),
  KEY idx_solicitudes_revisor (revisado_por),
  CONSTRAINT fk_solicitudes_tienda FOREIGN KEY (tienda_id) REFERENCES tiendas (id)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_solicitudes_revisor FOREIGN KEY (revisado_por) REFERENCES usuarios (id)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- =====================================================================
-- Fin de migracion v2
-- =====================================================================
