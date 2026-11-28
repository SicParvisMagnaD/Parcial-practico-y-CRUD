<?php
declare(strict_types=1);

/**
 * Tres sesiones PHP independientes (cada una con su propia cookie):
 *
 *   general  -> token CSRF y contadores de intentos
 *   registro -> el registro terminó y el código QR se generó correctamente
 *   fase1   -> la contraseña ya fue validada; falta el código TOTP (vigencia corta)
 *   acceso  -> el código TOTP fue validado; solo esta sesión abre el panel
 *
 * Que "acceso" sea una sesión distinta de "fase1" es la confirmación de que la
 * fase de solicitud del código terminó bien: sin la segunda no se entra al sistema.
 */
final class Sesiones
{
    private const NOMBRES = [
        'general'  => 'CLAVO_GEN',
        'registro' => 'CLAVO_REGISTRO',
        'fase1'   => 'CLAVO_FASE1',
        'acceso'  => 'CLAVO_ACCESO',
    ];

    public const VIGENCIA_FASE1 = 300; // segundos

    public static function iniciar(string $espacio, array $valores): void
    {
        self::abrir($espacio);
        // Nota: id nuevo en cada promoción de nivel para evitar fijación de sesión.
        session_regenerate_id(true);
        $_SESSION = $valores + ['_creada' => time()];
        session_write_close();
    }

    public static function leer(string $espacio, string $llave, mixed $por_defecto = null): mixed
    {
        // Nota: sin cookie no hay sesión que leer; evitamos crear una sesión vacía por cada visita.
        if (!isset($_COOKIE[self::NOMBRES[$espacio]])) {
            return $por_defecto;
        }

        self::abrir($espacio);
        $encontrado = $_SESSION[$llave] ?? $por_defecto;
        session_write_close();

        return $encontrado;
    }

    public static function escribir(string $espacio, string $llave, mixed $contenido): void
    {
        self::abrir($espacio);
        $_SESSION[$llave] = $contenido;
        session_write_close();
    }

    public static function borrarLlave(string $espacio, string $llave): void
    {
        if (!isset($_COOKIE[self::NOMBRES[$espacio]])) {
            return;
        }
        self::abrir($espacio);
        unset($_SESSION[$llave]);
        session_write_close();
    }

    public static function destruir(string $espacio): void
    {
        $nombre_cookie = self::NOMBRES[$espacio];
        if (isset($_COOKIE[$nombre_cookie])) {
            self::abrir($espacio);
            $_SESSION = [];
            session_destroy();
        }

        setcookie($nombre_cookie, '', [
            'expires'  => time() - 3600,
            'path'     => '/',
            'httponly' => true,
            'samesite' => 'Strict',
            'secure'   => self::esHttps(),
        ]);
        unset($_COOKIE[$nombre_cookie]);
    }

    /** Devuelve los datos de la fase 1 solo si siguen vigentes; si no, la limpia. */
    public static function fase1Vigente(): ?array
    {
        $usuario_id = self::leer('fase1', 'usuario_id');
        $creada_en  = self::leer('fase1', '_creada');

        if (!is_int($usuario_id) || !is_int($creada_en)) {
            return null;
        }
        if (time() - $creada_en > self::VIGENCIA_FASE1) {
            self::destruir('fase1');
            return null;
        }

        return [
            'usuario_id' => $usuario_id,
            'intentos'   => (int) self::leer('fase1', 'intentos', 0),
        ];
    }

    public static function accesoActivo(): ?int
    {
        $usuario_id = self::leer('acceso', 'usuario_id');
        return is_int($usuario_id) ? $usuario_id : null;
    }

    public static function nombreCookie(string $espacio): string
    {
        return self::NOMBRES[$espacio];
    }

    private static function abrir(string $espacio): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }

        $nombre_cookie = self::NOMBRES[$espacio];
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        session_name($nombre_cookie);
        // Nota: tras cerrar una sesión PHP conserva su id; se reemplaza por el de la cookie de la sesión que toca.
        session_id(is_string($_COOKIE[$nombre_cookie] ?? null) ? $_COOKIE[$nombre_cookie] : '');
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'httponly' => true,
            'samesite' => 'Strict',
            'secure'   => self::esHttps(),
        ]);
        session_start();
    }

    private static function esHttps(): bool
    {
        return !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    }
}
