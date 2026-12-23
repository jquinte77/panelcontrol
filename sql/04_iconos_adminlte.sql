-- Actualiza los iconos del menú a clases de Bootstrap Icons (AdminLTE 4)

USE panelcontrol;

UPDATE opcionesmenu SET icono = 'bi-house' WHERE codigo = 'cat_inicio';
UPDATE opcionesmenu SET icono = 'bi-people' WHERE codigo = 'cat_clientes';
UPDATE opcionesmenu SET icono = 'bi-credit-card' WHERE codigo = 'cat_pagos';
UPDATE opcionesmenu SET icono = 'bi-speedometer2' WHERE codigo = 'dashboard';
UPDATE opcionesmenu SET icono = 'bi-list-ul' WHERE codigo = 'clientes_listado';
UPDATE opcionesmenu SET icono = 'bi-arrow-repeat' WHERE codigo = 'pagos_recurrentes';
