<?php
declare(strict_types=1);

/**
 * Salida JSON uniforme para todos los endpoints:
 * { success, message, accion, errors, data, timestamp } + cabecera X-Respuesta-Id.
 */
final class Respuesta
{
    public static function enviar(
        bool $success,
        string $message,
        string $accion,
        array $errors = [],
        mixed $data = null,
        int $estado_http = 200
    ): never {
        // Nota: se descarta cualquier salida previa para que el cuerpo sea JSON puro.
        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        http_response_code($estado_http);
        header('Content-Type: application/json; charset=utf-8');
        header('X-Respuesta-Id: ' . bin2hex(random_bytes(6)));

        echo json_encode([
            'success'   => $success,
            'message'   => $message,
            'accion'    => $accion,
            'errors'    => (object) $errors,
            'data'      => $data,
            'timestamp' => date('c'),
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        exit;
    }
}
