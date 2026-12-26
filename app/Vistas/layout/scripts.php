    <script src="<?= e(asset('assets/vendor/overlayscrollbars/browser/overlayscrollbars.browser.es6.min.js')) ?>"></script>
    <script src="<?= e(asset('assets/vendor/bootstrap/js/bootstrap.bundle.min.js')) ?>"></script>
    <script src="<?= e(asset('assets/vendor/adminlte/js/adminlte.min.js')) ?>"></script>
    <script src="<?= e(asset('assets/vendor/flatpickr/flatpickr.min.js')) ?>"></script>
    <script src="<?= e(asset('assets/vendor/flatpickr/l10n/es.js')) ?>"></script>
    <script src="<?= e(asset('assets/js/calendario_fecha.js')) ?>?v=fecha2"></script>
    <script src="<?= e(asset('assets/js/campo_decimal.js')) ?>?v=decimal1"></script>
    <script src="<?= e(asset('assets/js/pegar_comprobante.js')) ?>?v=pegar3"></script>
    <script src="<?= e(asset('assets/js/facturas_listado.js')) ?>"></script>
    <script>
      document.addEventListener('DOMContentLoaded', function () {
        const formularioFacturas = document.querySelector('.formulario-subir-facturas');
        const estadoEspera = document.getElementById('estadoEspera');

        const mostrarEspera = function () {
          if (!estadoEspera) {
            return;
          }

          estadoEspera.hidden = false;
          estadoEspera.classList.add('activo');
          document.body.classList.add('espera-activa');
        };

        formularioFacturas?.addEventListener('submit', mostrarEspera);
        document.querySelectorAll('.formulario-espera').forEach(function (formulario) {
          formulario.addEventListener('submit', mostrarEspera);
        });

        const sidebarWrapper = document.querySelector('.sidebar-wrapper');
        const isMobile = window.innerWidth <= 992;

        if (
          sidebarWrapper &&
          globalThis.OverlayScrollbarsGlobal?.OverlayScrollbars !== undefined &&
          !isMobile
        ) {
          OverlayScrollbarsGlobal.OverlayScrollbars(sidebarWrapper, {
            scrollbars: {
              theme: 'os-theme-light',
              autoHide: 'leave',
              clickScroll: true,
            },
          });
        }
      });
    </script>
