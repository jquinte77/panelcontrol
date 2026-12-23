-- Opciones de menú para el plan de cobro

USE panelcontrol;

UPDATE opcionesmenu
SET orden = 3
WHERE codigo = 'pagos_recurrentes';

INSERT INTO opcionesmenu
  (padre_id, tipo, codigo, titulo, descripcion, url, icono, orden, nivel, activo, visible)
SELECT id, 'opcion', 'planes_listado', 'Planes de cobro', 'Planes de cobro de cada cliente', 'planes.php', 'bi-calendar2-check', 1, 1, 1, 1
FROM opcionesmenu
WHERE codigo = 'cat_pagos'
  AND NOT EXISTS (SELECT 1 FROM opcionesmenu WHERE codigo = 'planes_listado');

INSERT INTO opcionesmenu
  (padre_id, tipo, codigo, titulo, descripcion, url, icono, orden, nivel, activo, visible)
SELECT id, 'opcion', 'planes_nuevo', 'Nuevo plan', 'Registrar un plan de cobro', 'plan_form.php', 'bi-plus-circle', 2, 1, 1, 1
FROM opcionesmenu
WHERE codigo = 'cat_pagos'
  AND NOT EXISTS (SELECT 1 FROM opcionesmenu WHERE codigo = 'planes_nuevo');
