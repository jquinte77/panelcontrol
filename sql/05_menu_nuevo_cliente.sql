-- Opción de menú para registrar un cliente

USE panelcontrol;

INSERT INTO opcionesmenu
  (padre_id, tipo, codigo, titulo, descripcion, url, icono, orden, nivel, activo, visible)
SELECT id, 'opcion', 'clientes_nuevo', 'Nuevo cliente', 'Registrar un cliente', 'cliente_form.php', 'bi-person-plus', 2, 1, 1, 1
FROM opcionesmenu
WHERE codigo = 'cat_clientes'
  AND NOT EXISTS (SELECT 1 FROM opcionesmenu WHERE codigo = 'clientes_nuevo');
