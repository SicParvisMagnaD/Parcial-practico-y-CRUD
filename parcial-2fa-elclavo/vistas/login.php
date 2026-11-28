<?php
declare(strict_types=1);
require_once __DIR__ . '/../nucleo/arranque.php';

if (Sesiones::accesoActivo() !== null) {
    ir_a('panel.php');
}

$titulo_pagina  = 'Iniciar sesión';
$scripts_pagina = ['login.js'];
require __DIR__ . '/parciales/cabecera.php';
?>
    <section class="tarjeta">
      <ol class="pasos" aria-label="Progreso de acceso">
        <li class="paso activo"><span>1</span>Credenciales</li>
        <li class="paso"><span>2</span>Código</li>
        <li class="paso"><span>3</span>Acceso</li>
      </ol>

      <h1>Iniciar sesión</h1>
      <p class="subtitulo">Escribe tu usuario y contraseña. Después te pediremos el código de tu app.</p>

      <form id="formLogin" novalidate autocomplete="off">
        <?= TokenCsrf::campoOculto() ?>

        <div class="campo">
          <input id="usuario" name="usuario" type="text" placeholder=" " maxlength="20" autocomplete="username" required autofocus>
          <label for="usuario">Usuario</label>
          <p class="campo-error" data-error-para="usuario"></p>
        </div>

        <div class="campo campo-clave">
          <input id="clave" name="clave" type="password" placeholder=" " maxlength="72" autocomplete="current-password" required>
          <label for="clave">Contraseña</label>
          <button type="button" class="ojo" data-alternar="clave" aria-label="Mostrar u ocultar contraseña">
            <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
          </button>
          <p class="campo-error" data-error-para="clave"></p>
        </div>

        <button type="submit" class="boton boton-primario" id="btnLogin">Continuar</button>
      </form>

      <p class="pie-tarjeta">¿Primera vez? <a href="registro.php">Crea tu cuenta</a></p>
    </section>
<?php require __DIR__ . '/parciales/pie.php'; ?>
