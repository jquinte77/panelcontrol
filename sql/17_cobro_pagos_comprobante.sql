-- Comprobante de imagen en los pagos de cobros recurrentes

USE panelcontrol;

ALTER TABLE cobro_pagos
  ADD COLUMN archivo VARCHAR(255) NULL AFTER nota,
  ADD COLUMN archivo_original VARCHAR(255) NULL AFTER archivo;
