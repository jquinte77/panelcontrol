function iniciarConsultaRuc() {
    const ruc = document.getElementById('ruc');
    const boton = document.getElementById('consultar-ruc');
    const aviso = document.getElementById('consulta-ruc-aviso');
    const razon = document.getElementById('razon_social');

    if (!ruc || !boton || !aviso || !razon || boton.getAttribute('data-ruc-listo') === '1') {
        return;
    }

    boton.setAttribute('data-ruc-listo', '1');

    function consultarRuc() {
        const numero = ruc.value.replace(/\D/g, '');
        ruc.value = numero;

        if (!/^\d{11}$/.test(numero)) {
            aviso.textContent = 'El RUC tiene 11 dígitos.';
            aviso.className = 'form-text text-danger';
            ruc.focus();
            return;
        }

        boton.disabled = true;
        aviso.textContent = 'Consultando RUC...';
        aviso.className = 'form-text text-secondary';

        fetch(boton.getAttribute('data-url') || 'consultar_ruc.php', {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'numero=' + encodeURIComponent(numero),
            credentials: 'same-origin',
        })
            .then(function (respuesta) {
                return respuesta.json();
            })
            .then(function (datos) {
                if (!datos.ok) {
                    aviso.textContent = datos.mensaje || 'No se pudo consultar el RUC.';
                    aviso.className = 'form-text text-danger';
                    return;
                }

                if (datos.razon_social) {
                    razon.value = datos.razon_social;
                }

                const detalle = [datos.estado, datos.condicion, datos.direccion]
                    .filter(Boolean)
                    .join(' · ');
                aviso.textContent = detalle !== '' ? detalle : 'Datos del RUC cargados.';
                aviso.className = 'form-text text-success';
                razon.focus();
            })
            .catch(function () {
                aviso.textContent = 'No se pudo consultar el RUC.';
                aviso.className = 'form-text text-danger';
            })
            .finally(function () {
                boton.disabled = false;
            });
    }

    boton.addEventListener('click', consultarRuc);
    ruc.addEventListener('keydown', function (evento) {
        if (evento.key !== 'Enter') {
            return;
        }
        evento.preventDefault();
        consultarRuc();
    });
}

document.addEventListener('DOMContentLoaded', iniciarConsultaRuc);
