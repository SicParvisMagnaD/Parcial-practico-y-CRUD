<?php
declare(strict_types=1);

/*
 * Cabecera común de los endpoints. Se incluye antes que cualquier otra cosa para que
 * una falla inesperada siga saliendo como JSON y no como una página de error de PHP.
 */

header('Content-Type: application/json; charset=utf-8');
ob_start();
ini_set('display_errors', '0');

require_once __DIR__ . '/arranque.php';

set_exception_handler(static function (Throwable $falla): void {
    error_log('[api] ' . get_class($falla) . ': ' . $falla->getMessage());
    // Nota: en desarrollo se muestra la causa real para poder diagnosticar; en producción solo el mensaje genérico.
    $mensaje_error = Configuracion::esDesarrollo()
        ? 'Error interno: ' . $falla->getMessage()
        : 'Error interno del servidor.';
    Respuesta::enviar(false, $mensaje_error, 'error_servidor', [], null, 500);
});

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    Respuesta::enviar(false, 'Este endpoint solo acepta POST.', 'metodo_no_permitido', [], null, 405);
}

/** Lee $_POST pasando por filter_input_array con el mapa de definiciones del endpoint. */
function leer_entrada(array $mapa_definiciones): array
{
    return filter_input_array(INPUT_POST, $mapa_definiciones) ?: [];
}

/** Corta con 403 si el token CSRF no coincide. No rota: eso lo hace cada endpoint tras tener éxito. */
function exigir_csrf(array $entrada): void
{
    if (!TokenCsrf::verificar($entrada['csrf_token'] ?? null)) {
        Respuesta::enviar(
            false,
            'La sesión del formulario expiró. Recarga la página e inténtalo de nuevo.',
            'csrf_invalido',
            [],
            null,
            403
        );
    }
}

/** Definición reutilizable para campos de texto sin alterar (la sanitización la hace Sanitizador). */
function filtro_crudo(): array
{
    return ['filter' => FILTER_UNSAFE_RAW];
}
