-- Sección de mantenimiento: backups de base de datos y de archivos subidos

USE panelcontrol;

INSERT INTO opcionesmenu
  (padre_id, tipo, codigo, titulo, descripcion, url, icono, orden, nivel, activo, visible)
SELECT NULL, 'categoria', 'cat_mantenimiento', 'Mantenimiento', 'Copias de seguridad del sistema', NULL, 'bi-tools', 4, 0, 1, 1
WHERE NOT EXISTS (SELECT 1 FROM opcionesmenu WHERE codigo = 'cat_mantenimiento');

INSERT INTO opcionesmenu
  (padre_id, tipo, codigo, titulo, descripcion, url, icono, orden, nivel, activo, visible)
SELECT id, 'opcion', 'mantenimiento_backup_bd', 'Backup de base de datos', 'Generar y descargar una copia de la base de datos', 'backup_bd.php', 'bi-database-down', 1, 1, 1, 1
FROM opcionesmenu
WHERE codigo = 'cat_mantenimiento'
  AND NOT EXISTS (SELECT 1 FROM opcionesmenu WHERE codigo = 'mantenimiento_backup_bd');

INSERT INTO opcionesmenu
  (padre_id, tipo, codigo, titulo, descripcion, url, icono, orden, nivel, activo, visible)
SELECT id, 'opcion', 'mantenimiento_backup_uploads', 'Backup de archivos', 'Generar y descargar una copia de la carpeta uploads', 'backup_uploads.php', 'bi-folder-symlink', 2, 1, 1, 1
FROM opcionesmenu
WHERE codigo = 'cat_mantenimiento'
  AND NOT EXISTS (SELECT 1 FROM opcionesmenu WHERE codigo = 'mantenimiento_backup_uploads');
