// UTP Tutorías · comportamiento de la interfaz
// Todo lo importante (guardar, validar reglas) lo hace el servidor en PHP.
// Este archivo solo mejora la experiencia: menú, diálogos, filtros y avisos.

document.addEventListener('DOMContentLoaded', () => {
    menuLateral();
    menuPublico();
    panelNotificaciones();
    dialogos();
    avisos();
    filtrosAutomaticos();
    cuentasDePrueba();
    validacionFormularios();
    tablasApilables();
    modoEstatico();
});

// En celular las tablas anchas se muestran como fichas: cada celda lleva
// el nombre de su columna (sacado del encabezado) para no perder contexto.
function tablasApilables() {
    document.querySelectorAll('table.tabla-ancha').forEach((tabla) => {
        const encabezados = [...tabla.querySelectorAll('thead th')].map((th) => th.textContent.trim());
        tabla.querySelectorAll('tbody tr').forEach((fila) => {
            [...fila.children].forEach((celda, i) => {
                if (celda.colSpan === 1 && encabezados[i]) celda.dataset.etiqueta = encabezados[i];
            });
        });
        tabla.classList.add('apilable');
    });
}

function menuLateral() {
    const menu = document.getElementById('menu-lateral');
    const fondo = document.querySelector('.menu-fondo');
    const abrir = document.querySelector('[data-abrir-menu]');
    if (!menu || !abrir) return;

    const cambiar = (abierto) => {
        menu.classList.toggle('abierto', abierto);
        fondo.hidden = !abierto;
        abrir.setAttribute('aria-expanded', String(abierto));
        if (abierto) {
            menu.querySelector('a, button').focus();
        } else {
            abrir.focus();
        }
    };

    abrir.addEventListener('click', () => cambiar(true));
    document.querySelectorAll('[data-cerrar-menu]').forEach((el) => el.addEventListener('click', () => cambiar(false)));
    document.addEventListener('keydown', (ev) => {
        if (ev.key === 'Escape' && menu.classList.contains('abierto')) cambiar(false);
    });
}

function menuPublico() {
    const boton = document.querySelector('[data-alternar-nav]');
    const nav = document.getElementById('nav-publica');
    if (!boton || !nav) return;
    boton.addEventListener('click', () => {
        const abierto = nav.classList.toggle('abierta');
        boton.setAttribute('aria-expanded', String(abierto));
    });
}

function panelNotificaciones() {
    const boton = document.querySelector('[data-alternar-notificaciones]');
    const panel = document.getElementById('panel-notificaciones');
    if (!boton || !panel) return;

    const cerrar = () => {
        panel.hidden = true;
        boton.setAttribute('aria-expanded', 'false');
    };

    boton.addEventListener('click', () => {
        panel.hidden = !panel.hidden;
        boton.setAttribute('aria-expanded', String(!panel.hidden));
    });
    document.addEventListener('click', (ev) => {
        if (!panel.hidden && !panel.contains(ev.target) && !boton.contains(ev.target)) cerrar();
    });
    document.addEventListener('keydown', (ev) => {
        if (ev.key === 'Escape' && !panel.hidden) {
            cerrar();
            boton.focus();
        }
    });
}

// Un botón con data-dialogo="id" abre ese <dialog>. Si trae data-datos (JSON),
// cada clave llena el campo con el mismo name o el elemento con data-llenar.
function dialogos() {
    document.querySelectorAll('[data-dialogo]').forEach((boton) => {
        boton.addEventListener('click', () => {
            const dialogo = document.getElementById(boton.dataset.dialogo);
            if (!dialogo) return;
            const datos = boton.dataset.datos ? JSON.parse(boton.dataset.datos) : {};
            const formulario = dialogo.querySelector('form');
            if (formulario) formulario.reset();
            Object.entries(datos).forEach(([clave, valor]) => {
                dialogo.querySelectorAll(`[name="${clave}"]`).forEach((campo) => { campo.value = valor; });
                dialogo.querySelectorAll(`[data-llenar="${clave}"]`).forEach((el) => { el.textContent = valor; });
            });
            dialogo.dispatchEvent(new CustomEvent('abrir', { detail: datos }));
            dialogo.showModal();
            dialogo.addEventListener('close', () => boton.focus(), { once: true });
        });
    });

    document.querySelectorAll('[data-cerrar-dialogo]').forEach((boton) => {
        boton.addEventListener('click', () => boton.closest('dialog').close());
    });

    // Cerrar al hacer clic fuera del cuadro
    document.querySelectorAll('dialog').forEach((dialogo) => {
        dialogo.addEventListener('click', (ev) => {
            if (ev.target === dialogo) dialogo.close();
        });
    });

    // Mostrar u ocultar campos según una opción (por ejemplo, reasignar o cancelar)
    document.querySelectorAll('[data-muestra-si]').forEach((bloque) => {
        const [nombre, valorEsperado] = bloque.dataset.muestraSi.split('=');
        const formulario = bloque.closest('form');
        const actualizar = () => {
            const marcado = formulario.querySelector(`[name="${nombre}"]:checked`) || formulario.querySelector(`select[name="${nombre}"]`);
            const visible = marcado && marcado.value === valorEsperado;
            bloque.hidden = !visible;
            bloque.querySelectorAll('select, input').forEach((c) => { c.disabled = !visible; });
        };
        formulario.addEventListener('change', actualizar);
        formulario.closest('dialog')?.addEventListener('abrir', () => setTimeout(actualizar));
        actualizar();
    });
}

