-- Panel de control de pagos recurrentes
-- Base de datos: panelcontrol
-- Tabla: clientes

CREATE DATABASE IF NOT EXISTS panelcontrol
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE panelcontrol;

CREATE TABLE IF NOT EXISTS clientes (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  ruc CHAR(11) NOT NULL,
  razon_social VARCHAR(255) NOT NULL,
  telefono VARCHAR(20) NULL,
  correo VARCHAR(255) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uk_clientes_ruc (ruc),
  KEY idx_clientes_razon_social (razon_social)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;
