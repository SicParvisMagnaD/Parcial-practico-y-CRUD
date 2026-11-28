<?php
declare(strict_types=1);

require_once __DIR__ . '/../nucleo/arranque_api.php';

const MAX_FALLOS = 5;
const BLOQUEO_SEGUNDOS = 300;

$entrada = leer_entrada([
    'csrf_token' => filtro_crudo(),
    'usuario'    => filtro_crudo(),
    'clave'      => filtro_crudo(),
]);

exigir_csrf($entrada);

// Nota: contador por sesión; frena pruebas manuales, no reemplaza un límite por IP en producción.
$registro_fallos = (array) Sesiones::leer('general', 'login_fallos', ['n' => 0, 'desde' => time()]);
$fallos_acumulados = (int) ($registro_fallos['n'] ?? 0);
$inicio_ventana = (int) ($registro_fallos['desde'] ?? time());

if ($fallos_acumulados >= MAX_FALLOS && time() - $inicio_ventana < BLOQUEO_SEGUNDOS) {
    $espera = BLOQUEO_SEGUNDOS - (time() - $inicio_ventana);
    Respuesta::enviar(false, "Demasiados intentos. Espera {$espera} segundos.", 'bloqueado', [], null, 429);
}
if (time() - $inicio_ventana >= BLOQUEO_SEGUNDOS) {
    $fallos_acumulados = 0;
    $inicio_ventana = time();
}

$usuario_limpio = Sanitizador::usuario((string) ($entrada['usuario'] ?? ''));
$clave_enviada  = (string) ($entrada['clave'] ?? '');

$repositorio = new RepositorioUsuarios();
$servicio_hash = new ServicioHash();

$fila_usuario = $usuario_limpio !== '' ? $repositorio->buscarPorUsuario($usuario_limpio) : null;
// Nota: si la cuenta no existe se verifica contra un hash señuelo para igualar tiempos de respuesta.
$credenciales_ok = $servicio_hash->verificar(
    $clave_enviada,
    $fila_usuario['clave_hash'] ?? $servicio_hash->hashSenuelo()
) && $fila_usuario !== null;

if (!$credenciales_ok) {
    Sesiones::escribir('general', 'login_fallos', ['n' => $fallos_acumulados + 1, 'desde' => $inicio_ventana]);
    Respuesta::enviar(false, 'Usuario o contraseña incorrectos.', 'credenciales_invalidas',
        ['clave' => 'Usuario o contraseña incorrectos.'], null, 401);
}

if ($servicio_hash->necesitaRehash($fila_usuario['clave_hash'])) {
    $repositorio->actualizarHash((int) $fila_usuario['id'], $servicio_hash->generar($clave_enviada));
}

Sesiones::borrarLlave('general', 'login_fallos');
// Sesión de la fase 1: la contraseña es correcta, falta demostrar el segundo factor.
Sesiones::iniciar('fase1', ['usuario_id' => (int) $fila_usuario['id'], 'intentos' => 0]);

Respuesta::enviar(true, 'Contraseña correcta. Falta el código de verificación.', 'solicitar_codigo', [], [
    'siguiente' => 'verificar.php',
    'csrf'      => TokenCsrf::rotar(),
]);
