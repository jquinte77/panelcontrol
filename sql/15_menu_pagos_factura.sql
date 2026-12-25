-- Opción de menú para registrar el pago y relacionar la factura después

USE panelcontrol;

INSERT INTO opcionesmenu
  (padre_id, tipo, codigo, titulo, descripcion, url, icono, orden, nivel, activo, visible)
SELECT padre_id, 'opcion', 'facturas_pagos', 'Pagos de facturas', 'Registrar el pago y relacionar la factura después', 'factura_pagos.php', 'bi-cash-coin', 4, 1, 1, 1
FROM opcionesmenu
WHERE codigo = 'facturas_zip'
  AND NOT EXISTS (SELECT 1 FROM opcionesmenu WHERE codigo = 'facturas_pagos');
