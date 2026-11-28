<?php
declare(strict_types=1);
require_once __DIR__ . '/../nucleo/arranque.php';

// Quien ya tiene sesión de acceso no necesita registrarse otra vez.
if (Sesiones::accesoActivo() !== null) {
    ir_a('panel.php');
}

$titulo_pagina  = 'Crear cuenta';
$scripts_pagina = ['registro.js'];
require __DIR__ . '/parciales/cabecera.php';
?>
    <section class="tarjeta tarjeta-ancha" id="tarjetaRegistro">
      <h1>Crear cuenta</h1>
      <p class="subtitulo">Registra tus datos. Al terminar vincularás una app de autenticación con un código QR.</p>

      <form id="formRegistro" novalidate autocomplete="off">
        <?= TokenCsrf::campoOculto() ?>

        <div class="rejilla-2">
          <div class="campo">
            <input id="nombre" name="nombre" type="text" placeholder=" " maxlength="60" autocomplete="given-name" required>
            <label for="nombre">Nombre</label>
            <p class="campo-error" data-error-para="nombre"></p>
          </div>
          <div class="campo">
            <input id="apellido" name="apellido" type="text" placeholder=" " maxlength="60" autocomplete="family-name" required>
            <label for="apellido">Apellido</label>
            <p class="campo-error" data-error-para="apellido"></p>
          </div>
        </div>

        <div class="campo campo-select">
          <select id="sexo" name="sexo" required>
            <option value="" selected disabled hidden></option>
            <option value="M">Masculino</option>
            <option value="F">Femenino</option>
            <option value="Otro">Otro</option>
          </select>
          <label for="sexo">Sexo</label>
          <p class="campo-error" data-error-para="sexo"></p>
        </div>

        <div class="rejilla-2">
          <div class="campo">
            <input id="usuario" name="usuario" type="text" placeholder=" " maxlength="20" autocomplete="username" required>
            <label for="usuario">Usuario</label>
            <p class="campo-error" data-error-para="usuario"></p>
            <p class="campo-ayuda" data-ayuda-para="usuario"></p>
          </div>
          <div class="campo">
            <input id="correo" name="correo" type="email" placeholder=" " maxlength="150" autocomplete="email" required>
            <label for="correo">Correo</label>
            <p class="campo-error" data-error-para="correo"></p>
            <p class="campo-ayuda" data-ayuda-para="correo"></p>
          </div>
        </div>

        <div class="campo campo-clave">
          <input id="clave" name="clave" type="password" placeholder=" " maxlength="72" autocomplete="new-password" required>
          <label for="clave">Contraseña</label>
          <button type="button" class="ojo" data-alternar="clave" aria-label="Mostrar u ocultar contraseña">
            <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
          </button>
          <div class="fuerza" id="medidorFuerza" aria-hidden="true"><span></span><span></span><span></span><span></span></div>
          <p class="campo-ayuda" id="textoFuerza">Mínimo 8 caracteres, con letras y números.</p>
          <p class="campo-error" data-error-para="clave"></p>
        </div>

        <div class="campo campo-clave">
          <input id="clave_confirmacion" name="clave_confirmacion" type="password" placeholder=" " maxlength="72" autocomplete="new-password" required>
          <label for="clave_confirmacion">Repite la contraseña</label>
          <button type="button" class="ojo" data-alternar="clave_confirmacion" aria-label="Mostrar u ocultar confirmación">
            <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
          </button>
          <p class="campo-error" data-error-para="clave_confirmacion"></p>
        </div>

        <button type="submit" class="boton boton-primario" id="btnRegistrar">Crear cuenta</button>
      </form>

      <p class="pie-tarjeta">¿Ya tienes cuenta? <a href="login.php">Inicia sesión</a></p>
    </section>

    <!-- se muestra solo después de registrar: vinculación del segundo factor -->
    <section class="tarjeta tarjeta-ancha" id="tarjetaQr" hidden>
      <h1>Vincula tu app de autenticación</h1>
      <p class="subtitulo">Abre Google Authenticator, Microsoft Authenticator o Authy y escanea este código.</p>
      <div class="qr-caja" id="qrContenedor"></div>
      <p class="campo-ayuda ok centrado" id="sesionRegistro"></p>
      <p class="campo-ayuda centrado">¿No puedes escanear? Ingresa esta clave a mano:</p>
      <code class="secreto-manual" id="secretoManual"></code>
      <p class="aviso-importante">Esta pantalla muestra el código una sola vez. Si lo pierdes, podrás volver a verlo al iniciar sesión mientras no hayas completado la primera verificación.</p>
      <a class="boton boton-primario" href="login.php">Ir a iniciar sesión</a>
    </section>
<?php require __DIR__ . '/parciales/pie.php'; ?>
