-- Panel de control de pagos recurrentes
-- Tabla: opcionesmenu (sidebar configurable)

USE panelcontrol;

CREATE TABLE IF NOT EXISTS opcionesmenu (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  padre_id INT UNSIGNED NULL,
  tipo ENUM('categoria', 'opcion') NOT NULL,
  codigo VARCHAR(50) NOT NULL,
  titulo VARCHAR(120) NOT NULL,
  descripcion VARCHAR(255) NULL,
  url VARCHAR(255) NULL,
  icono VARCHAR(50) NULL,
  orden INT NOT NULL DEFAULT 0,
  nivel TINYINT UNSIGNED NOT NULL DEFAULT 0,
  activo TINYINT(1) NOT NULL DEFAULT 1,
  visible TINYINT(1) NOT NULL DEFAULT 1,
  abre_nueva_pestana TINYINT(1) NOT NULL DEFAULT 0,
  permiso VARCHAR(50) NULL,
  css_clase VARCHAR(80) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uk_opcionesmenu_codigo (codigo),
  KEY idx_opcionesmenu_padre (padre_id),
  KEY idx_opcionesmenu_orden (tipo, orden),
  CONSTRAINT fk_opcionesmenu_padre
    FOREIGN KEY (padre_id) REFERENCES opcionesmenu (id)
    ON UPDATE CASCADE
    ON DELETE CASCADE
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

INSERT INTO opcionesmenu
  (padre_id, tipo, codigo, titulo, descripcion, url, icono, orden, nivel, activo, visible)
SELECT NULL, 'categoria', 'cat_inicio', 'Inicio', 'Accesos principales del panel', NULL, 'home', 1, 0, 1, 1
WHERE NOT EXISTS (SELECT 1 FROM opcionesmenu WHERE codigo = 'cat_inicio');

INSERT INTO opcionesmenu
  (padre_id, tipo, codigo, titulo, descripcion, url, icono, orden, nivel, activo, visible)
SELECT NULL, 'categoria', 'cat_clientes', 'Clientes', 'Gestión de clientes', NULL, 'users', 2, 0, 1, 1
WHERE NOT EXISTS (SELECT 1 FROM opcionesmenu WHERE codigo = 'cat_clientes');

INSERT INTO opcionesmenu
  (padre_id, tipo, codigo, titulo, descripcion, url, icono, orden, nivel, activo, visible)
SELECT NULL, 'categoria', 'cat_pagos', 'Pagos', 'Control de pagos recurrentes', NULL, 'card', 3, 0, 1, 1
WHERE NOT EXISTS (SELECT 1 FROM opcionesmenu WHERE codigo = 'cat_pagos');

INSERT INTO opcionesmenu
  (padre_id, tipo, codigo, titulo, descripcion, url, icono, orden, nivel, activo, visible)
SELECT id, 'opcion', 'dashboard', 'Dashboard', 'Regresar al panel principal', 'index.php', 'dashboard', 1, 1, 1, 1
FROM opcionesmenu
WHERE codigo = 'cat_inicio'
  AND NOT EXISTS (SELECT 1 FROM opcionesmenu WHERE codigo = 'dashboard');

INSERT INTO opcionesmenu
  (padre_id, tipo, codigo, titulo, descripcion, url, icono, orden, nivel, activo, visible)
SELECT id, 'opcion', 'clientes_listado', 'Listado de clientes', 'Ver clientes registrados', 'clientes.php', 'list', 1, 1, 1, 1
FROM opcionesmenu
WHERE codigo = 'cat_clientes'
  AND NOT EXISTS (SELECT 1 FROM opcionesmenu WHERE codigo = 'clientes_listado');

INSERT INTO opcionesmenu
  (padre_id, tipo, codigo, titulo, descripcion, url, icono, orden, nivel, activo, visible)
SELECT id, 'opcion', 'pagos_recurrentes', 'Pagos recurrentes', 'Consultar pagos recurrentes', 'pagos.php', 'repeat', 1, 1, 1, 1
FROM opcionesmenu
WHERE codigo = 'cat_pagos'
  AND NOT EXISTS (SELECT 1 FROM opcionesmenu WHERE codigo = 'pagos_recurrentes');
