<?php
declare(strict_types=1);
require_once __DIR__ . '/../nucleo/arranque.php';

// En desarrollo la utilidad es abierta; en cualquier otro entorno exige sesión de acceso.
if (!Configuracion::esDesarrollo() && Sesiones::accesoActivo() === null) {
    ir_a('login.php');
}

$servicio_hash = new ServicioHash();

$titulo_pagina  = 'Utilidad de hash';
$scripts_pagina = ['hash.js'];
require __DIR__ . '/parciales/cabecera.php';
?>
    <section class="tarjeta tarjeta-ancha">
      <h1>Utilidad de hash</h1>
      <p class="subtitulo">Genera el hash de una contraseña y comprueba si un texto coincide con un hash. Algoritmo activo: <strong><?= h($servicio_hash->nombreAlgoritmo()) ?></strong>.</p>

      <form id="formHash" novalidate autocomplete="off">
        <?= TokenCsrf::campoOculto() ?>

        <div class="campo">
          <input id="clave" name="clave" type="text" placeholder=" " maxlength="72" required>
          <label for="clave">Texto o contraseña</label>
          <p class="campo-error" data-error-para="clave"></p>
        </div>

        <div class="campo">
          <textarea id="hash" name="hash" rows="3" placeholder=" " spellcheck="false"></textarea>
          <label for="hash">Hash (para verificar, o aquí aparece el generado)</label>
          <p class="campo-error" data-error-para="hash"></p>
        </div>

        <div class="acciones">
          <button type="button" class="boton boton-primario" data-accion="generar">Generar hash</button>
          <button type="button" class="boton boton-secundario" data-accion="verificar">Verificar coincidencia</button>
        </div>
      </form>

      <div class="resultado" id="resultadoHash" hidden></div>

      <p class="pie-tarjeta"><a href="panel.php">Volver al panel</a> · <a href="login.php">Inicio</a></p>
    </section>
<?php require __DIR__ . '/parciales/pie.php'; ?>
