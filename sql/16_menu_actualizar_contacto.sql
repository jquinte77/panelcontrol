-- Enlace para que el cliente actualice teléfono y correo

USE panelcontrol;

INSERT INTO opcionesmenu
  (padre_id, tipo, codigo, titulo, descripcion, url, icono, orden, nivel, activo, visible)
SELECT id, 'opcion', 'clientes_contacto', 'Actualizar contacto', 'Enlace para que el cliente actualice teléfono y correo', 'cliente_contacto.php', 'bi-telephone', 4, 1, 1, 1
FROM opcionesmenu
WHERE codigo = 'cat_clientes'
  AND NOT EXISTS (SELECT 1 FROM opcionesmenu WHERE codigo = 'clientes_contacto');
