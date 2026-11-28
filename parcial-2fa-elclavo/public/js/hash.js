import { enviarPost, avisar, marcarError, limpiarTodo, ocupar } from './comun.js';

const formulario = document.getElementById('formHash');
const panelResultado = document.getElementById('resultadoHash');

function mostrarResultado(tipo, titulo, lineas) {
  panelResultado.hidden = false;
  panelResultado.className = `resultado ${tipo}`;
  panelResultado.replaceChildren();

  const encabezado = document.createElement('strong');
  encabezado.textContent = titulo;
  panelResultado.appendChild(encabezado);

  lineas.forEach((linea) => {
    const parrafo = document.createElement('div');
    parrafo.textContent = linea;
    panelResultado.appendChild(parrafo);
  });
}

async function ejecutar(accion, boton) {
  limpiarTodo(formulario);
  panelResultado.hidden = true;

  if (!formulario.clave.value) {
    marcarError(formulario, 'clave', 'Escribe un texto para continuar.');
    return;
  }

  const datos = new FormData(formulario);
  datos.set('accion', accion);

  ocupar(boton, true, 'Procesando…');
  const { cuerpo } = await enviarPost('../api/hash.php', datos);
  ocupar(boton, false);

  switch (cuerpo.accion) {
    case 'hash_generado':
      formulario.hash.value = cuerpo.data.hash;
      mostrarResultado('bien', 'Hash generado', [
        `Algoritmo: ${cuerpo.data.algoritmo}`,
        `Longitud: ${cuerpo.data.detalle.longitud} caracteres`,
        'Se colocó en el cuadro de arriba; cada ejecución produce un hash distinto (sal aleatoria).'
      ]);
      break;

    case 'hash_verificado':
      mostrarResultado(cuerpo.data.coincide ? 'bien' : 'mal', cuerpo.message, [
        `Algoritmo del hash: ${cuerpo.data.detalle.algoritmo}`
      ]);
      break;

    case 'error_validacion':
      Object.entries(cuerpo.errors).forEach(([nombre, mensaje]) => marcarError(formulario, nombre, mensaje));
      break;

    default:
      avisar(cuerpo.message || 'No se pudo procesar la solicitud.', 'error');
  }
}

formulario.querySelectorAll('[data-accion]').forEach((boton) => {
  boton.addEventListener('click', () => ejecutar(boton.dataset.accion, boton));
});

formulario.addEventListener('submit', (evento) => evento.preventDefault());
