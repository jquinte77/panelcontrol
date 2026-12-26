-- Constancias de pago enviadas por el cliente

USE panelcontrol;

CREATE TABLE IF NOT EXISTS cobro_constancias (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  cobro_id INT UNSIGNED NOT NULL,
  cliente_id INT UNSIGNED NOT NULL,
  fecha_pago DATE NOT NULL,
  monto DECIMAL(12,2) NOT NULL,
  medio_pago VARCHAR(40) NOT NULL,
  nota VARCHAR(255) NULL,
  archivo VARCHAR(255) NOT NULL,
  archivo_original VARCHAR(255) NOT NULL,
  estado VARCHAR(20) NOT NULL DEFAULT 'pendiente',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_cobro_constancias_cobro (cobro_id),
  KEY idx_cobro_constancias_cliente (cliente_id),
  KEY idx_cobro_constancias_estado (estado),
  CONSTRAINT fk_cobro_constancias_cobro
    FOREIGN KEY (cobro_id) REFERENCES cobros (id)
    ON UPDATE CASCADE
    ON DELETE CASCADE,
  CONSTRAINT fk_cobro_constancias_cliente
    FOREIGN KEY (cliente_id) REFERENCES clientes (id)
    ON UPDATE CASCADE
    ON DELETE CASCADE,
  CONSTRAINT chk_cobro_constancias_monto CHECK (monto > 0)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

INSERT INTO opcionesmenu
  (padre_id, tipo, codigo, titulo, descripcion, url, icono, orden, nivel, activo, visible)
SELECT id, 'opcion', 'pagos_constancia', 'Constancia de pago', 'Enlace para que el cliente envíe su constancia de pago', 'cliente_constancia.php', 'bi-receipt', 4, 1, 1, 1
FROM opcionesmenu
WHERE codigo = 'cat_pagos'
  AND NOT EXISTS (SELECT 1 FROM opcionesmenu WHERE codigo = 'pagos_constancia');
