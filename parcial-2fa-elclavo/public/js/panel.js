import { enviarPost, avisar } from './comun.js';

const formularioSalir = document.getElementById('formSalir');

formularioSalir.addEventListener('submit', async (evento) => {
  evento.preventDefault();
  const { cuerpo } = await enviarPost('../api/salir.php', new FormData(formularioSalir));

  if (cuerpo.success) {
    window.location.href = cuerpo.data.siguiente;
    return;
  }
  avisar(cuerpo.message || 'No se pudo cerrar la sesión.', 'error');
});
