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
        ? '<li><a class="dropdown-item" href="' + escaparHtml(base + 'factura_pago.php?id=' + id) + '"><i class="bi bi-paperclip me-2"></i>Ver comprobantes</a></li>'
        : '';

      return '<tr>'
        + '<td class="col-fecha">' + escaparHtml(factura.fecha) + '</td>'
        + '<td>' + escaparHtml(factura.serie_numero) + '</td>'
        + '<td>' + escaparHtml(factura.cliente) + '</td>'
        + '<td>' + escaparHtml(factura.documento) + '</td>'
        + '<td class="col-moneda">' + escaparHtml(factura.moneda) + '</td>'
        + '<td class="text-end col-importe">' + escaparHtml(factura.importe) + '</td>'
        + '<td>' + pago + '</td>'
        + '<td class="text-end acciones-registro">'
        + '<div class="dropdown">'
        + '<button type="button" class="btn btn-outline-secondary btn-sm" data-bs-toggle="dropdown" data-bs-popper-config=\'{"strategy":"fixed"}\' aria-expanded="false" title="Acciones"><i class="bi bi-three-dots-vertical"></i></button>'
        + '<ul class="dropdown-menu dropdown-menu-end">'
        + '<li><a class="dropdown-item" href="' + escaparHtml(base + 'factura_ver.php?id=' + id) + '"><i class="bi bi-eye me-2"></i>Ver factura</a></li>'
        + '<li><button type="button" class="dropdown-item btn-detalle-factura" data-detalle="' + escaparHtml(detalleId) + '" data-items="' + escaparHtml(base + 'factura_items.php?id=' + id) + '" aria-expanded="false" aria-controls="' + escaparHtml(detalleId) + '"><i class="bi bi-list-ul me-2"></i>Ver contenido vendido</button></li>'
        + '<li><a class="dropdown-item" href="' + escaparHtml(base + 'factura_pdf_enlace.php?id=' + id) + '"><i class="bi bi-file-earmark-pdf me-2"></i>PDF y enlace</a></li>'
        + '<li><a class="dropdown-item" href="' + escaparHtml(base + 'factura_pago.php?id=' + id) + '"><i class="bi bi-cash-coin me-2"></i>' + (estadoPago === 'pagado' ? 'Ver pagos' : 'Registrar pago') + '</a></li>'
        + comprobante
        + '</ul></div>'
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
    actualizarOrdenCobros(datos.orden || 'vence', datos.dir || 'asc');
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
          + '</form> '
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
        + '<button type="button" class="btn btn-outline-danger btn-sm" data-bs-toggle="modal" data-bs-target="#modalEliminarCobro" data-id="' + escaparHtml(cobro.id) + '" data-nombre="' + escaparHtml(cobro.nombre) + '" data-pagos="' + (cobro.tiene_pagos ? '1' : '0') + '" title="Eliminar"><i class="bi bi-trash"></i></button>'
        + '</td></tr>';
    }).join('');
  }

  function actualizarOrdenCobros(orden, dir) {
    const tabla = document.querySelector('.tabla-cobros-listado');
    if (!tabla) {
      return;
    }

    tabla.querySelectorAll('th[aria-sort]').forEach(function (celda) {
      const boton = celda.querySelector('[data-orden]');
      const clave = boton?.getAttribute('data-orden') || '';
      const activa = clave === orden;
      const icono = boton?.querySelector('i');
      celda.setAttribute('aria-sort', activa ? (dir === 'desc' ? 'descending' : 'ascending') : 'none');
      boton?.classList.toggle('activo', activa);
      if (icono) {
        icono.className = 'bi ' + (!activa ? 'bi-arrow-down-up' : (dir === 'desc' ? 'bi-sort-down' : 'bi-sort-up'));
      }
    });
  }

  function iniciarOrdenCobros() {
    const tabla = document.querySelector('.tabla-cobros-listado');
    const formulario = document.querySelector('.formulario-listado-ajax[data-listado="cobros"]');
    if (!tabla || !formulario || tabla.getAttribute('data-orden-listo') === '1') {
      return;
    }

    tabla.setAttribute('data-orden-listo', '1');
    tabla.querySelectorAll('[data-orden]').forEach(function (boton) {
      boton.addEventListener('click', function () {
        const campo = boton.getAttribute('data-orden') || 'vence';
        const ordenActual = formulario.querySelector('[name="orden"]');
        const dirActual = formulario.querySelector('[name="dir"]');
        let dir = 'asc';
        if (ordenActual && ordenActual.value === campo) {
          dir = dirActual && dirActual.value === 'asc' ? 'desc' : 'asc';
        }
        if (ordenActual) {
          ordenActual.value = campo;
        }
        if (dirActual) {
          dirActual.value = dir;
        }
        enviarListado(formulario, false, false);
      });
    });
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
        if (listado === 'facturas' || listado === 'cobros') {
          const anio = formulario.querySelector('#anio');
          const mes = formulario.querySelector('#mes');
          if (anio) {
            anio.value = String(new Date().getFullYear());
          }
          if (mes) {
            mes.value = String(new Date().getMonth() + 1);
          }
        }
        if (listado === 'cobros') {
          const orden = formulario.querySelector('[name="orden"]');
          const dir = formulario.querySelector('[name="dir"]');
          if (orden) {
            orden.value = 'vence';
          }
          if (dir) {
            dir.value = 'asc';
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
      if ((formulario.getAttribute('data-listado') || '') === 'cobros') {
        iniciarOrdenCobros();
      }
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
