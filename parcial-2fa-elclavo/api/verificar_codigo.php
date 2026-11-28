<?php
declare(strict_types=1);

require_once __DIR__ . '/../nucleo/arranque_api.php';

const MAX_INTENTOS_CODIGO = 5;

$entrada = leer_entrada([
    'csrf_token' => filtro_crudo(),
    'codigo'     => filtro_crudo(),
]);

exigir_csrf($entrada);

$fase1 = Sesiones::fase1Vigente();
if ($fase1 === null) {
    Respuesta::enviar(false, 'La verificación expiró. Inicia sesión de nuevo.', 'fase1_invalida',
        [], ['siguiente' => 'login.php'], 401);
}

if ($fase1['intentos'] >= MAX_INTENTOS_CODIGO) {
    Sesiones::destruir('fase1');
    Respuesta::enviar(false, 'Demasiados códigos incorrectos. Inicia sesión de nuevo.', 'bloqueado',
        [], ['siguiente' => 'login.php'], 429);
}

$codigo_limpio = Sanitizador::codigoTotp((string) ($entrada['codigo'] ?? ''));
if ($codigo_limpio === '') {
    Respuesta::enviar(false, 'El código tiene 6 dígitos.', 'error_validacion',
        ['codigo' => 'Escribe los 6 dígitos que muestra tu app.'], null, 422);
}

$repositorio = new RepositorioUsuarios();
$factor = $repositorio->obtenerFactor($fase1['usuario_id']);
$secreto_valido = $factor !== null ? Sanitizador::secreto((string) $factor['secreto']) : '';

if ($secreto_valido === '') {
    Respuesta::enviar(false, 'No se encontró un segundo factor válido para esta cuenta.', 'sin_factor', [], null, 409);
}

$paso_aceptado = (new Totp())->verificar($secreto_valido, $codigo_limpio, (int) $factor['ultimo_paso']);

if ($paso_aceptado === null) {
    Sesiones::escribir('fase1', 'intentos', $fase1['intentos'] + 1);
    Respuesta::enviar(false, 'Código incorrecto o vencido.', 'codigo_invalido',
        ['codigo' => 'Código incorrecto o vencido.'], null, 401);
}

$repositorio->registrarPasoAceptado($fase1['usuario_id'], $paso_aceptado);

// La fase 1 cumplió su función y se destruye; la sesión de acceso es una sesión nueva y distinta.
Sesiones::destruir('fase1');
Sesiones::destruir('registro');
Sesiones::iniciar('acceso', ['usuario_id' => $fase1['usuario_id'], 'verificado_en' => time()]);

Respuesta::enviar(true, 'Verificación completada. Bienvenido.', 'acceso_concedido', [], [
    'siguiente' => 'panel.php',
    'csrf'      => TokenCsrf::rotar(),
]);
