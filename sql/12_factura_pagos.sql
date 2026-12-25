-- Comprobantes de pago enviados por el cliente para cada factura

USE panelcontrol;

CREATE TABLE IF NOT EXISTS factura_pagos (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  factura_id INT UNSIGNED NOT NULL,
  fecha_pago DATE NOT NULL,
  monto DECIMAL(12,2) NOT NULL,
  medio_pago VARCHAR(40) NOT NULL,
  nota VARCHAR(255) NULL,
  archivo VARCHAR(255) NOT NULL,
  archivo_original VARCHAR(255) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uk_factura_pagos_factura (factura_id),
  CONSTRAINT fk_factura_pagos_factura
    FOREIGN KEY (factura_id) REFERENCES facturas (id)
    ON UPDATE CASCADE
    ON DELETE CASCADE,
  CONSTRAINT chk_factura_pagos_monto CHECK (monto > 0)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;
