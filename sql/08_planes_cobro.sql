-- Plan de cobro de cada cliente recurrente, previo a generar periodos o avisos

USE panelcontrol;

CREATE TABLE IF NOT EXISTS planes_cobro (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  cliente_id INT UNSIGNED NOT NULL,
  concepto VARCHAR(255) NOT NULL,
  monto DECIMAL(12,2) NOT NULL,
  moneda CHAR(3) NOT NULL DEFAULT 'PEN',
  periodicidad ENUM('mensual', 'trimestral', 'semestral', 'anual') NOT NULL,
  dia_vencimiento TINYINT UNSIGNED NOT NULL,
  fecha_inicio DATE NOT NULL,
  dias_aviso TINYINT UNSIGNED NOT NULL DEFAULT 5,
  estado ENUM('activo', 'pausado', 'cancelado') NOT NULL DEFAULT 'activo',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_planes_cliente (cliente_id),
  KEY idx_planes_estado (estado),
  KEY idx_planes_concepto (concepto),
  CONSTRAINT fk_planes_cliente
    FOREIGN KEY (cliente_id) REFERENCES clientes (id)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,
  CONSTRAINT chk_planes_monto CHECK (monto > 0),
  CONSTRAINT chk_planes_dia CHECK (dia_vencimiento BETWEEN 1 AND 31),
  CONSTRAINT chk_planes_aviso CHECK (dias_aviso BETWEEN 0 AND 60)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;
