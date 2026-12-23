-- Facturas emitidas a clientes, leídas desde el XML del ZIP

USE panelcontrol;

CREATE TABLE IF NOT EXISTS facturas (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  cliente_id INT UNSIGNED NULL,
  archivo_zip VARCHAR(255) NOT NULL,
  archivo_xml VARCHAR(255) NULL,
  tipo_documento CHAR(2) NOT NULL,
  serie_numero VARCHAR(20) NOT NULL,
  fecha_emision DATE NOT NULL,
  hora_emision TIME NULL,
  moneda CHAR(3) NOT NULL DEFAULT 'PEN',
  forma_pago VARCHAR(40) NULL,
  emisor_ruc VARCHAR(15) NOT NULL,
  emisor_razon_social VARCHAR(255) NOT NULL,
  cliente_documento VARCHAR(15) NOT NULL,
  cliente_razon_social VARCHAR(255) NOT NULL,
  cliente_direccion VARCHAR(255) NULL,
  gravado DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  igv DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  total DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  nota VARCHAR(255) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uk_facturas_comprobante (emisor_ruc, tipo_documento, serie_numero),
  KEY idx_facturas_cliente (cliente_id),
  KEY idx_facturas_fecha (fecha_emision),
  KEY idx_facturas_cliente_documento (cliente_documento),
  CONSTRAINT fk_facturas_cliente
    FOREIGN KEY (cliente_id) REFERENCES clientes (id)
    ON UPDATE CASCADE
    ON DELETE SET NULL
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS factura_items (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  factura_id INT UNSIGNED NOT NULL,
  item INT UNSIGNED NOT NULL,
  codigo VARCHAR(50) NULL,
  descripcion VARCHAR(500) NOT NULL,
  unidad VARCHAR(10) NULL,
  cantidad DECIMAL(12,4) NOT NULL DEFAULT 0.0000,
  valor_unitario DECIMAL(12,4) NOT NULL DEFAULT 0.0000,
  precio_unitario DECIMAL(12,4) NOT NULL DEFAULT 0.0000,
  igv DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  total DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (id),
  KEY idx_factura_items_factura (factura_id),
  CONSTRAINT fk_factura_items_factura
    FOREIGN KEY (factura_id) REFERENCES facturas (id)
    ON UPDATE CASCADE
    ON DELETE CASCADE
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;
