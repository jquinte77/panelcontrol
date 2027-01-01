(function () {
  let peticionActual = 0;

  const fragmentoActual = function () {
    return document.getElementById('fragmentoPanel');
  };

  const mismaOrigen = function (url) {
    try {
      return new URL(url, window.location.href).origin === window.location.origin;
    } catch (error) {
      return false;
    }
  };

  const esArchivoDirecto = function (url) {
    return /(?:factura_pdf_archivo|factura_pago_archivo|cobro_pago_archivo|constancia_archivo|backup_descargar|estado_cuenta_archivo|resumen_banco_archivo)\.php/i.test(url)
      || /\.(pdf|zip|jpg|jpeg|png)(?:$|\?)/i.test(url);
  };

  const debeIgnorarEnlace = function (enlace, evento) {
    if (!enlace || evento.defaultPrevented || evento.button !== 0 || evento.metaKey || evento.ctrlKey || evento.shiftKey || evento.altKey) {
      return true;
    }
    if (enlace.target && enlace.target !== '_self') {
      return true;
    }
    const hrefAttr = enlace.getAttribute('href') || '';
    if (enlace.hasAttribute('download') || hrefAttr === '#' || hrefAttr.startsWith('#') || hrefAttr.startsWith('javascript:')) {
      return true;
    }
    const href = enlace.href || '';
    if (!mismaOrigen(href) || href.includes('logout.php') || href.includes('login.php') || esArchivoDirecto(href)) {
      return true;
    }
    return false;
  };

  const marcarMenu = function (menuUrl) {
    const actual = (menuUrl || '').split('?')[0].split('/').pop();
    document.querySelectorAll('.sidebar-menu .nav-link').forEach(function (enlace) {
      const destino = (enlace.getAttribute('href') || '').split('?')[0].split('/').pop();
      enlace.classList.toggle('active', destino !== '' && destino === actual);
    });
  };

  const ejecutarScripts = function (contenedor) {
    contenedor.querySelectorAll('script').forEach(function (scriptViejo) {
      const scriptNuevo = document.createElement('script');
      Array.from(scriptViejo.attributes).forEach(function (atributo) {
        scriptNuevo.setAttribute(atributo.name, atributo.value);
      });
      scriptNuevo.textContent = scriptViejo.textContent;
      scriptViejo.replaceWith(scriptNuevo);
    });
  };

  const iniciarVista = function () {
    if (typeof iniciarCalendarioFecha === 'function') {
      iniciarCalendarioFecha();
    }
    if (typeof iniciarCampoDecimal === 'function') {
      iniciarCampoDecimal();
    }
    if (typeof iniciarCampoCorreo === 'function') {
      iniciarCampoCorreo();
    }
    if (typeof iniciarPegarComprobante === 'function') {
      iniciarPegarComprobante();
    }
    if (typeof iniciarConsultaRuc === 'function') {
      iniciarConsultaRuc();
    }
    if (typeof window.iniciarListadosAjax === 'function') {
      window.iniciarListadosAjax();
    }
  };

  const limpiarCapas = function () {
    document.querySelectorAll('.modal.show').forEach(function (modal) {
      const instancia = window.bootstrap?.Modal?.getInstance(modal);
      instancia?.hide();
    });
    document.querySelectorAll('.modal-backdrop').forEach(function (fondo) {
      fondo.remove();
    });
    document.body.classList.remove('modal-open');
    document.body.style.removeProperty('overflow');
    document.body.style.removeProperty('padding-right');
    document.querySelectorAll('input').forEach(function (campo) {
      campo._flatpickr?.destroy();
    });
  };

  const mostrarCarga = function (activo) {
    const fragmento = fragmentoActual();
    if (fragmento) {
      fragmento.classList.toggle('opacity-50', activo);
    }
  };

  const ocultarSidebar = function () {
    if (!document.body.classList.contains('sidebar-open')) {
      return;
    }
    const sidebar = document.querySelector('.app-sidebar');
    const instancia = sidebar && window.adminlte?.PushMenu
      ? (window.adminlte.PushMenu.getInstance(sidebar) || window.adminlte.PushMenu.getOrCreateInstance(sidebar))
      : null;
    if (instancia) {
      instancia.collapse();
      return;
    }
    document.body.classList.remove('sidebar-open');
    document.body.classList.add('sidebar-collapse');
  };

  const ocultarEspera = function () {
    const espera = document.getElementById('estadoEspera');
    if (!espera) {
      return;
    }
    espera.hidden = true;
    espera.classList.remove('activo');
    document.body.classList.remove('espera-activa');
  };

  const aplicarFragmento = function (html, urlFinal, historial) {
    const doc = new DOMParser().parseFromString(html, 'text/html');
    const nuevo = doc.getElementById('fragmentoPanel');
    const actual = fragmentoActual();
    if (!nuevo || !actual) {
      window.location.href = urlFinal;
      return;
    }

    limpiarCapas();
    actual.replaceWith(document.adoptNode(nuevo));
    const fragmento = fragmentoActual();
    const titulo = fragmento?.getAttribute('data-titulo') || 'Panel de control';
    document.title = titulo + ' | Panel de control';
    marcarMenu(fragmento?.getAttribute('data-menu') || '');
    if (fragmento) {
      ejecutarScripts(fragmento);
    }
    iniciarVista();

    if (historial === 'push') {
      history.pushState({ panel: true }, '', urlFinal);
    } else if (historial === 'replace') {
      history.replaceState({ panel: true }, '', urlFinal);
    }

    window.scrollTo(0, 0);
    ocultarSidebar();
  };

  const pedirFragmento = async function (url, opciones) {
    const idPeticion = ++peticionActual;
    mostrarCarga(true);
    try {
      const respuesta = await fetch(url, Object.assign({
        credentials: 'same-origin',
        redirect: 'follow',
        headers: {
          'X-Panel-Fragment': '1',
        },
      }, opciones || {}));

      if (idPeticion !== peticionActual) {
        return;
      }

      const tipo = respuesta.headers.get('content-type') || '';
      const urlFinal = respuesta.url || url;
      if (!tipo.includes('text/html')) {
        window.location.href = urlFinal;
        return;
      }

      const html = await respuesta.text();
      if (idPeticion !== peticionActual) {
        return;
      }
      if (!html.includes('id="fragmentoPanel"')) {
        window.location.href = urlFinal;
        return;
      }

      aplicarFragmento(html, urlFinal, opciones && opciones.historial ? opciones.historial : 'push');
    } catch (error) {
      if (idPeticion === peticionActual) {
        window.location.href = url;
      }
    } finally {
      if (idPeticion === peticionActual) {
        mostrarCarga(false);
        ocultarEspera();
      }
    }
  };

  document.addEventListener('click', function (evento) {
    const enlace = evento.target.closest('a[href]');
    if (debeIgnorarEnlace(enlace, evento) || !fragmentoActual()) {
      return;
    }

    evento.preventDefault();
    pedirFragmento(enlace.href, { method: 'GET', historial: 'push' });
  });

  document.addEventListener('submit', function (evento) {
    const formulario = evento.target;
    if (!(formulario instanceof HTMLFormElement) || evento.defaultPrevented || !fragmentoActual()) {
      return;
    }
    if (formulario.classList.contains('formulario-listado-ajax') || formulario.target === '_blank') {
      return;
    }
    if (!mismaOrigen(formulario.action || window.location.href)) {
      return;
    }

    evento.preventDefault();
    const datos = new FormData(formulario, evento.submitter || undefined);
    const metodo = (formulario.getAttribute('method') || 'get').toLowerCase();
    const espera = document.getElementById('estadoEspera');
    if (espera && (formulario.classList.contains('formulario-espera') || formulario.classList.contains('formulario-subir-facturas') || formulario.classList.contains('formulario-subir-estado'))) {
      espera.hidden = false;
      espera.classList.add('activo');
      document.body.classList.add('espera-activa');
    }

    if (metodo === 'get') {
      const destino = new URL(formulario.action || window.location.href, window.location.href);
      destino.search = new URLSearchParams(datos).toString();
      pedirFragmento(destino.toString(), { method: 'GET', historial: 'push' });
      return;
    }

    pedirFragmento(formulario.action || window.location.href, {
      method: 'POST',
      body: datos,
      historial: 'push',
    });
  });

  window.addEventListener('popstate', function () {
    if (!fragmentoActual()) {
      return;
    }
    pedirFragmento(window.location.href, { method: 'GET', historial: 'replace' });
  });

  history.replaceState({ panel: true }, '', window.location.href);
})();
