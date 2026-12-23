-- Panel de control de pagos recurrentes
-- Tabla: usuarios (acceso a la aplicación)

USE panelcontrol;

CREATE TABLE IF NOT EXISTS usuarios (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  usuario VARCHAR(50) NOT NULL,
  nombre VARCHAR(120) NOT NULL,
  correo VARCHAR(255) NULL,
  password_hash VARCHAR(255) NOT NULL,
  activo TINYINT(1) NOT NULL DEFAULT 1,
  ultimo_acceso TIMESTAMP NULL DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uk_usuarios_usuario (usuario),
  UNIQUE KEY uk_usuarios_correo (correo)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

INSERT INTO usuarios (usuario, nombre, correo, password_hash, activo)
SELECT 'admin', 'Administrador', 'admin@saygeperu.local',
       '$2y$10$oLAJt/iTofR1XLa1THYcQeu2gFB/BKovcATuVmNDaledrzsMSKmOq', 1
WHERE NOT EXISTS (
  SELECT 1 FROM usuarios WHERE usuario = 'admin'
);
