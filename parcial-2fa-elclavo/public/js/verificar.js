import { enviarPost, avisar, pintarErrores, marcarError, limpiarTodo, ocupar, dibujarQr } from './comun.js';

const formulario = document.getElementById('formCodigo');
const boton = document.getElementById('btnCodigo');
const contenedorQr = document.getElementById('qrContenedor');

// el QR solo existe en el DOM si el usuario aún no vinculó su app
if (contenedorQr?.dataset.otpauth) {
  dibujarQr(contenedorQr, contenedorQr.dataset.otpauth);
}

formulario.codigo.addEventListener('input', () => {
  marcarError(formulario, 'codigo', '');
  const soloDigitos = formulario.codigo.value.replace(/\D/g, '').slice(0, 6);
  formulario.codigo.value = soloDigitos;
  if (soloDigitos.length === 6) formulario.requestSubmit();
});

formulario.addEventListener('submit', async (evento) => {
  evento.preventDefault();
  limpiarTodo(formulario);

  if (!/^\d{6}$/.test(formulario.codigo.value)) {
    marcarError(formulario, 'codigo', 'Escribe los 6 dígitos que muestra tu app.');
    return;
  }

  ocupar(boton, true, 'Verificando…');
  const { cuerpo } = await enviarPost('../api/verificar_codigo.php', new FormData(formulario));

  switch (cuerpo.accion) {
    case 'acceso_concedido':
      window.location.href = cuerpo.data.siguiente;
      return;

    case 'fase1_invalida':
    case 'bloqueado':
      avisar(cuerpo.message, 'error', 5000);
      setTimeout(() => { window.location.href = cuerpo.data?.siguiente || 'login.php'; }, 1500);
      return;

    case 'codigo_invalido':
    case 'error_validacion':
      pintarErrores(formulario, cuerpo.errors);
      break;

    default:
      avisar(cuerpo.message || 'No se pudo verificar el código.', 'error');
  }

  ocupar(boton, false);
  formulario.codigo.value = '';
  formulario.codigo.focus();
});