// Botones que borran algo piden confirmación antes de enviar el formulario
document.addEventListener('click', (ev) => {
    const boton = ev.target.closest('[data-confirmar]');
    if (boton && !window.confirm(boton.dataset.confirmar)) ev.preventDefault();
});

function avisos() {
    document.querySelectorAll('[data-cerrar-aviso]').forEach((boton) => {
        boton.addEventListener('click', () => boton.closest('.aviso').remove());
    });
}

// Los filtros de búsqueda se aplican al cambiar un campo (el botón "Filtrar"
// sigue existiendo para quien navega sin JavaScript o con teclado).
function filtrosAutomaticos() {
    document.querySelectorAll('form[data-autoenviar]').forEach((formulario) => {
        formulario.addEventListener('change', () => formulario.requestSubmit());
    });
}

function cuentasDePrueba() {
    document.querySelectorAll('[data-cuenta]').forEach((boton) => {
        boton.addEventListener('click', () => {
            document.getElementById('correo').value = boton.dataset.cuenta;
            document.getElementById('contrasena').value = 'tutoria123';
            document.getElementById('contrasena').focus();
        });
    });
}

// Antes de enviar se revisan los campos obligatorios y se marca el primero con error.
function validacionFormularios() {
    document.querySelectorAll('form[data-validar]').forEach((formulario) => {
        formulario.setAttribute('novalidate', '');
        formulario.addEventListener('submit', (ev) => {
            let primero = null;
            formulario.querySelectorAll('input, select, textarea').forEach((campo) => {
                if (campo.disabled || campo.type === 'hidden') return;
                const valido = campo.checkValidity();
                if (valido) campo.removeAttribute('aria-invalid');
                else campo.setAttribute('aria-invalid', 'true');
                mensajeCampo(campo, valido ? '' : textoError(campo));
                if (!valido && !primero) primero = campo;
            });
            if (primero) {
                ev.preventDefault();
                primero.focus();
            }
        });
    });
}

function textoError(campo) {
    const v = campo.validity;
    if (v.valueMissing) return 'Este campo es obligatorio.';
    if (v.typeMismatch && campo.type === 'email') return 'Escribe un correo válido.';
    if (v.patternMismatch) return campo.dataset.mensajePatron || 'El formato no es válido.';
    if (v.tooShort) return `Debe tener al menos ${campo.minLength} caracteres.`;
    if (v.rangeUnderflow) return `El valor mínimo es ${campo.min}.`;
    if (v.rangeOverflow) return `El valor máximo es ${campo.max}.`;
    return 'Revisa este campo.';
}

function mensajeCampo(campo, texto) {
    const id = 'error-js-' + (campo.type === 'radio' ? campo.name : (campo.id || campo.name));
    let p = document.getElementById(id);
    if (!texto) {
        if (p) p.remove();
        return;
    }
    if (!p) {
        p = document.createElement('p');
        p.id = id;
        p.className = 'campo-error';
        const contenedor = campo.closest('.campo') || campo.parentElement;
        contenedor.appendChild(p);
    }
    p.textContent = texto;
    const descritos = (campo.getAttribute('aria-describedby') || '').split(' ').filter(Boolean);
    if (!descritos.includes(id)) campo.setAttribute('aria-describedby', descritos.concat(id).join(' '));
}

// Versión de la Fase 3 publicada como sitio estático: los formularios no
// llegan a un servidor, así que se valida en el navegador y se avisa.
function modoEstatico() {
    if (document.documentElement.dataset.modo !== 'estatico') return;
    const paneles = {
        'estudiante@utp.ac.pa': 'estudiante/inicio.html',
        'tutor@utp.ac.pa': 'tutor/inicio.html',
        'coord@utp.ac.pa': 'coordinador/inicio.html',
        'admin@utp.ac.pa': 'admin/inicio.html',
    };
    document.querySelectorAll('form').forEach((formulario) => {
        formulario.addEventListener('submit', (ev) => {
            if (ev.defaultPrevented) return;
            ev.preventDefault();
            if (formulario.hasAttribute('data-salir')) {
                window.location.href = formulario.getAttribute('action');
                return;
            }
            if (formulario.hasAttribute('data-login')) {
                const destino = paneles[formulario.correo.value.trim().toLowerCase()];
                if (destino) {
                    window.location.href = destino;
                    return;
                }
            }
            formulario.closest('dialog')?.close();
            const destino = document.querySelector('#contenido .aviso-zona') || document.getElementById('contenido');
            const aviso = document.createElement('div');
            aviso.className = 'aviso aviso-info';
            aviso.setAttribute('role', 'status');
            aviso.innerHTML = '<i class="ph ph-info" aria-hidden="true"></i><p>Formulario validado. En esta versión de la Fase 3 la interfaz todavía no está conectada a la base de datos; los datos se guardan en la versión PHP de la Fase 4.</p>';
            destino.prepend(aviso);
            aviso.scrollIntoView({ block: 'center' });
        });
    });
}
