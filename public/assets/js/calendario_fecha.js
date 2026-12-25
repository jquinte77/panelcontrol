document.addEventListener('DOMContentLoaded', function () {
  if (typeof flatpickr !== 'function') {
    return;
  }

  const campos = document.querySelectorAll(
    'input.campo-fecha, input[placeholder="dd/mm/yyyy"], input[name*="fecha"]:not([type="hidden"])'
  );
  if (campos.length === 0) {
    return;
  }

  campos.forEach(function (campo) {
    campo.classList.add('campo-fecha');
    campo.setAttribute('autocomplete', 'off');
  });

  flatpickr(campos, {
    locale: 'es',
    dateFormat: 'd/m/Y',
    allowInput: true,
    disableMobile: true,
    monthSelectorType: 'dropdown',
  });
});
