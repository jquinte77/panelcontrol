-- Estados de cuenta del banco: cada línea del PDF queda como un registro

USE panelcontrol;

CREATE TABLE IF NOT EXISTS estados_cuenta (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  archivo VARCHAR(255) NOT NULL,
  archivo_original VARCHAR(255) NOT NULL,
  hash_sha256 CHAR(64) NOT NULL,
  paginas SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  total_lineas INT UNSIGNED NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uk_estados_cuenta_hash (hash_sha256)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS estado_cuenta_lineas (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  estado_id INT UNSIGNED NOT NULL,
  pagina SMALLINT UNSIGNED NOT NULL,
  numero_linea INT UNSIGNED NOT NULL,
  texto VARCHAR(1000) NOT NULL,
  fecha DATE NULL,
  fecha_valor DATE NULL,
  descripcion VARCHAR(500) NULL,
  monto DECIMAL(14,2) NULL,
  cargo DECIMAL(14,2) NULL,
  abono DECIMAL(14,2) NULL,
  saldo DECIMAL(14,2) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_estado_cuenta_lineas_estado (estado_id, pagina, numero_linea),
  CONSTRAINT fk_estado_cuenta_lineas_estado
    FOREIGN KEY (estado_id) REFERENCES estados_cuenta (id)
    ON UPDATE CASCADE
    ON DELETE CASCADE
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

INSERT INTO opcionesmenu
  (padre_id, tipo, codigo, titulo, descripcion, url, icono, orden, nivel, activo, visible)
SELECT NULL, 'categoria', 'cat_banco', 'Banco', 'Estados de cuenta del banco', NULL, 'bi-bank', 4, 0, 1, 1
WHERE NOT EXISTS (SELECT 1 FROM opcionesmenu WHERE codigo = 'cat_banco');

UPDATE opcionesmenu
SET orden = 5
WHERE codigo = 'cat_mantenimiento' AND orden < 5;

INSERT INTO opcionesmenu
  (padre_id, tipo, codigo, titulo, descripcion, url, icono, orden, nivel, activo, visible)
SELECT id, 'opcion', 'banco_estado_cuenta', 'Estado de cuenta', 'Subir el PDF del banco y convertirlo en registros', 'estado_cuenta.php', 'bi-file-earmark-pdf', 1, 1, 1, 1
FROM opcionesmenu
WHERE codigo = 'cat_banco'
  AND NOT EXISTS (SELECT 1 FROM opcionesmenu WHERE codigo = 'banco_estado_cuenta');
