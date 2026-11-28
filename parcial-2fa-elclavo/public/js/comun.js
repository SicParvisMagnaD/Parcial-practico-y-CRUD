/**
 * Utilidades compartidas por las páginas del parcial 2FA (módulo ES).
 */

export const retardo = (fn, ms) => {
  let reloj;
  return (...args) => {
    clearTimeout(reloj);
    reloj = setTimeout(() => fn(...args), ms);
  };
};

/** POST con FormData. Siempre resuelve con { http, cuerpo }; nunca lanza por errores de red o formato. */
export async function enviarPost(url, formData) {
  let respuesta;
  try {
    respuesta = await fetch(url, { method: 'POST', body: formData, credentials: 'same-origin' });
  } catch (errorRed) {
    console.error('[red]', errorRed);
    return { http: 0, cuerpo: { success: false, message: 'Sin conexión con el servidor.', accion: 'error_red', errors: {}, data: null } };
  }

  const crudo = await respuesta.text();
  try {
    return { http: respuesta.status, cuerpo: JSON.parse(crudo) };
  } catch (errorFormato) {
    console.error('[formato] respuesta no JSON:', crudo);
    return { http: respuesta.status, cuerpo: { success: false, message: 'Respuesta inválida del servidor.', accion: 'error_formato', errors: {}, data: null } };
  }
}

/** Aviso flotante propio (sin librerías). tipo: 'info' | 'exito' | 'error'. */
export function avisar(texto, tipo = 'info', duracion = 3500) {
  const contenedor = document.getElementById('avisos');
  if (!contenedor) return;
  const nodo = document.createElement('div');
  nodo.className = `aviso ${tipo}`;
  nodo.textContent = texto;
  contenedor.appendChild(nodo);
  setTimeout(() => nodo.remove(), duracion);
}

export function campoDe(formulario, nombre) {
  return formulario.querySelector(`[name="${nombre}"]`)?.closest('.campo') ?? null;
}

export function marcarError(formulario, nombre, mensaje) {
  const caja = campoDe(formulario, nombre);
  if (!caja) return;
  const nodoError = caja.querySelector(`[data-error-para="${nombre}"]`);
  caja.classList.toggle('invalido', Boolean(mensaje));
  if (mensaje) caja.classList.remove('valido');
  if (nodoError) nodoError.textContent = mensaje || '';
}

export function marcarValido(formulario, nombre, esValido) {
  campoDe(formulario, nombre)?.classList.toggle('valido', esValido);
}

export function pintarErrores(formulario, mapa) {
  Object.entries(mapa || {}).forEach(([nombre, mensaje]) => marcarError(formulario, nombre, mensaje));
}

export function limpiarTodo(formulario) {
  formulario.querySelectorAll('.campo').forEach((caja) => caja.classList.remove('invalido', 'valido'));
  formulario.querySelectorAll('[data-error-para]').forEach((nodo) => { nodo.textContent = ''; });
}

/** Después de una operación exitosa el servidor rota el token; hay que reemplazarlo en el formulario. */
export function fijarCsrf(formulario, token) {
  const oculto = formulario.querySelector('input[name="csrf_token"]');
  if (oculto && token) oculto.value = token;
}

export function ocupar(boton, estaOcupado, textoOcupado = 'Procesando…') {
  if (!boton.dataset.textoOriginal) boton.dataset.textoOriginal = boton.textContent;
  boton.disabled = estaOcupado;
  boton.classList.toggle('cargando', estaOcupado);
  boton.textContent = estaOcupado ? textoOcupado : boton.dataset.textoOriginal;
}

export function activarOjos(raiz = document) {
  raiz.querySelectorAll('[data-alternar]').forEach((boton) => {
    boton.addEventListener('click', () => {
      const entrada = document.getElementById(boton.dataset.alternar);
      entrada.type = entrada.type === 'password' ? 'text' : 'password';
    });
  });
}

// qrcode.js es un script clásico (declara `var qrcode`); como módulo no quedaría global.
function cargarScriptClasico(ruta) {
  if (window.qrcode) return Promise.resolve();
  return new Promise((resolver, rechazar) => {
    const etiqueta = document.createElement('script');
    etiqueta.src = ruta;
    etiqueta.onload = resolver;
    etiqueta.onerror = () => rechazar(new Error('No cargó ' + ruta));
    document.head.appendChild(etiqueta);
  });
}

/**
 * Dibuja el QR del otpauth:// en el contenedor. Primero con la librería local (el secreto no sale
 * del navegador); si no cargó, recurre a api.qrserver.com.
 */
export async function dibujarQr(contenedor, urlOtpauth) {
  try {
    await cargarScriptClasico(new URL('./vendor/qrcode.js', import.meta.url).href);
    const generador = window.qrcode(0, 'M');
    generador.addData(urlOtpauth);
    generador.make();
    contenedor.innerHTML = generador.createSvgTag({ cellSize: 6, margin: 0, scalable: true });
  } catch (falloLibreria) {
    console.warn('QR local no disponible, usando qrserver.com', falloLibreria);
    const imagen = document.createElement('img');
    imagen.alt = 'Código QR para tu app de autenticación';
    imagen.src = 'https://api.qrserver.com/v1/create-qr-code/?size=220x220&margin=0&data=' + encodeURIComponent(urlOtpauth);
    contenedor.replaceChildren(imagen);
  }
}
