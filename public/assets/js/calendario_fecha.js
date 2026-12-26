function iniciarCalendarioFecha() {
  if (typeof flatpickr !== 'function') {
    return;
  }

  const campos = Array.from(document.querySelectorAll(
    'input.campo-fecha, input[placeholder="dd/mm/yyyy"], input[name*="fecha"]:not([type="hidden"])'
  )).filter(function (campo) {
    return !campo._flatpickr;
  });
  if (campos.length === 0) {
    return;
  }

  const esCelular = window.matchMedia('(max-width: 991.98px), (pointer: coarse)').matches;

  campos.forEach(function (campo) {
    campo.classList.add('campo-fecha');
    campo.setAttribute('autocomplete', 'off');
    if (esCelular) {
      campo.setAttribute('readonly', 'readonly');
      campo.setAttribute('inputmode', 'none');
    }
  });

  flatpickr(campos, {
    locale: 'es',
    dateFormat: 'd/m/Y',
    allowInput: !esCelular,
    disableMobile: true,
    clickOpens: true,
    monthSelectorType: 'dropdown',
  });
}

document.addEventListener('DOMContentLoaded', iniciarCalendarioFecha);
