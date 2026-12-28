function extraerCorreoPegado(texto) {
  const coincidencia = String(texto || '')
    .replace(/\u00a0/g, ' ')
    .match(/[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/i);

  return coincidencia ? coincidencia[0] : '';
}

function iniciarCampoCorreo() {
  const campos = Array.from(document.querySelectorAll(
    'input[type="email"], input[name="correo"]:not([type="hidden"])'
  )).filter(function (campo) {
    return campo.getAttribute('data-correo-listo') !== '1';
  });
  if (campos.length === 0) {
    return;
  }

  const insertar = function (campo, correo) {
    const maximo = Number(campo.getAttribute('maxlength') || 0);
    campo.value = maximo > 0 ? correo.slice(0, maximo) : correo;
    if (typeof campo.setSelectionRange === 'function') {
      campo.setSelectionRange(campo.value.length, campo.value.length);
    }
    campo.dispatchEvent(new Event('input', { bubbles: true }));
  };

  campos.forEach(function (campo) {
    campo.setAttribute('data-correo-listo', '1');
    campo.addEventListener('paste', function (evento) {
      const texto = evento.clipboardData ? evento.clipboardData.getData('text') : '';
      const correo = extraerCorreoPegado(texto);
      if (correo === '') {
        return;
      }

      evento.preventDefault();
      insertar(campo, correo);
    });
  });
}

document.addEventListener('DOMContentLoaded', iniciarCampoCorreo);
