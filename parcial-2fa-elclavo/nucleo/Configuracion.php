<?php
declare(strict_types=1);

/**
 * Acceso a la configuración. Orden de prioridad:
 * variable de entorno real > archivo .env > valor por defecto del laboratorio.
 */
final class Configuracion
{
    private const POR_DEFECTO = [
        'APP_ENV'        => 'desarrollo',
        'APP_EMISOR'     => 'El Clavo',
        'DB_HOST'        => '127.0.0.1',
        'DB_PORT'        => '3306',
        'DB_NAME'        => 'parcial2fa_db',
        'DB_USER'        => 'p2fa_app',
        'DB_PASS'        => 'Fa2_App#Clavo2026',
        'DB_LECTOR_USER' => 'p2fa_lector',
        'DB_LECTOR_PASS' => 'Fa2_Lee#Clavo2026',
    ];

    private static bool $env_leido = false;

    public static function valor(string $llave): string
    {
        self::leerEnvUnaVez();

        $desde_entorno = getenv($llave);
        if ($desde_entorno !== false) {
            return $desde_entorno;
        }

        return self::POR_DEFECTO[$llave] ?? '';
    }

    public static function esDesarrollo(): bool
    {
        return self::valor('APP_ENV') === 'desarrollo';
    }

    // Nota: XAMPP no carga .env automáticamente; se interpreta aquí, una sola vez por petición.
    private static function leerEnvUnaVez(): void
    {
        if (self::$env_leido) {
            return;
        }
        self::$env_leido = true;

        $ruta_archivo = dirname(__DIR__) . '/.env';
        if (!is_readable($ruta_archivo)) {
            return;
        }

        foreach (file($ruta_archivo, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $renglon) {
            $renglon = trim($renglon);
            if ($renglon === '' || $renglon[0] === '#' || !str_contains($renglon, '=')) {
                continue;
            }
            [$llave, $contenido] = array_map('trim', explode('=', $renglon, 2));
            if (getenv($llave) === false) {
                putenv($llave . '=' . $contenido);
            }
        }
    }
}
