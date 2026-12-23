-- Opción de menú para subir facturas ZIP

USE panelcontrol;

INSERT INTO opcionesmenu
  (padre_id, tipo, codigo, titulo, descripcion, url, icono, orden, nivel, activo, visible)
SELECT id, 'opcion', 'facturas_zip', 'Facturas ZIP', 'Subir facturas emitidas a clientes', 'facturas.php', 'bi-file-earmark-zip', 3, 1, 1, 1
FROM opcionesmenu
WHERE codigo = 'cat_clientes'
  AND NOT EXISTS (SELECT 1 FROM opcionesmenu WHERE codigo = 'facturas_zip');
