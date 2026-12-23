-- El listado de pagos recurrentes pasa a mostrar los cobros del periodo

USE panelcontrol;

UPDATE opcionesmenu
SET titulo = 'Pagos recurrentes',
    descripcion = 'Cobros del periodo, avisos y pagos',
    url = 'pagos.php'
WHERE codigo = 'pagos_recurrentes';
