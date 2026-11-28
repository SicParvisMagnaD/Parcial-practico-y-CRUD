<?php
declare(strict_types=1);

require_once __DIR__ . '/../nucleo/arranque_api.php';

// Nota: fuera del entorno de desarrollo la utilidad exige haber completado el 2FA.
if (!Configuracion::esDesarrollo() && Sesiones::accesoActivo() === null) {
    Respuesta::enviar(false, 'Acceso restringido.', 'no_autorizado', [], null, 401);
}

$entrada = leer_entrada([
    'csrf_token' => filtro_crudo(),
    'accion'     => filtro_crudo(),
    'clave'      => filtro_crudo(),
    'hash'       => filtro_crudo(),
]);

exigir_csrf($entrada);

$servicio_hash = new ServicioHash();
$clave_recibida = (string) ($entrada['clave'] ?? '');

if ($clave_recibida === '' || mb_strlen($clave_recibida) > 72) {
    Respuesta::enviar(false, 'Escribe un texto de hasta 72 caracteres.', 'error_validacion',
        ['clave' => 'Obligatorio, máximo 72 caracteres.'], null, 422);
}

switch ($entrada['accion'] ?? '') {
    case 'generar':
        $hash_nuevo = $servicio_hash->generar($clave_recibida);
        Respuesta::enviar(true, 'Hash generado.', 'hash_generado', [], [
            'hash'      => $hash_nuevo,
            'algoritmo' => $servicio_hash->nombreAlgoritmo(),
            'detalle'   => $servicio_hash->describir($hash_nuevo),
        ]);

    case 'verificar':
        $hash_recibido = trim((string) ($entrada['hash'] ?? ''));
        $detalle_hash = $servicio_hash->describir($hash_recibido);
        if ($hash_recibido === '' || strlen($hash_recibido) > 255 || $detalle_hash['algoritmo'] === 'unknown') {
            Respuesta::enviar(false, 'Eso no parece un hash de password_hash().', 'error_validacion',
                ['hash' => 'Pega un hash válido (empieza con $argon2id$ o $2y$).'], null, 422);
        }
        $coincide = $servicio_hash->verificar($clave_recibida, $hash_recibido);
        Respuesta::enviar(true, $coincide ? 'La contraseña coincide con el hash.' : 'La contraseña NO coincide con el hash.',
            'hash_verificado', [], ['coincide' => $coincide, 'detalle' => $detalle_hash]);

    default:
        Respuesta::enviar(false, 'Acción no reconocida.', 'desconocida',
            ['accion' => 'Valores válidos: generar, verificar.'], null, 400);
}
