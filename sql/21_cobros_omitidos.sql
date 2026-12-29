-- Periodos de cobro eliminados para que no se vuelvan a generar

USE panelcontrol;

CREATE TABLE IF NOT EXISTS cobros_omitidos (
  plan_id INT UNSIGNED NOT NULL,
  fecha_vencimiento DATE NOT NULL,
  cobro_id INT UNSIGNED NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (plan_id, fecha_vencimiento),
  KEY idx_cobros_omitidos_cobro (cobro_id),
  CONSTRAINT fk_cobros_omitidos_plan
    FOREIGN KEY (plan_id) REFERENCES planes_cobro (id)
    ON UPDATE CASCADE
    ON DELETE CASCADE
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;
