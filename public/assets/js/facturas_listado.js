document.addEventListener('DOMContentLoaded', function () {
  function escaparHtml(valor) {
    return String(valor ?? '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function htmlDetalle(items) {
    if (!Array.isArray(items) || items.length === 0) {
      return '<div class="detalle-venta-vacio">Esta factura no tiene detalle de venta.</div>';
    }

    const filas = items.map(function (item) {
      return '<tr>'
        + '<td>' + escaparHtml(item.item) + '</td>'
        + '<td>' + escaparHtml(item.descripcion) + '</td>'
        + '<td>' + escaparHtml(item.unidad) + '</td>'
        + '<td class="text-end">' + escaparHtml(item.cantidad) + '</td>'
        + '<td class="text-end">' + escaparHtml(item.precio_unitario) + '</td>'
        + '<td class="text-end">' + escaparHtml(item.total) + '</td>'
        + '</tr>';
    }).join('');

    return '<table class="table table-sm mb-0 tabla-detalle-venta">'
      + '<thead><tr><th>Ítem</th><th>Descripción</th><th>Unidad</th><th class="text-end">Cantidad</th><th class="text-end">Precio unit.</th><th class="text-end">Total</th></tr></thead>'
      + '<tbody>' + filas + '</tbody></table>';
  }

  async function asegurarDetalle(boton) {
    const detalleId = boton.getAttribute('data-detalle') || '';
    let detalle = document.getElementById(detalleId);
    if (detalle) {
      return detalle;
    }

    const fila = boton.closest('tr');
    if (!fila) {
      return null;
    }

    detalle = document.createElement('tr');
    detalle.className = 'fila-detalle-factura';
    detalle.id = detalleId;
    detalle.innerHTML = '<td colspan="8"><div class="detalle-venta-vacio">Cargando detalle...</div></td>';
    fila.after(detalle);

    try {
      const respuesta = await fetch(boton.getAttribute('data-items') || '', {
        headers: {
          Accept: 'application/json',
          'X-Requested-With': 'XMLHttpRequest',
        },
        credentials: 'same-origin',
      });
      const datos = await respuesta.json();
      detalle.innerHTML = '<td colspan="8">' + (datos.ok ? htmlDetalle(datos.items) : escaparHtml(datos.mensaje || 'No se pudo cargar el detalle.')) + '</td>';
    } catch (error) {
      detalle.innerHTML = '<td colspan="8"><div class="detalle-venta-vacio">No se pudo cargar el detalle.</div></td>';
    }

    return detalle;
  }

  document.addEventListener('click', async function (evento) {
    const boton = evento.target.closest('.btn-detalle-factura');
    if (!boton) {
      return;
    }

    const abierto = boton.getAttribute('aria-expanded') === 'true';
    if (abierto) {
      const detalle = document.getElementById(boton.getAttribute('data-detalle') || '');
      boton.setAttribute('aria-expanded', 'false');
      detalle?.remove();
      return;
    }

    boton.setAttribute('aria-expanded', 'true');
    const detalle = await asegurarDetalle(boton);
    detalle?.classList.remove('d-none');
  });
});
