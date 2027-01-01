let pegarComprobanteEscucha = false;

function iniciarPegarComprobante() {
  const input = document.querySelector('input[type="file"][name="comprobante"]');
  if (!input || input.getAttribute('data-pegar-listo') === '1') {
    return;
  }
  input.setAttribute('data-pegar-listo', '1');

  const barra = document.createElement('div');
  barra.className = 'barra-pegar-comprobante';

  const boton = document.createElement('button');
  boton.type = 'button';
  boton.className = 'btn btn-outline-primary btn-sm';
  boton.textContent = 'Pegar';
  boton.title = 'Pegar captura';

  const ayuda = document.createElement('span');
  ayuda.className = 'form-text';
  ayuda.textContent = 'También puedes usar Ctrl+V';

  barra.appendChild(boton);
  barra.appendChild(ayuda);

  const vista = document.createElement('div');
  vista.className = 'vista-pegar-comprobante';
  vista.hidden = true;

  const imagen = document.createElement('img');
  imagen.alt = 'Archivo adjunto';
  vista.appendChild(imagen);

  const filaAdjunto = document.createElement('div');
  filaAdjunto.className = 'fila-adjunto-comprobante';

  const aviso = document.createElement('div');
  aviso.className = 'form-text';
  filaAdjunto.appendChild(aviso);

  const botonEliminar = document.createElement('button');
  botonEliminar.type = 'button';
  botonEliminar.className = 'btn btn-outline-danger btn-sm btn-eliminar-texto';
  botonEliminar.innerHTML = '<i class="bi bi-trash"></i> <span class="etiqueta-eliminar">Eliminar</span>';
  botonEliminar.title = 'Quitar archivo adjunto';
  filaAdjunto.appendChild(botonEliminar);

  vista.appendChild(filaAdjunto);

  input.insertAdjacentElement('afterend', vista);
  input.insertAdjacentElement('afterend', barra);

  const limpiarVista = () => {
    if (imagen.src) {
      URL.revokeObjectURL(imagen.src);
    }
    imagen.removeAttribute('src');
    imagen.hidden = true;
    aviso.textContent = '';
    vista.hidden = true;
    ayuda.textContent = 'También puedes usar Ctrl+V';
  };

  const mostrar = (archivo) => {
    if (imagen.src) {
      URL.revokeObjectURL(imagen.src);
    }
    imagen.removeAttribute('width');
    imagen.removeAttribute('height');
    if (archivo.type.startsWith('image/')) {
      imagen.src = URL.createObjectURL(archivo);
      imagen.hidden = false;
    } else {
      imagen.removeAttribute('src');
      imagen.hidden = true;
    }
    const nombre = archivo.name || 'archivo';
    aviso.textContent = 'Archivo adjunto: ' + nombre;
    vista.hidden = false;
    ayuda.textContent = 'Puedes quitarlo o adjuntar otro.';
    input.classList.remove('is-invalid');
  };

  const quitarAdjunto = () => {
    input.value = '';
    limpiarVista();
    input.dispatchEvent(new Event('change', { bubbles: true }));
  };

  const avisar = (texto) => {
    ayuda.textContent = texto;
  };

  const asignar = (archivo) => {
    if (!archivo || !archivo.type.startsWith('image/')) {
      return false;
    }

    const nombre = archivo.name && archivo.name !== 'image.png'
      ? archivo.name
      : 'captura.png';
    const listo = new File([archivo], nombre, { type: archivo.type || 'image/png' });
    const transferencia = new DataTransfer();
    transferencia.items.add(listo);
    input.files = transferencia.files;
    mostrar(listo);
    return true;
  };

  const archivoPortapapeles = (datos) => {
    if (!datos) {
      return null;
    }

    if (datos.files && datos.files.length > 0) {
      for (const archivo of datos.files) {
        if (archivo.type.startsWith('image/')) {
          return archivo;
        }
      }
    }

    if (datos.items) {
      for (const item of datos.items) {
        if (item.kind === 'file' && item.type.startsWith('image/')) {
          return item.getAsFile();
        }
      }
    }

    return null;
  };

  const pegarDesdeBoton = async () => {
    if (!navigator.clipboard || typeof navigator.clipboard.read !== 'function') {
      avisar('Este navegador no permite el botón. Usa Ctrl+V.');
      return;
    }

    try {
      const items = await navigator.clipboard.read();
      for (const item of items) {
        const tipo = item.types.find((valor) => valor.startsWith('image/'));
        if (!tipo) {
          continue;
        }
        const blob = await item.getType(tipo);
        if (asignar(new File([blob], 'captura.png', { type: tipo }))) {
          return;
        }
      }
      avisar('No hay una captura en el portapapeles.');
    } catch {
      avisar('Permite el portapapeles o pega la captura con Ctrl+V.');
    }
  };

  input._pegarAsignar = asignar;
  input._pegarArchivoPortapapeles = archivoPortapapeles;

  if (!pegarComprobanteEscucha) {
    document.addEventListener('paste', function (event) {
      const actual = document.querySelector('input[type="file"][name="comprobante"][data-pegar-listo="1"]');
      if (!actual || typeof actual._pegarAsignar !== 'function' || typeof actual._pegarArchivoPortapapeles !== 'function') {
        return;
      }

      const archivo = actual._pegarArchivoPortapapeles(event.clipboardData);
      if (!archivo) {
        return;
      }

      event.preventDefault();
      actual._pegarAsignar(archivo);
    });
    pegarComprobanteEscucha = true;
  }

  boton.addEventListener('click', pegarDesdeBoton);
  botonEliminar.addEventListener('click', quitarAdjunto);
  input.addEventListener('change', () => {
    const archivo = input.files && input.files[0];
    if (archivo) {
      mostrar(archivo);
      return;
    }
    limpiarVista();
  });
}

document.addEventListener('DOMContentLoaded', iniciarPegarComprobante);
