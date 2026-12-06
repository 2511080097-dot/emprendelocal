-- =====================================================================
--  EmprendeLocal - Base de datos del marketplace de Cañete
--  Esquema completo de las fases implementadas + datos de prueba
--  Motor: MySQL / MariaDB (InnoDB, utf8mb4)
--  Importar en phpMyAdmin: pestaña "Importar" -> elegir este archivo.
-- =====================================================================

CREATE DATABASE IF NOT EXISTS emprendelocal
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_general_ci;

USE emprendelocal;

-- Borramos las tablas si ya existen (en orden inverso por las llaves foráneas)
-- para poder importar el script varias veces sin errores.
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS calificaciones;
DROP TABLE IF EXISTS promociones;
DROP TABLE IF EXISTS solicitudes_tienda;
DROP TABLE IF EXISTS suscripciones;
DROP TABLE IF EXISTS detalle_pedido;
DROP TABLE IF EXISTS pedidos;
DROP TABLE IF EXISTS productos;
DROP TABLE IF EXISTS categorias;
DROP TABLE IF EXISTS tiendas;
DROP TABLE IF EXISTS planes;
DROP TABLE IF EXISTS usuarios;
SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------
-- 1) USUARIOS
--    Un solo login para todos. El "rol" decide a qué panel entra.
--    password_hash puede ser NULL (usuarios que entran con Google).
-- ---------------------------------------------------------------------
CREATE TABLE usuarios (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nombre        VARCHAR(100) NOT NULL,
  correo        VARCHAR(150) NOT NULL,
  password_hash VARCHAR(255) NULL,
  google_id     VARCHAR(255) NULL,
  rol           ENUM('cliente', 'emprendedor', 'admin') NOT NULL DEFAULT 'cliente',
  estado        ENUM('activo', 'inactivo') NOT NULL DEFAULT 'activo',
  fecha_registro DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_usuarios_correo (correo),
  UNIQUE KEY uq_usuarios_google (google_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ---------------------------------------------------------------------
-- 2) PLANES
--    Los pagos de planes son simulados; cada tienda conserva su plan.
-- ---------------------------------------------------------------------
CREATE TABLE planes (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  codigo       VARCHAR(30) NOT NULL,
  nombre       VARCHAR(60) NOT NULL,
  precio       DECIMAL(8,2) NOT NULL DEFAULT 0.00,
  max_productos INT UNSIGNED NULL,
  prioridad    TINYINT UNSIGNED NOT NULL DEFAULT 0,
  destacado    TINYINT(1) NOT NULL DEFAULT 0,
  estadisticas TINYINT(1) NOT NULL DEFAULT 0,
  descripcion  VARCHAR(500) NOT NULL,
  UNIQUE KEY uq_planes_codigo (codigo),
  CONSTRAINT chk_planes_precio CHECK (precio >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO planes (id, codigo, nombre, precio, max_productos, prioridad, destacado, estadisticas, descripcion) VALUES
(1, 'gratis', 'Gratis', 0.00, 10, 0, 0, 0, 'Ideal para comenzar en EmprendeLocal. Hasta 10 productos y presencia en el directorio.'),
(2, 'impulso', 'Impulso', 10.00, 30, 1, 1, 0, 'Hasta 30 productos, aparece en Destacados, prioridad en listados e insignia visible.'),
(3, 'premium', 'Premium', 25.00, NULL, 2, 1, 1, 'Productos ilimitados, banner en portada, insignia Premium, estadísticas y soporte prioritario.');

-- ---------------------------------------------------------------------
-- 3) TIENDAS
--    Cada emprendedor tiene UNA tienda (usuario_id es único).
--    Estado: pendiente (espera aprobación), activa o inactiva.
-- ---------------------------------------------------------------------
CREATE TABLE tiendas (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  usuario_id       INT UNSIGNED NOT NULL,
  plan_id          INT UNSIGNED NOT NULL DEFAULT 1,
  nombre_comercial VARCHAR(120) NOT NULL,
  descripcion      TEXT NULL,
  logo             VARCHAR(255) NULL,
  rubro            VARCHAR(100) NULL,
  distrito         VARCHAR(100) NOT NULL DEFAULT 'San Vicente de Cañete',
  telefono         VARCHAR(20) NULL,
  estado           ENUM('pendiente', 'activa', 'inactiva') NOT NULL DEFAULT 'pendiente',
  plan_inicio      DATE NULL,
  plan_fin         DATE NULL,
  visitas          INT UNSIGNED NOT NULL DEFAULT 0,
  fecha_registro   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_tiendas_usuario (usuario_id),
  KEY idx_tiendas_plan (plan_id),
  CONSTRAINT fk_tiendas_usuario
    FOREIGN KEY (usuario_id) REFERENCES usuarios (id)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_tiendas_plan
    FOREIGN KEY (plan_id) REFERENCES planes (id)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ---------------------------------------------------------------------
-- 4) CATEGORIAS
--    El campo "icono" guarda la clase de Bootstrap Icons (ej: bi-bag).
-- ---------------------------------------------------------------------
CREATE TABLE categorias (
  id     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(80) NOT NULL,
  icono  VARCHAR(50) NOT NULL DEFAULT 'bi-tag',
  UNIQUE KEY uq_categorias_nombre (nombre)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ---------------------------------------------------------------------
-- 5) PRODUCTOS
--    "stock" nunca puede ser negativo (CHECK) y "activo" oculta productos.
-- ---------------------------------------------------------------------
CREATE TABLE productos (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tienda_id    INT UNSIGNED NOT NULL,
  categoria_id INT UNSIGNED NOT NULL,
  nombre       VARCHAR(150) NOT NULL,
  descripcion  TEXT NULL,
  precio       DECIMAL(10,2) NOT NULL,
  foto         VARCHAR(255) NULL,
  stock        INT NOT NULL DEFAULT 0,
  activo       TINYINT(1) NOT NULL DEFAULT 1,
  fecha_registro DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_productos_tienda
    FOREIGN KEY (tienda_id) REFERENCES tiendas (id)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_productos_categoria
    FOREIGN KEY (categoria_id) REFERENCES categorias (id)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT chk_productos_precio CHECK (precio >= 0),
  CONSTRAINT chk_productos_stock  CHECK (stock >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ---------------------------------------------------------------------
-- 6) PEDIDOS
--    Un pedido pertenece a UNA tienda (si el carrito mezcla tiendas se
--    crean varios pedidos). Guarda datos de entrega o recojo.
-- ---------------------------------------------------------------------
CREATE TABLE pedidos (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  cliente_id    INT UNSIGNED NOT NULL,
  tienda_id     INT UNSIGNED NOT NULL,
  fecha         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  estado        ENUM('pendiente', 'confirmado', 'en_preparacion', 'enviado', 'entregado', 'cancelado')
                NOT NULL DEFAULT 'pendiente',
  total         DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  tipo_entrega  ENUM('delivery', 'recojo') NOT NULL DEFAULT 'recojo',
  direccion     VARCHAR(255) NULL,
  telefono      VARCHAR(20) NULL,
  notas         TEXT NULL,
  stock_devuelto TINYINT(1) NOT NULL DEFAULT 0,
  CONSTRAINT fk_pedidos_cliente
    FOREIGN KEY (cliente_id) REFERENCES usuarios (id)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_pedidos_tienda
    FOREIGN KEY (tienda_id) REFERENCES tiendas (id)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT chk_pedidos_total CHECK (total >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ---------------------------------------------------------------------
-- 7) SUSCRIPCIONES
--    Historial de asignaciones y pagos demostrativos de planes.
-- ---------------------------------------------------------------------
CREATE TABLE suscripciones (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tienda_id    INT UNSIGNED NOT NULL,
  plan_id      INT UNSIGNED NOT NULL,
  monto        DECIMAL(8,2) NOT NULL DEFAULT 0.00,
  estado       ENUM('activa', 'cancelada', 'vencida') NOT NULL DEFAULT 'activa',
  fecha_inicio DATE NOT NULL,
  fecha_fin    DATE NULL,
  metodo       VARCHAR(80) NOT NULL DEFAULT 'simulado',
  fecha_creacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_suscripciones_tienda (tienda_id),
  KEY idx_suscripciones_plan (plan_id),
  CONSTRAINT fk_suscripciones_tienda
    FOREIGN KEY (tienda_id) REFERENCES tiendas (id)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_suscripciones_plan
    FOREIGN KEY (plan_id) REFERENCES planes (id)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT chk_suscripciones_monto CHECK (monto >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ---------------------------------------------------------------------
-- 8) SOLICITUDES_TIENDA
--    Revisión administrativa de las tiendas emprendedoras.
-- ---------------------------------------------------------------------
CREATE TABLE solicitudes_tienda (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tienda_id      INT UNSIGNED NOT NULL,
  estado         ENUM('enviada', 'en_revision', 'aprobada', 'rechazada') NOT NULL DEFAULT 'enviada',
  motivo_rechazo TEXT NULL,
  fecha_envio    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  fecha_revision DATETIME NULL,
  revisado_por   INT UNSIGNED NULL,
  KEY idx_solicitudes_tienda (tienda_id),
  KEY idx_solicitudes_revisor (revisado_por),
  CONSTRAINT fk_solicitudes_tienda
    FOREIGN KEY (tienda_id) REFERENCES tiendas (id)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_solicitudes_revisor
    FOREIGN KEY (revisado_por) REFERENCES usuarios (id)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ---------------------------------------------------------------------
-- 9) DETALLE_PEDIDO
--    Guarda el precio del momento de la compra (precio_unitario) para
--    que el historial no cambie si luego se modifica el producto.
-- ---------------------------------------------------------------------
CREATE TABLE detalle_pedido (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  pedido_id       INT UNSIGNED NOT NULL,
  producto_id     INT UNSIGNED NOT NULL,
  cantidad        INT NOT NULL,
  precio_unitario DECIMAL(10,2) NOT NULL,
  subtotal        DECIMAL(10,2) NOT NULL,
  CONSTRAINT fk_detalle_pedido
    FOREIGN KEY (pedido_id) REFERENCES pedidos (id)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_detalle_producto
    FOREIGN KEY (producto_id) REFERENCES productos (id)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT chk_detalle_cantidad CHECK (cantidad > 0),
  CONSTRAINT chk_detalle_precio   CHECK (precio_unitario >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ---------------------------------------------------------------------
-- 10) PROMOCIONES
--    Descuento en porcentaje (0 a 100) vigente entre dos fechas.
-- ---------------------------------------------------------------------
CREATE TABLE promociones (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tienda_id    INT UNSIGNED NOT NULL,
  titulo       VARCHAR(150) NOT NULL,
  descuento    DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  fecha_inicio DATE NOT NULL,
  fecha_fin    DATE NOT NULL,
  activo       TINYINT(1) NOT NULL DEFAULT 1,
  CONSTRAINT fk_promociones_tienda
    FOREIGN KEY (tienda_id) REFERENCES tiendas (id)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT chk_promociones_descuento CHECK (descuento >= 0 AND descuento <= 100)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ---------------------------------------------------------------------
-- 11) CALIFICACIONES
--    Puntuación de 1 a 5. Un cliente califica una tienda una sola vez.
-- ---------------------------------------------------------------------
CREATE TABLE calificaciones (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  cliente_id  INT UNSIGNED NOT NULL,
  tienda_id   INT UNSIGNED NOT NULL,
  puntuacion  TINYINT NOT NULL,
  comentario  TEXT NULL,
  fecha       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_calificacion_cliente_tienda (cliente_id, tienda_id),
  CONSTRAINT fk_calificaciones_cliente
    FOREIGN KEY (cliente_id) REFERENCES usuarios (id)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_calificaciones_tienda
    FOREIGN KEY (tienda_id) REFERENCES tiendas (id)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT chk_calificaciones_puntuacion CHECK (puntuacion BETWEEN 1 AND 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


-- =====================================================================
--  DATOS DE PRUEBA
-- ---------------------------------------------------------------------
--  CUENTAS (correo / contraseña):
--    admin@emprendelocal.pe        / admin123        (admin)
--    maria@emprendelocal.pe        / emprendedor123  (emprendedora, tienda activa)
--    carlos@emprendelocal.pe       / emprendedor123  (emprendedor, tienda activa)
--    rosa@emprendelocal.pe         / emprendedor123  (emprendedora, tienda PENDIENTE)
--    ana@emprendelocal.pe          / cliente123      (cliente)
--    luis@emprendelocal.pe         / cliente123      (cliente)
--  Los hashes fueron generados con password_hash() de PHP (bcrypt).
-- =====================================================================

INSERT INTO usuarios (id, nombre, correo, password_hash, google_id, rol, estado) VALUES
(1, 'Administrador EmprendeLocal', 'admin@emprendelocal.pe',
 '$2y$12$u0hHExKWTdyqNgDGfTFZkOzDUNNdUbzzuElZaG06o0NmAuUNicmDG', NULL, 'admin', 'activo'),
(2, 'María Quispe', 'maria@emprendelocal.pe',
 '$2y$12$UVJ2a6HWVxgHES86YVB8Le71Ye18JTZbZui4F5Rv03oFFWxH79GXK', NULL, 'emprendedor', 'activo'),
(3, 'Carlos Ramos', 'carlos@emprendelocal.pe',
 '$2y$12$UVJ2a6HWVxgHES86YVB8Le71Ye18JTZbZui4F5Rv03oFFWxH79GXK', NULL, 'emprendedor', 'activo'),
(4, 'Rosa Fernández', 'rosa@emprendelocal.pe',
 '$2y$12$UVJ2a6HWVxgHES86YVB8Le71Ye18JTZbZui4F5Rv03oFFWxH79GXK', NULL, 'emprendedor', 'activo'),
(5, 'Ana Torres', 'ana@emprendelocal.pe',
 '$2y$12$Xtvz8N1DluN0pmbBzpzB/up7bQ9CGko1qi1/Fu83zXgU7SG5WYNXe', NULL, 'cliente', 'activo'),
(6, 'Luis Huamán', 'luis@emprendelocal.pe',
 '$2y$12$Xtvz8N1DluN0pmbBzpzB/up7bQ9CGko1qi1/Fu83zXgU7SG5WYNXe', NULL, 'cliente', 'activo'),
(7, 'Elena Salazar', 'elena@emprendelocal.pe',
 '$2y$12$UVJ2a6HWVxgHES86YVB8Le71Ye18JTZbZui4F5Rv03oFFWxH79GXK', NULL, 'emprendedor', 'activo');

INSERT INTO tiendas (id, usuario_id, plan_id, nombre_comercial, descripcion, logo, rubro, distrito, telefono, estado, plan_inicio, plan_fin, fecha_registro) VALUES
(1, 2, 1, 'Textiles Cañete',
 'Prendas y artesanías tejidas a mano por artesanas del valle de Cañete. Calidad y tradición.',
 'tienda_textiles.jpg', 'Ropa y moda', 'San Vicente de Cañete', '999111222', 'activa', NULL, NULL, '2026-10-01 09:00:00'),
(2, 3, 2, 'TecnoCañete',
 'Accesorios y equipos tecnológicos para tu día a día, con garantía local.',
 'tienda_tecno.jpg', 'Tecnología', 'Imperial', '988333444', 'activa', CURDATE(), DATE_ADD(CURDATE(), INTERVAL 30 DAY), '2026-10-05 10:30:00'),
(3, 4, 1, 'Sabores de Cañete',
 'Miel, conservas y productos del campo cañetano, directo del productor.',
 'tienda_sabores.jpg', 'Alimentos', 'Nuevo Imperial', '955111222', 'pendiente', NULL, NULL, '2026-11-20 15:00:00'),
(4, 7, 3, 'Cañete Natural',
 'Productos naturales y artesanales premium del valle.',
 'tienda_sabores.jpg', 'Alimentos', 'San Vicente de Cañete', '966222333', 'activa', CURDATE(), DATE_ADD(CURDATE(), INTERVAL 30 DAY), '2026-12-01 11:00:00');

INSERT INTO solicitudes_tienda (id, tienda_id, estado, fecha_envio, fecha_revision, revisado_por) VALUES
(1, 1, 'aprobada', '2026-10-01 09:00:00', '2026-10-01 10:00:00', 1),
(2, 2, 'aprobada', '2026-10-05 10:30:00', '2026-10-05 11:00:00', 1),
(3, 3, 'enviada', '2026-11-20 15:00:00', NULL, NULL),
(4, 4, 'aprobada', '2026-12-01 11:00:00', '2026-12-01 12:00:00', 1);

INSERT INTO suscripciones (id, tienda_id, plan_id, monto, estado, fecha_inicio, fecha_fin, metodo) VALUES
(1, 2, 2, 10.00, 'activa', CURDATE(), DATE_ADD(CURDATE(), INTERVAL 30 DAY), 'simulado'),
(2, 4, 3, 25.00, 'activa', CURDATE(), DATE_ADD(CURDATE(), INTERVAL 30 DAY), 'simulado');

INSERT INTO categorias (id, nombre, icono) VALUES
(1, 'Ropa y moda', 'bi-bag'),
(2, 'Belleza',     'bi-flower1'),
(3, 'Tecnología',  'bi-laptop'),
(4, 'Alimentos',   'bi-basket'),
(5, 'Hogar',       'bi-house'),
(6, 'Librería',    'bi-book');

INSERT INTO productos (id, tienda_id, categoria_id, nombre, descripcion, precio, foto, stock, activo) VALUES
(1, 1, 1, 'Poncho de lana de oveja',
 'Poncho tejido a mano con lana de oveja, ideal para las noches frías del valle.', 120.00, 'prod_poncho.jpg', 7, 1),
(2, 1, 1, 'Chalina tejida a mano',
 'Chalina suave y abrigadora, disponible en varios colores.', 35.00, 'prod_chalina.jpg', 14, 1),
(3, 1, 1, 'Bolso artesanal de cuero',
 'Bolso de cuero trabajado por artesanos locales, con correa ajustable.', 90.00, 'prod_bolso.jpg', 5, 1),
(4, 1, 5, 'Manta tejida para sala',
 'Manta decorativa tejida en telar, 1.5 x 2 metros.', 65.00, 'prod_manta.jpg', 6, 1),
(5, 2, 3, 'Audífonos Bluetooth',
 'Audífonos inalámbricos con estuche de carga y hasta 8 horas de batería.', 79.90, 'prod_audifonos.jpg', 19, 1),
(6, 2, 3, 'Cargador rápido USB-C',
 'Cargador de 20W compatible con la mayoría de celulares modernos.', 45.00, 'prod_cargador.jpg', 30, 1),
(7, 2, 3, 'Mouse inalámbrico',
 'Mouse ergonómico inalámbrico de 2.4 GHz. ¡Quedan pocas unidades!', 39.90, 'prod_mouse.jpg', 3, 1),
(8, 2, 3, 'Parlante portátil',
 'Parlante Bluetooth resistente al agua, ideal para reuniones y paseos.', 110.00, 'prod_parlante.jpg', 10, 1),
(9, 3, 4, 'Miel de eucalipto 500 g',
 'Miel pura de eucalipto producida en Nuevo Imperial.', 28.00, 'prod_miel.jpg', 25, 1),
(10, 3, 4, 'Conserva de frutos del valle',
 'Conserva artesanal de frutos del valle, frasco de 350 g.', 18.50, 'prod_conserva.jpg', 12, 1);

INSERT INTO promociones (id, tienda_id, titulo, descuento, fecha_inicio, fecha_fin, activo) VALUES
(1, 1, '10% de descuento en chalinas', 10.00, '2026-11-01', '2026-12-31', 1),
(2, 2, '15% de descuento en audífonos', 15.00, '2026-11-15', '2026-12-15', 1);

-- Pedido de ejemplo ya entregado (Ana compró en Textiles Cañete)
INSERT INTO pedidos (id, cliente_id, tienda_id, fecha, estado, total, tipo_entrega, direccion, telefono, notas) VALUES
(1, 5, 1, '2026-11-20 10:30:00', 'entregado', 155.00, 'delivery',
 'Av. Mariscal Benavides 123, San Vicente', '999111222', 'Entregar por la tarde, por favor.');

INSERT INTO detalle_pedido (id, pedido_id, producto_id, cantidad, precio_unitario, subtotal) VALUES
(1, 1, 1, 1, 120.00, 120.00),
(2, 1, 2, 1,  35.00,  35.00);

-- Pedido de ejemplo pendiente de coordinación (Luis compró en TecnoCañete)
INSERT INTO pedidos (id, cliente_id, tienda_id, fecha, estado, total, tipo_entrega, direccion, telefono, notas) VALUES
(2, 6, 2, '2026-11-27 16:15:00', 'pendiente', 79.90, 'recojo',
 NULL, '988333444', 'Recojo en tienda el sábado.');

INSERT INTO detalle_pedido (id, pedido_id, producto_id, cantidad, precio_unitario, subtotal) VALUES
(3, 2, 5, 1, 79.90, 79.90);

INSERT INTO calificaciones (id, cliente_id, tienda_id, puntuacion, comentario, fecha) VALUES
(1, 5, 1, 5, 'Excelente calidad y muy amables. ¡Volveré a comprar!', '2026-11-22 09:00:00'),
(2, 6, 2, 4, 'Buena atención, el pedido llegó a tiempo.', '2026-11-24 18:30:00');

-- =====================================================================
--  FIN DEL SCRIPT
-- =====================================================================
