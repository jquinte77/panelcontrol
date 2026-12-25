-- Permite registrar el pago antes de tener la factura

USE panelcontrol;

ALTER TABLE factura_pagos
  MODIFY factura_id INT UNSIGNED NULL;
