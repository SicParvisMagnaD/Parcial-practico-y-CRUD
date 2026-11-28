<?php
declare(strict_types=1);
require_once __DIR__ . '/../nucleo/arranque.php';

// Esta pantalla expone detalles de la base: solo existe en desarrollo.
if (!Configuracion::esDesarrollo()) {
    http_response_code(404);
    exit('No disponible.');
}

$usuarios_a_mostrar = [
    ['etiqueta' => 'Aplicación', 'mysql' => Configuracion::valor('DB_USER'),        'clave' => Configuracion::valor('DB_PASS')],
    ['etiqueta' => 'Solo lectura', 'mysql' => Configuracion::valor('DB_LECTOR_USER'), 'clave' => Configuracion::valor('DB_LECTOR_PASS')],
];

$informe = [];
foreach ($usuarios_a_mostrar as $perfil) {
    $fila_informe = ['etiqueta' => $perfil['etiqueta'], 'mysql' => $perfil['mysql'], 'grants' => [], 'error' => null, 'prueba_insert' => null];

    try {
        $enlace = ConexionBD::abrirAparte($perfil['mysql'], $perfil['clave']);
        // SHOW GRANTS FOR CURRENT_USER() está permitido para cualquier usuario sobre sí mismo.
        foreach ($enlace->query('SHOW GRANTS FOR CURRENT_USER()')->fetchAll(PDO::FETCH_NUM) as $renglon_grant) {
            $fila_informe['grants'][] = $renglon_grant[0];
        }

        // Prueba de límites: el motor revisa el privilegio INSERT antes de ejecutar nada.
        // La condición 1=0 garantiza que no se inserte ninguna fila ni se gaste un id autoincremental.
        try {
            $enlace->exec("INSERT INTO usuarios (nombre, apellido, sexo, usuario, correo, clave_hash)
                           SELECT 'x', 'x', 'M', 'x', 'x', 'x' FROM DUAL WHERE 1 = 0");
            $fila_informe['prueba_insert'] = 'PERMITIDO (0 filas insertadas)';
        } catch (PDOException $denegado) {
            $fila_informe['prueba_insert'] = 'DENEGADO — ' . $denegado->getMessage();
        }
    } catch (PDOException $falla_conexion) {
        $fila_informe['error'] = 'No se pudo conectar con este usuario: ' . $falla_conexion->getMessage();
    }

    $informe[] = $fila_informe;
}

$titulo_pagina  = 'Privilegios MySQL';
$scripts_pagina = [];
require __DIR__ . '/parciales/cabecera.php';
?>
    <section class="tarjeta tarjeta-ancha">
      <h1>Privilegios de los usuarios MySQL</h1>
      <p class="subtitulo">La aplicación nunca se conecta como <code>root</code>. Estos son los permisos reales de cada usuario.</p>

      <h2>Comando que muestra los privilegios concedidos</h2>
      <pre class="bloque-codigo">SHOW GRANTS FOR 'p2fa_app'@'localhost';
SHOW GRANTS FOR 'p2fa_lector'@'localhost';</pre>

<?php foreach ($informe as $fila_informe): ?>
      <div class="bloque-usuario">
        <h2><?= h($fila_informe['etiqueta']) ?> · <code><?= h($fila_informe['mysql']) ?>@localhost</code></h2>
<?php if ($fila_informe['error'] !== null): ?>
        <p class="campo-error visible"><?= h($fila_informe['error']) ?></p>
<?php else: ?>
        <pre class="bloque-codigo"><?php foreach ($fila_informe['grants'] as $linea_grant) { echo h($linea_grant), "\n"; } ?></pre>
        <p class="campo-ayuda">Intento de <code>INSERT</code> en <code>usuarios</code>: <strong><?= h((string) $fila_informe['prueba_insert']) ?></strong></p>
<?php endif; ?>
      </div>
<?php endforeach; ?>

      <p class="pie-tarjeta"><a href="panel.php">Volver al panel</a> · <a href="login.php">Inicio</a></p>
    </section>
<?php require __DIR__ . '/parciales/pie.php'; ?>
