function iniciarCampoDecimal() {
  const campos = Array.from(document.querySelectorAll(
    'input.campo-decimal, input.campo-monto, input[name="monto"]:not([type="hidden"])'
  )).filter(function (campo) {
    return campo.getAttribute('data-decimal-listo') !== '1';
  });
  if (campos.length === 0) {
    return;
  }

  const limpiar = function (valor) {
    let limpio = String(valor).replace(/,/g, '.').replace(/[^\d.]/g, '');
    const punto = limpio.indexOf('.');
    if (punto !== -1) {
      limpio = limpio.slice(0, punto + 1) + limpio.slice(punto + 1).replace(/\./g, '');
      const partes = limpio.split('.');
      limpio = partes[0] + '.' + (partes[1] || '').slice(0, 2);
    }
    return limpio;
  };

  const aplicar = function (campo) {
    const inicio = campo.selectionStart;
    const anterior = campo.value;
    const limpio = limpiar(anterior);
    if (limpio === anterior) {
      return;
    }
    campo.value = limpio;
    if (typeof inicio === 'number') {
      const recorte = anterior.length - limpio.length;
      const posicion = Math.max(0, Math.min(limpio.length, inicio - recorte));
      campo.setSelectionRange(posicion, posicion);
    }
  };

  campos.forEach(function (campo) {
    campo.setAttribute('data-decimal-listo', '1');
    campo.classList.add('campo-decimal');
    campo.setAttribute('inputmode', 'decimal');
    campo.setAttribute('autocomplete', 'off');
    campo.setAttribute('spellcheck', 'false');
    campo.setAttribute('pattern', '[0-9]*[.]?[0-9]*');
    campo.value = limpiar(campo.value);

    campo.addEventListener('keydown', function (evento) {
      if (evento.ctrlKey || evento.metaKey || evento.altKey) {
        return;
      }
      const teclasPermitidas = [
        'Backspace',
        'Delete',
        'Tab',
        'Escape',
        'Enter',
        'ArrowLeft',
        'ArrowRight',
        'ArrowUp',
        'ArrowDown',
        'Home',
        'End',
      ];
      if (teclasPermitidas.includes(evento.key)) {
        return;
      }
      if (evento.key === '.' || evento.key === ',') {
        const hayPunto = campo.value.includes('.') || campo.value.includes(',');
        const reemplazaSeleccion = campo.selectionStart !== campo.selectionEnd;
        if (hayPunto && !reemplazaSeleccion) {
          evento.preventDefault();
        }
        return;
      }
      if (!/^\d$/.test(evento.key)) {
        evento.preventDefault();
      }
    });

    campo.addEventListener('beforeinput', function (evento) {
      if (!evento.data) {
        return;
      }
      if (/[^\d.,]/.test(evento.data)) {
        evento.preventDefault();
      }
    });

    campo.addEventListener('input', function () {
      aplicar(campo);
    });
  });
}

document.addEventListener('DOMContentLoaded', iniciarCampoDecimal);
