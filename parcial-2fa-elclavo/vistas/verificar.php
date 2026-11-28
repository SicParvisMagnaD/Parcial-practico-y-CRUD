<?php
declare(strict_types=1);
require_once __DIR__ . '/../nucleo/arranque.php';

if (Sesiones::accesoActivo() !== null) {
    ir_a('panel.php');
}

// Sin fase 1 vigente no hay nada que verificar.
$fase1 = Sesiones::fase1Vigente();
if ($fase1 === null) {
    ir_a('login.php');
}

$repositorio = new RepositorioUsuarios();
$fila_usuario = $repositorio->buscarPorId($fase1['usuario_id']);
$factor = $repositorio->obtenerFactor($fase1['usuario_id']);
if ($fila_usuario === null || $factor === null) {
    Sesiones::destruir('fase1');
    ir_a('login.php');
}

// Si nunca completó la primera verificación, se le vuelve a mostrar el QR (ya probó su contraseña).
$mostrar_qr = !(bool) $factor['confirmado'];
$url_otpauth = $mostrar_qr
    ? (new Totp())->urlOtpauth(Configuracion::valor('APP_EMISOR'), $fila_usuario['usuario'], $factor['secreto'])
    : '';

$titulo_pagina  = 'Verificación en dos pasos';
$scripts_pagina = ['verificar.js'];
require __DIR__ . '/parciales/cabecera.php';
?>
    <section class="tarjeta">
      <ol class="pasos" aria-label="Progreso de acceso">
        <li class="paso hecho"><span>✓</span>Credenciales</li>
        <li class="paso activo"><span>2</span>Código</li>
        <li class="paso"><span>3</span>Acceso</li>
      </ol>

      <h1>Verificación en dos pasos</h1>
      <p class="subtitulo">Hola, <?= h($fila_usuario['nombre']) ?>. Escribe el código de 6 dígitos de tu app de autenticación.</p>

<?php if ($mostrar_qr): ?>
      <div class="qr-aviso">
        <p class="campo-ayuda centrado">Aún no has vinculado tu app. Escanea este código y luego escribe el primero que genere.</p>
        <div class="qr-caja" id="qrContenedor" data-otpauth="<?= h($url_otpauth) ?>"></div>
        <code class="secreto-manual" id="secretoManual"><?= h(trim(chunk_split($factor['secreto'], 4, ' '))) ?></code>
      </div>
<?php endif; ?>

      <form id="formCodigo" novalidate autocomplete="off">
        <?= TokenCsrf::campoOculto() ?>

        <div class="campo">
          <input id="codigo" name="codigo" type="text" inputmode="numeric" pattern="[0-9]*" maxlength="7"
                 placeholder=" " autocomplete="one-time-code" class="entrada-codigo" required autofocus>
          <label for="codigo">Código de 6 dígitos</label>
          <p class="campo-error" data-error-para="codigo"></p>
        </div>

        <button type="submit" class="boton boton-primario" id="btnCodigo">Verificar y entrar</button>
      </form>

      <p class="pie-tarjeta"><a href="login.php" id="enlaceCancelar">Cancelar y volver</a> · el código vence en 5 minutos</p>
    </section>
<?php require __DIR__ . '/parciales/pie.php'; ?>
