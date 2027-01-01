    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no, viewport-fit=cover">
    <script>
      document.addEventListener('gesturestart', function (evento) { evento.preventDefault(); }, { passive: false });
      document.addEventListener('touchmove', function (evento) {
        if (evento.touches.length > 1) {
          evento.preventDefault();
        }
      }, { passive: false });
    </script>
    <meta name="color-scheme" content="light dark">
    <script>
      (() => {
        'use strict';
        const root = document.documentElement;
        if (root.getAttribute('data-lte-color-mode') === 'off') {
          return;
        }
        const STORAGE_KEY = 'lte-theme';
        let stored = null;
        try {
          stored = localStorage.getItem(STORAGE_KEY);
        } catch {}
        const authored = root.getAttribute('data-bs-theme');
        let resolved = 'light';
        if (stored === 'dark' || stored === 'light') {
          resolved = stored;
        } else if (authored === 'dark' || authored === 'light') {
          resolved = authored;
        } else if (globalThis.matchMedia('(prefers-color-scheme: dark)').matches) {
          resolved = 'dark';
        }
        root.setAttribute('data-bs-theme', resolved);
        root.style.colorScheme = resolved;
        if (resolved !== authored) {
          root.setAttribute('data-lte-theme-resolved', '');
        }
      })();
    </script>
    <link rel="stylesheet" href="<?= e(asset('assets/vendor/overlayscrollbars/styles/overlayscrollbars.min.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('assets/vendor/bootstrap-icons/font/bootstrap-icons.min.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('assets/vendor/adminlte/css/adminlte.min.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('assets/vendor/flatpickr/flatpickr.min.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('assets/css/styles.css')) ?>?v=compact55">
