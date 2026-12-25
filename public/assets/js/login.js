(() => {
  const clave = 'panelcontrol.login';
  const formulario = document.getElementById('formLogin');
  const usuario = document.getElementById('usuario');
  const password = document.getElementById('password');
  const mostrar = document.getElementById('mostrarPassword');
  const recordar = document.getElementById('recordarPassword');

  if (!formulario || !usuario || !password || !mostrar || !recordar) {
    return;
  }

  const leer = () => {
    try {
      const guardado = JSON.parse(localStorage.getItem(clave) || 'null');
      if (!guardado || typeof guardado.usuario !== 'string' || typeof guardado.password !== 'string') {
        return null;
      }
      return guardado;
    } catch {
      return null;
    }
  };

  const guardado = leer();
  if (guardado) {
    if (usuario.value === '') {
      usuario.value = guardado.usuario;
    }
    if (password.value === '' && usuario.value === guardado.usuario) {
      password.value = guardado.password;
    }
    if (usuario.value === guardado.usuario) {
      recordar.checked = true;
    }
  }

  mostrar.addEventListener('change', () => {
    password.type = mostrar.checked ? 'text' : 'password';
  });

  formulario.addEventListener('submit', () => {
    if (recordar.checked) {
      localStorage.setItem(clave, JSON.stringify({
        usuario: usuario.value,
        password: password.value,
      }));
      return;
    }

    localStorage.removeItem(clave);
  });
})();
