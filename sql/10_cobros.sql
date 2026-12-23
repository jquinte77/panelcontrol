-- Cobros por periodo, avisos por correo y pagos registrados

USE panelcontrol;

CREATE TABLE IF NOT EXISTS cobros (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  plan_id INT UNSIGNED NOT NULL,
  cliente_id INT UNSIGNED NOT NULL,
  concepto VARCHAR(255) NOT NULL,
  periodo_inicio DATE NOT NULL,
  periodo_fin DATE NOT NULL,
  periodo_etiqueta VARCHAR(80) NOT NULL,
  monto DECIMAL(12,2) NOT NULL,
  moneda CHAR(3) NOT NULL DEFAULT 'PEN',
  monto_pagado DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  fecha_aviso DATE NOT NULL,
  fecha_vencimiento DATE NOT NULL,
  estado ENUM('pendiente', 'avisado', 'parcial', 'pagado', 'vencido') NOT NULL DEFAULT 'pendiente',
  fecha_solicitud DATETIME NULL,
  fecha_recordatorio DATETIME NULL,
  fecha_mora DATETIME NULL,
  destinatario_aviso VARCHAR(255) NULL,
  asunto_aviso VARCHAR(255) NULL,
  ultimo_error_aviso VARCHAR(255) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uk_cobros_plan_vencimiento (plan_id, fecha_vencimiento),
  KEY idx_cobros_cliente (cliente_id),
  KEY idx_cobros_estado (estado),
  KEY idx_cobros_vencimiento (fecha_vencimiento),
  CONSTRAINT fk_cobros_plan
    FOREIGN KEY (plan_id) REFERENCES planes_cobro (id)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,
  CONSTRAINT fk_cobros_cliente
    FOREIGN KEY (cliente_id) REFERENCES clientes (id)
    ON UPDATE CASCADE
    ON DELETE RESTRICT
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS cobro_avisos (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  cobro_id INT UNSIGNED NOT NULL,
  tipo ENUM('solicitud', 'recordatorio', 'mora') NOT NULL,
  destinatario VARCHAR(255) NULL,
  asunto VARCHAR(255) NOT NULL,
  resultado ENUM('enviado', 'fallido', 'sin_correo') NOT NULL,
  detalle VARCHAR(255) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_cobro_avisos_cobro (cobro_id),
  CONSTRAINT fk_cobro_avisos_cobro
    FOREIGN KEY (cobro_id) REFERENCES cobros (id)
    ON UPDATE CASCADE
    ON DELETE CASCADE
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS cobro_pagos (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  cobro_id INT UNSIGNED NOT NULL,
  factura_id INT UNSIGNED NULL,
  fecha_pago DATE NOT NULL,
  monto DECIMAL(12,2) NOT NULL,
  medio_pago VARCHAR(40) NOT NULL,
  nota VARCHAR(255) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_cobro_pagos_cobro (cobro_id),
  KEY idx_cobro_pagos_factura (factura_id),
  CONSTRAINT fk_cobro_pagos_cobro
    FOREIGN KEY (cobro_id) REFERENCES cobros (id)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,
  CONSTRAINT fk_cobro_pagos_factura
    FOREIGN KEY (factura_id) REFERENCES facturas (id)
    ON UPDATE CASCADE
    ON DELETE SET NULL,
  CONSTRAINT chk_cobro_pagos_monto CHECK (monto > 0)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS proceso_cobros (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  origen VARCHAR(20) NOT NULL,
  generados INT NOT NULL DEFAULT 0,
  avisos_enviados INT NOT NULL DEFAULT 0,
  avisos_fallidos INT NOT NULL DEFAULT 0,
  vencidos INT NOT NULL DEFAULT 0,
  detalle VARCHAR(255) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;
