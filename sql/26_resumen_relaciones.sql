-- Relaciona cada abono del resumen con una factura o un cobro recurrente

USE panelcontrol;

ALTER TABLE resumen_banco_operaciones
  ADD COLUMN factura_id INT UNSIGNED NULL AFTER texto,
  ADD COLUMN cobro_id INT UNSIGNED NULL AFTER factura_id,
  ADD COLUMN relacion_origen VARCHAR(20) NULL AFTER cobro_id,
  ADD KEY idx_resumen_banco_operaciones_factura (factura_id),
  ADD KEY idx_resumen_banco_operaciones_cobro (cobro_id);
