document.addEventListener('DOMContentLoaded', function () {
  document.querySelectorAll('.btn-detalle-factura').forEach(function (boton) {
    boton.addEventListener('click', function () {
      const detalle = document.getElementById(boton.getAttribute('data-detalle') || '');
      if (!detalle) {
        return;
      }

      const abierto = boton.getAttribute('aria-expanded') === 'true';
      boton.setAttribute('aria-expanded', abierto ? 'false' : 'true');
      detalle.classList.toggle('d-none', abierto);
    });
  });
});
