-- Una factura puede tener varios pagos y varios comprobantes

USE panelcontrol;

ALTER TABLE factura_pagos
  ADD INDEX idx_factura_pagos_factura (factura_id);

ALTER TABLE factura_pagos
  DROP INDEX uk_factura_pagos_factura;
