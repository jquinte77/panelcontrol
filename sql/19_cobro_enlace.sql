-- Enlace del aviso de pago para identificar el cobro del cliente

USE panelcontrol;

ALTER TABLE cobros
  ADD COLUMN enlace_token VARCHAR(32) NULL AFTER asunto_aviso,
  ADD UNIQUE KEY uk_cobros_enlace (enlace_token);
