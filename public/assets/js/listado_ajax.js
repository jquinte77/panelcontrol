(function () {
  function escaparHtml(valor) {
    return String(valor ?? '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function filaVacia(columnas, texto) {
    return '<tr><td colspan="' + columnas + '" class="text-center text-secondary py-2">' + escaparHtml(texto) + '</td></tr>';
  }

  function pintarFacturas(datos) {
    const cuerpo = document.getElementById('cuerpoFacturas');
    const cantidad = document.getElementById('cantidadFacturas');
    const limpiar = document.getElementById('limpiarFacturasCaja');
    if (!cuerpo) {
      return;
    }

    if (cantidad) {
      cantidad.textContent = datos.cantidad || '';
    }
    if (limpiar) {
      limpiar.classList.toggle('d-none', !datos.mostrar_limpiar);
    }

    const facturas = Array.isArray(datos.facturas) ? datos.facturas : [];
    if (facturas.length === 0) {
      cuerpo.innerHTML = filaVacia(8, datos.vacio || 'No hay facturas.');
      return;
    }

    const formulario = document.querySelector('.formulario-listado-ajax[data-listado="facturas"]');
    const base = (formulario?.getAttribute('data-base') || formulario?.action || '').replace(/[^/]+$/, '');

    cuerpo.innerHTML = facturas.map(function (factura) {
      const id = String(factura.id || '');
      const detalleId = 'detalle-factura-' + id;
      const estadoPago = factura.estado_pago || (factura.pagado ? 'pagado' : 'pendiente');
      const pago = estadoPago === 'pagado'
        ? '<span class="badge text-bg-success">Pagado</span>'
        : (estadoPago === 'parcial'
          ? '<span class="badge text-bg-info">Parcial</span>'
          : '<span class="badge text-bg-warning">Pendiente</span>');
      const comprobante = factura.tiene_pagos || factura.pagado
        ? '<a class="btn btn-outline-primary btn-sm" href="' + escaparHtml(base + 'factura_pago.php?id=' + id) + '" title="Ver comprobantes"><i class="bi bi-paperclip"></i></a>'
        : '';

      return '<tr>'
        + '<td class="col-fecha">' + escaparHtml(factura.fecha) + '</td>'
        + '<td>' + escaparHtml(factura.serie_numero) + '</td>'
        + '<td>' + escaparHtml(factura.cliente) + '</td>'
        + '<td>' + escaparHtml(factura.documento) + '</td>'
        + '<td class="col-moneda">' + escaparHtml(factura.moneda) + '</td>'
        + '<td class="text-end col-importe">' + escaparHtml(factura.importe) + '</td>'
        + '<td>' + pago + '</td>'
        + '<td class="text-end">'
        + '<button type="button" class="btn btn-outline-primary btn-sm btn-detalle-factura" data-detalle="' + escaparHtml(detalleId) + '" data-items="' + escaparHtml(base + 'factura_items.php?id=' + id) + '" aria-expanded="false" aria-controls="' + escaparHtml(detalleId) + '" title="Ver contenido vendido"><i class="bi bi-chevron-down"></i></button> '
        + '<a class="btn btn-outline-secondary btn-sm" href="' + escaparHtml(base + 'factura_ver.php?id=' + id) + '" title="Ver"><i class="bi bi-eye"></i></a> '
        + '<a class="btn btn-outline-primary btn-sm" href="' + escaparHtml(base + 'factura_pdf_enlace.php?id=' + id) + '" title="Generar PDF y enviar enlace"><i class="bi bi-file-earmark-pdf"></i></a> '
        + '<a class="btn btn-outline-success btn-sm" href="' + escaparHtml(base + 'factura_pago.php?id=' + id) + '" title="' + (estadoPago === 'pagado' ? 'Ver pagos' : 'Registrar pago') + '"><i class="bi bi-cash-coin"></i></a> '
        + comprobante
        + '</td></tr>';
    }).join('');
  }

  function pintarClientes(datos) {
    const cuerpo = document.getElementById('cuerpoClientes');
    const cantidad = document.getElementById('cantidadClientes');
    const limpiar = document.getElementById('limpiarClientesCaja');
    if (!cuerpo) {
      return;
    }

    if (cantidad) {
      cantidad.textContent = datos.cantidad || '';
    }
    if (limpiar) {
      limpiar.classList.toggle('d-none', !datos.mostrar_limpiar);
    }

    const clientes = Array.isArray(datos.clientes) ? datos.clientes : [];
    if (clientes.length === 0) {
      cuerpo.innerHTML = filaVacia(5, datos.vacio || 'No hay clientes.');
      return;
    }

    cuerpo.innerHTML = clientes.map(function (cliente) {
      return '<tr>'
        + '<td>' + escaparHtml(cliente.ruc) + '</td>'
        + '<td>' + escaparHtml(cliente.razon_social) + '</td>'
        + '<td>' + escaparHtml(cliente.telefono) + '</td>'
        + '<td>' + escaparHtml(cliente.correo) + '</td>'
        + '<td class="text-end text-nowrap">'
        + '<a class="btn btn-outline-secondary btn-sm" href="' + escaparHtml(cliente.url_ver) + '" title="Ver"><i class="bi bi-eye"></i></a> '
        + '<a class="btn btn-outline-primary btn-sm" href="' + escaparHtml(cliente.url_editar) + '" title="Editar"><i class="bi bi-pencil"></i></a> '
        + '<button type="button" class="btn btn-outline-danger btn-sm" data-bs-toggle="modal" data-bs-target="#modalEliminar" data-id="' + escaparHtml(cliente.id) + '" data-nombre="' + escaparHtml(cliente.razon_social) + '" title="Eliminar"><i class="bi bi-trash"></i></button>'
        + '</td></tr>';
    }).join('');
  }

  function pintarCobros(datos) {
    const cuerpo = document.getElementById('cuerpoCobros');
    const cantidad = document.getElementById('cantidadCobros');
    const limpiar = document.getElementById('limpiarCobrosCaja');
    if (!cuerpo) {
      return;
    }

    if (cantidad) {
      cantidad.textContent = datos.cantidad || '';
    }
    if (limpiar) {
      limpiar.classList.toggle('d-none', !datos.mostrar_limpiar);
    }

    const cobros = Array.isArray(datos.cobros) ? datos.cobros : [];
    if (cobros.length === 0) {
      cuerpo.innerHTML = filaVacia(9, datos.vacio || 'No hay cobros.');
      return;
    }

    cuerpo.innerHTML = cobros.map(function (cobro) {
      const aviso = cobro.puede_avisar
        ? '<form method="post" action="' + escaparHtml(cobro.url_ver) + '" class="d-inline formulario-espera">'
          + '<input type="hidden" name="csrf_token" value="' + escaparHtml(cobro.csrf) + '">'
          + '<input type="hidden" name="id" value="' + escaparHtml(cobro.id) + '">'
          + '<input type="hidden" name="accion" value="aviso">'
          + '<input type="hidden" name="tipo" value="' + escaparHtml(cobro.tipo_aviso) + '">'
          + '<button type="submit" class="btn btn-outline-primary btn-sm" title="Enviar aviso"><i class="bi bi-envelope"></i></button>'
          + '</form>'
        : '';

      return '<tr>'
        + '<td><a href="' + escaparHtml(cobro.url_cliente) + '">' + escaparHtml(cobro.razon_social) + '</a></td>'
        + '<td>' + escaparHtml(cobro.concepto) + '</td>'
        + '<td>' + escaparHtml(cobro.periodo) + '</td>'
        + '<td>' + escaparHtml(cobro.monto) + '</td>'
        + '<td>' + escaparHtml(cobro.saldo) + '</td>'
        + '<td>' + escaparHtml(cobro.aviso) + '</td>'
        + '<td>' + escaparHtml(cobro.vence) + '</td>'
        + '<td><span class="badge ' + escaparHtml(cobro.clase_estado) + '">' + escaparHtml(cobro.estado) + '</span></td>'
        + '<td class="text-end text-nowrap">'
        + '<a class="btn btn-outline-secondary btn-sm" href="' + escaparHtml(cobro.url_ver) + '" title="Ver"><i class="bi bi-eye"></i></a> '
        + aviso
        + '</td></tr>';
    }).join('');
  }

  function pintarPlanes(datos) {
    const cuerpo = document.getElementById('cuerpoPlanes');
    const cantidad = document.getElementById('cantidadPlanes');
    const limpiar = document.getElementById('limpiarPlanesCaja');
    if (!cuerpo) {
      return;
    }

    if (cantidad) {
      cantidad.textContent = datos.cantidad || '';
    }
    if (limpiar) {
      limpiar.classList.toggle('d-none', !datos.mostrar_limpiar);
    }

    const planes = Array.isArray(datos.planes) ? datos.planes : [];
    if (planes.length === 0) {
      cuerpo.innerHTML = filaVacia(9, datos.vacio || 'No hay planes.');
      return;
    }

    cuerpo.innerHTML = planes.map(function (plan) {
      return '<tr>'
        + '<td><a href="' + escaparHtml(plan.url_cliente) + '">' + escaparHtml(plan.razon_social) + '</a></td>'
        + '<td>' + escaparHtml(plan.concepto) + '</td>'
        + '<td>' + escaparHtml(plan.monto) + '</td>'
        + '<td>' + escaparHtml(plan.periodicidad) + '</td>'
        + '<td>' + escaparHtml(plan.vence) + '</td>'
        + '<td>' + escaparHtml(plan.inicio) + '</td>'
        + '<td>' + escaparHtml(plan.aviso) + '</td>'
        + '<td><span class="badge ' + escaparHtml(plan.clase_estado) + '">' + escaparHtml(plan.estado) + '</span></td>'
        + '<td class="text-end text-nowrap">'
        + '<a class="btn btn-outline-secondary btn-sm" href="' + escaparHtml(plan.url_ver) + '" title="Ver"><i class="bi bi-eye"></i></a> '
        + '<a class="btn btn-outline-primary btn-sm" href="' + escaparHtml(plan.url_editar) + '" title="Editar"><i class="bi bi-pencil"></i></a>'
        + '</td></tr>';
    }).join('');
  }

  const pintores = {
    facturas: pintarFacturas,
    clientes: pintarClientes,
    cobros: pintarCobros,
    planes: pintarPlanes,
  };

  function actualizarFiltroEstados(formulario) {
    const boton = formulario.querySelector('.filtro-estados-boton');
    if (!boton) {
      return;
    }

    const marcados = Array.from(formulario.querySelectorAll('input[name="estado[]"]:checked'));
    if (marcados.length === 0) {
      boton.textContent = 'Todos los estados';
      return;
    }

    boton.textContent = marcados.map(function (casilla) {
      return (casilla.parentElement?.textContent || casilla.value).trim();
    }).join(', ');
  }

  function iniciarFiltroEstados(formulario) {
    if (!formulario.querySelector('.filtro-estados')) {
      return;
    }

    actualizarFiltroEstados(formulario);
    formulario.querySelectorAll('input[name="estado[]"]').forEach(function (casilla) {
      casilla.addEventListener('change', function () {
        actualizarFiltroEstados(formulario);
      });
    });
  }

  async function enviarListado(formulario, limpiar, inicial) {
    const listado = formulario.getAttribute('data-listado') || '';
    const pintor = pintores[listado];
    if (!pintor) {
      formulario.submit();
      return;
    }

    const datos = new FormData(formulario);
    datos.set('ajax', '1');
    if (inicial) {
      datos.delete('filtrar');
      datos.delete('limpiar');
    } else if (limpiar) {
      datos.set('limpiar', '1');
      datos.delete('filtrar');
    } else {
      datos.set('filtrar', '1');
      datos.delete('limpiar');
    }

    formulario.classList.add('opacity-50');

    try {
      const respuesta = await fetch(formulario.action, {
        method: 'POST',
        headers: {
          Accept: 'application/json',
          'X-Requested-With': 'XMLHttpRequest',
        },
        body: datos,
        credentials: 'same-origin',
      });
      const json = await respuesta.json();
      if (!json.ok) {
        window.alert(json.mensaje || 'No se pudo actualizar el listado.');
        return;
      }

      if (limpiar) {
        formulario.reset();
        formulario.querySelectorAll('input[name="estado[]"]').forEach(function (casilla) {
          casilla.checked = false;
        });
        actualizarFiltroEstados(formulario);
        if (listado === 'facturas') {
          const anio = formulario.querySelector('#anio');
          const mes = formulario.querySelector('#mes');
          if (anio) {
            anio.value = String(new Date().getFullYear());
          }
          if (mes) {
            mes.value = String(new Date().getMonth() + 1);
          }
        }
      }

      pintor(json);
    } catch (error) {
      formulario.submit();
    } finally {
      formulario.classList.remove('opacity-50');
    }
  }

  function iniciarListadosAjax() {
    document.querySelectorAll('.formulario-listado-ajax').forEach(function (formulario) {
      if (formulario.getAttribute('data-ajax-listo') === '1') {
        return;
      }
      formulario.setAttribute('data-ajax-listo', '1');
      iniciarFiltroEstados(formulario);
      formulario.addEventListener('submit', function (evento) {
        evento.preventDefault();
        enviarListado(formulario, evento.submitter?.name === 'limpiar', false);
      });
      if (formulario.getAttribute('data-carga-inicial') === '1') {
        enviarListado(formulario, false, true);
      }
    });
  }

  window.iniciarListadosAjax = iniciarListadosAjax;

  document.addEventListener('DOMContentLoaded', function () {
    iniciarListadosAjax();

    document.addEventListener('submit', function (evento) {
      const formulario = evento.target;
      if (!(formulario instanceof HTMLFormElement) || !formulario.classList.contains('formulario-espera')) {
        return;
      }

      const estadoEspera = document.getElementById('estadoEspera');
      if (!estadoEspera) {
        return;
      }

      estadoEspera.hidden = false;
      estadoEspera.classList.add('activo');
      document.body.classList.add('espera-activa');
    });
  });
})();
