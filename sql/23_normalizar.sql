-- Quita datos repetidos: el cliente de la constancia, el total pagado,
-- la etiqueta del periodo y el último destinatario/asunto del aviso.

USE panelcontrol;

ALTER TABLE cobro_constancias
  DROP FOREIGN KEY fk_cobro_constancias_cliente;

ALTER TABLE cobro_constancias
  DROP INDEX idx_cobro_constancias_cliente;

ALTER TABLE cobro_constancias
  DROP COLUMN cliente_id;

ALTER TABLE cobros
  DROP COLUMN monto_pagado,
  DROP COLUMN periodo_etiqueta,
  DROP COLUMN destinatario_aviso,
  DROP COLUMN asunto_aviso;

UPDATE facturas f
INNER JOIN clientes c ON c.ruc = f.cliente_documento
SET f.cliente_id = c.id
WHERE f.cliente_id IS NULL;
