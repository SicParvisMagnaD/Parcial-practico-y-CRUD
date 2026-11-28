<?php
declare(strict_types=1);

require_once __DIR__ . '/../nucleo/arranque_api.php';

$entrada = leer_entrada([
    'csrf_token' => filtro_crudo(),
    'campo'      => filtro_crudo(),
    'valor'      => filtro_crudo(),
]);

exigir_csrf($entrada);

// Nota: tope de 30 consultas por minuto y por sesión para que el endpoint no sirva de lista de cuentas.
$ahora = time();
$marcas_recientes = array_filter(
    (array) Sesiones::leer('general', 'consultas_disponibilidad', []),
    static fn($marca): bool => is_int($marca) && $ahora - $marca < 60
);
if (count($marcas_recientes) >= 30) {
    Respuesta::enviar(false, 'Demasiadas consultas. Espera un momento.', 'limite', [], null, 429);
}
$marcas_recientes[] = $ahora;
Sesiones::escribir('general', 'consultas_disponibilidad', array_values($marcas_recientes));

$repositorio = new RepositorioUsuarios();
$campo_pedido = (string) ($entrada['campo'] ?? '');
$valor_crudo  = (string) ($entrada['valor'] ?? '');

switch ($campo_pedido) {
    case 'usuario':
        $valor_limpio = Sanitizador::usuario($valor_crudo);
        $esta_libre = $valor_limpio !== '' && !$repositorio->existeUsuario($valor_limpio);
        break;

    case 'correo':
        $valor_limpio = Sanitizador::correo($valor_crudo);
        $esta_libre = $valor_limpio !== '' && !$repositorio->existeCorreo($valor_limpio);
        break;

    default:
        Respuesta::enviar(false, 'Campo no consultable.', 'campo_invalido', ['campo' => 'Usa usuario o correo.'], null, 400);
}

if ($valor_limpio === '') {
    Respuesta::enviar(false, 'El formato no es válido.', 'formato_invalido', [$campo_pedido => 'Formato no válido.'], null, 422);
}

Respuesta::enviar(true, $esta_libre ? 'Disponible.' : 'No disponible.', 'disponibilidad', [], [
    'campo'      => $campo_pedido,
    'disponible' => $esta_libre,
]);
