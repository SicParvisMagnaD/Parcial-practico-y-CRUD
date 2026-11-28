<?php
declare(strict_types=1);

require_once __DIR__ . '/../nucleo/arranque_api.php';

$entrada = leer_entrada(['csrf_token' => filtro_crudo()]);
exigir_csrf($entrada);

Sesiones::destruir('acceso');
Sesiones::destruir('fase1');

Respuesta::enviar(true, 'Sesión cerrada.', 'sesion_cerrada', [], [
    'siguiente' => 'login.php',
    'csrf'      => TokenCsrf::rotar(),
]);
