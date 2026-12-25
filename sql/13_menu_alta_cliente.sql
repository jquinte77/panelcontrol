-- Enlace para que el cliente se registre desde un formulario público

USE panelcontrol;

INSERT INTO opcionesmenu
  (padre_id, tipo, codigo, titulo, descripcion, url, icono, orden, nivel, activo, visible)
SELECT id, 'opcion', 'clientes_alta', 'Alta de clientes', 'Enlace para que el cliente se registre', 'cliente_alta.php', 'bi-link-45deg', 3, 1, 1, 1
FROM opcionesmenu
WHERE codigo = 'cat_clientes'
  AND NOT EXISTS (SELECT 1 FROM opcionesmenu WHERE codigo = 'clientes_alta');
