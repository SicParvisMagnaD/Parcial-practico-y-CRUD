import {
  retardo, enviarPost, avisar, marcarError, marcarValido, pintarErrores, limpiarTodo,
  fijarCsrf, ocupar, activarOjos, dibujarQr
} from './comun.js';

const formulario = document.getElementById('formRegistro');
const botonRegistrar = document.getElementById('btnRegistrar');
const medidor = document.getElementById('medidorFuerza');
const textoFuerza = document.getElementById('textoFuerza');

// qué campos ya se comprobaron contra la base: true = libre, false = ocupado, undefined = sin comprobar
const disponibilidad = { usuario: undefined, correo: undefined };

const patronNombre = /^\p{L}[\p{L}\p{M}'’ -]{1,59}$/u;
const patronUsuario = /^[a-z0-9_]{4,20}$/i;
const patronCorreo = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;

const reglas = {
  nombre: (v) => (patronNombre.test(v.trim()) ? '' : 'Escribe tu nombre (2 a 60 letras).'),
  apellido: (v) => (patronNombre.test(v.trim()) ? '' : 'Escribe tu apellido (2 a 60 letras).'),
  sexo: (v) => (['M', 'F', 'Otro'].includes(v) ? '' : 'Selecciona una opción de la lista.'),
  usuario: (v) => (patronUsuario.test(v.trim()) ? '' : 'De 4 a 20 caracteres: letras, números o guion bajo.'),
  correo: (v) => (patronCorreo.test(v.trim()) && v.length <= 150 ? '' : 'Escribe un correo válido.'),
  clave: (v) => {
    if (v.length < 8) return 'La contraseña debe tener al menos 8 caracteres.';
    if (v.length > 72) return 'La contraseña no puede pasar de 72 caracteres.';
    if (!/\p{L}/u.test(v) || !/\d/.test(v)) return 'Incluye al menos una letra y un número.';
    return '';
  },
  clave_confirmacion: (v) => (v === formulario.clave.value ? '' : 'Las contraseñas no coinciden.')
};

function puntuarClave(valor) {
  let puntos = 0;
  if (valor.length >= 8) puntos += 1;
  if (valor.length >= 12) puntos += 1;
  if (/[a-z]/.test(valor) && /[A-Z]/.test(valor)) puntos += 1;
  if (/\d/.test(valor) && /[^A-Za-z0-9]/.test(valor)) puntos += 1;
  return valor ? Math.max(1, puntos) : 0;
}

function actualizarMedidor() {
  const nivel = puntuarClave(formulario.clave.value);
  medidor.dataset.nivel = String(nivel);
  textoFuerza.textContent = ['Mínimo 8 caracteres, con letras y números.', 'Débil', 'Aceptable', 'Buena', 'Excelente'][nivel];
}

function ayudaDe(nombre) {
  return formulario.querySelector(`[data-ayuda-para="${nombre}"]`);
}

function escribirAyuda(nombre, texto, estilo = '') {
  const nodo = ayudaDe(nombre);
  if (!nodo) return;
  nodo.textContent = texto;
  nodo.className = `campo-ayuda ${estilo}`.trim();
}

async function consultarDisponibilidad(nombre) {
  const valor = formulario[nombre].value.trim();
  escribirAyuda(nombre, 'Comprobando disponibilidad…', 'cargando');

  const datos = new FormData();
  datos.set('csrf_token', formulario.csrf_token.value);
  datos.set('campo', nombre);
  datos.set('valor', valor);

  const { cuerpo } = await enviarPost('../api/disponibilidad.php', datos);

  // el usuario pudo seguir escribiendo mientras tanto
  if (formulario[nombre].value.trim() !== valor) return;

  if (!cuerpo.success) {
    disponibilidad[nombre] = undefined;
    escribirAyuda(nombre, '');
    if (cuerpo.accion === 'limite') avisar(cuerpo.message, 'error');
    return;
  }

  disponibilidad[nombre] = cuerpo.data.disponible;
  if (cuerpo.data.disponible) {
    escribirAyuda(nombre, '✓ Disponible', 'ok');
    marcarError(formulario, nombre, '');
    marcarValido(formulario, nombre, true);
  } else {
    escribirAyuda(nombre, '');
    marcarError(formulario, nombre, nombre === 'usuario' ? 'Ese nombre de usuario ya está en uso.' : 'Ese correo ya está registrado.');
  }
}

const consultarConPausa = {
  usuario: retardo(() => consultarDisponibilidad('usuario'), 450),
  correo: retardo(() => consultarDisponibilidad('correo'), 450)
};

function validarCampo(nombre) {
  const mensaje = reglas[nombre](formulario[nombre].value);
  marcarError(formulario, nombre, mensaje);
  marcarValido(formulario, nombre, !mensaje && nombre !== 'usuario' && nombre !== 'correo');
  return mensaje;
}

Object.keys(reglas).forEach((nombre) => {
  const entrada = formulario[nombre];
  const evento = entrada.tagName === 'SELECT' ? 'change' : 'input';

  entrada.addEventListener(evento, () => {
    const mensaje = validarCampo(nombre);

    if (nombre === 'clave') {
      actualizarMedidor();
      if (formulario.clave_confirmacion.value) validarCampo('clave_confirmacion');
    }

    if (nombre === 'usuario' || nombre === 'correo') {
      disponibilidad[nombre] = undefined;
      escribirAyuda(nombre, '');
      if (!mensaje) consultarConPausa[nombre]();
    }
  });
});

function validarTodo() {
  const hallazgos = {};
  Object.keys(reglas).forEach((nombre) => {
    const mensaje = reglas[nombre](formulario[nombre].value);
    if (mensaje) hallazgos[nombre] = mensaje;
  });
  ['usuario', 'correo'].forEach((nombre) => {
    if (!hallazgos[nombre] && disponibilidad[nombre] === false) {
      hallazgos[nombre] = nombre === 'usuario' ? 'Ese nombre de usuario ya está en uso.' : 'Ese correo ya está registrado.';
    }
  });
  return hallazgos;
}

function mostrarQr(datos) {
  document.getElementById('tarjetaRegistro').hidden = true;
  document.getElementById('tarjetaQr').hidden = false;
  document.getElementById('secretoManual').textContent = datos.secreto.match(/.{1,4}/g).join(' ');
  dibujarQr(document.getElementById('qrContenedor'), datos.otpauth_url);
  document.getElementById('sesionRegistro').textContent = `✓ QR generado. Sesión de registro creada (${datos.sesion_registro}).`;
}

formulario.addEventListener('submit', async (evento) => {
  evento.preventDefault();

  const hallazgos = validarTodo();
  if (Object.keys(hallazgos).length) {
    pintarErrores(formulario, hallazgos);
    formulario.querySelector('.invalido input, .invalido select')?.focus();
    avisar('Revisa los campos marcados.', 'error');
    return;
  }

  ocupar(botonRegistrar, true, 'Creando cuenta…');
  const { cuerpo } = await enviarPost('../api/registrar.php', new FormData(formulario));
  ocupar(botonRegistrar, false);

  switch (cuerpo.accion) {
    case 'registrado':
      avisar(cuerpo.message, 'exito');
      fijarCsrf(formulario, cuerpo.data.csrf);
      mostrarQr(cuerpo.data);
      break;

    case 'error_validacion':
    case 'duplicado':
      pintarErrores(formulario, cuerpo.errors);
      avisar(cuerpo.message, 'error');
      break;

    case 'csrf_invalido':
      avisar(cuerpo.message, 'error', 6000);
      break;

    default:
      avisar(cuerpo.message || 'No se pudo completar el registro.', 'error');
  }
});

limpiarTodo(formulario);
activarOjos();
