-- Resumen de operaciones del banco: cada movimiento queda en su propia tabla

USE panelcontrol;

CREATE TABLE IF NOT EXISTS resumenes_banco (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  archivo VARCHAR(255) NOT NULL,
  archivo_original VARCHAR(255) NOT NULL,
  hash_sha256 CHAR(64) NOT NULL,
  paginas SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  total_operaciones INT UNSIGNED NOT NULL DEFAULT 0,
  fecha_desde DATE NULL,
  fecha_hasta DATE NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uk_resumenes_banco_hash (hash_sha256)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS resumen_banco_operaciones (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  resumen_id INT UNSIGNED NOT NULL,
  pagina SMALLINT UNSIGNED NOT NULL,
  numero INT UNSIGNED NOT NULL,
  fecha DATE NULL,
  descripcion VARCHAR(500) NULL,
  causal VARCHAR(20) NULL,
  moneda VARCHAR(10) NULL,
  monto DECIMAL(14,2) NULL,
  cargo DECIMAL(14,2) NULL,
  abono DECIMAL(14,2) NULL,
  hora VARCHAR(8) NULL,
  nro_operacion VARCHAR(20) NULL,
  cuenta VARCHAR(40) NULL,
  nombre VARCHAR(180) NULL,
  texto VARCHAR(1000) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_resumen_banco_operaciones_resumen (resumen_id, fecha, numero),
  CONSTRAINT fk_resumen_banco_operaciones_resumen
    FOREIGN KEY (resumen_id) REFERENCES resumenes_banco (id)
    ON UPDATE CASCADE
    ON DELETE CASCADE
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

INSERT INTO opcionesmenu
  (padre_id, tipo, codigo, titulo, descripcion, url, icono, orden, nivel, activo, visible)
SELECT id, 'opcion', 'banco_resumen', 'Resumen', 'Subir el resumen de operaciones del banco y guardarlo en tablas propias', 'resumen_banco.php', 'bi-journal-text', 2, 1, 1, 1
FROM opcionesmenu
WHERE codigo = 'cat_banco'
  AND NOT EXISTS (SELECT 1 FROM opcionesmenu WHERE codigo = 'banco_resumen');
