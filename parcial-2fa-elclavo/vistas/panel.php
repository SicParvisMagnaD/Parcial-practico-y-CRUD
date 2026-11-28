<?php
declare(strict_types=1);
require_once __DIR__ . '/../nucleo/arranque.php';

// Solo la sesión "acceso" abre el panel; la sesión de fase 1 no basta.
$usuario_id = Sesiones::accesoActivo();
if ($usuario_id === null) {
    ir_a('login.php');
}

$fila_usuario = (new RepositorioUsuarios())->buscarPorId($usuario_id);
if ($fila_usuario === null) {
    Sesiones::destruir('acceso');
    ir_a('login.php');
}

$etiquetas_sexo = ['M' => 'Masculino', 'F' => 'Femenino', 'Otro' => 'Otro'];

$titulo_pagina  = 'Panel';
$scripts_pagina = ['panel.js'];
require __DIR__ . '/parciales/cabecera.php';
?>
    <section class="tarjeta tarjeta-ancha">
      <ol class="pasos" aria-label="Progreso de acceso">
        <li class="paso hecho"><span>✓</span>Credenciales</li>
        <li class="paso hecho"><span>✓</span>Código</li>
        <li class="paso hecho"><span>✓</span>Acceso</li>
      </ol>

      <h1>Bienvenido, <?= h($fila_usuario['nombre']) ?> <?= h($fila_usuario['apellido']) ?></h1>
      <p class="subtitulo">Entraste con verificación en dos pasos.</p>

      <dl class="ficha">
        <div><dt>Usuario</dt><dd><?= h($fila_usuario['usuario']) ?></dd></div>
        <div><dt>Correo</dt><dd><?= h($fila_usuario['correo']) ?></dd></div>
        <div><dt>Sexo</dt><dd><?= h($etiquetas_sexo[$fila_usuario['sexo']] ?? '') ?></dd></div>
        <div><dt>Registrado</dt><dd><?= h($fila_usuario['fecha_registro']) ?></dd></div>
      </dl>

      <div class="sesiones-estado">
        <h2>Estado de las sesiones</h2>
        <ul>
          <li><span class="punto ok"></span> Sesión de registro (<code><?= h(Sesiones::nombreCookie('registro')) ?></code>): cerrada al completar el 2FA</li>
          <li><span class="punto ok"></span> Sesión de fase 1 (<code><?= h(Sesiones::nombreCookie('fase1')) ?></code>): cerrada tras validar el código</li>
          <li><span class="punto ok"></span> Sesión de acceso (<code><?= h(Sesiones::nombreCookie('acceso')) ?></code>): activa</li>
        </ul>
      </div>

      <div class="acciones">
        <a class="boton boton-secundario" href="hash.php">Utilidad de hash</a>
<?php if (Configuracion::esDesarrollo()): ?>
        <a class="boton boton-secundario" href="privilegios.php">Privilegios MySQL</a>
<?php endif; ?>
        <form id="formSalir">
          <?= TokenCsrf::campoOculto() ?>
          <button type="submit" class="boton boton-peligro">Cerrar sesión</button>
        </form>
      </div>
    </section>
<?php require __DIR__ . '/parciales/pie.php'; ?>
