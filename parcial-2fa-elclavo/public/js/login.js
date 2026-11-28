import { enviarPost, avisar, pintarErrores, marcarError, limpiarTodo, ocupar, activarOjos } from './comun.js';

const formulario = document.getElementById('formLogin');
const boton = document.getElementById('btnLogin');

['usuario', 'clave'].forEach((nombre) => {
  formulario[nombre].addEventListener('input', () => marcarError(formulario, nombre, ''));
});

formulario.addEventListener('submit', async (evento) => {
  evento.preventDefault();
  limpiarTodo(formulario);

  const faltantes = {};
  if (!formulario.usuario.value.trim()) faltantes.usuario = 'Escribe tu usuario.';
  if (!formulario.clave.value) faltantes.clave = 'Escribe tu contraseña.';
  if (Object.keys(faltantes).length) {
    pintarErrores(formulario, faltantes);
    return;
  }

  ocupar(boton, true, 'Verificando…');
  const { cuerpo } = await enviarPost('../api/login.php', new FormData(formulario));

  switch (cuerpo.accion) {
    case 'solicitar_codigo':
      // se mantiene el botón ocupado: la página cambia enseguida
      window.location.href = cuerpo.data.siguiente;
      return;

    case 'credenciales_invalidas':
      pintarErrores(formulario, cuerpo.errors);
      break;

    case 'bloqueado':
    case 'csrf_invalido':
      avisar(cuerpo.message, 'error', 6000);
      break;

    default:
      avisar(cuerpo.message || 'No se pudo iniciar sesión.', 'error');
  }

  ocupar(boton, false);
  formulario.clave.value = '';
  formulario.clave.focus();
});

activarOjos();
