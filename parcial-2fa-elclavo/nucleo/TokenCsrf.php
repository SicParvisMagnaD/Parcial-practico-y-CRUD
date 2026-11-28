<?php
declare(strict_types=1);

/**
 * Protección Anti-CSRF por token de sincronización.
 * El servidor emite un valor aleatorio, lo guarda en la sesión "general" y lo
 * exige de vuelta en cada POST. Un sitio atacante no puede leer ese valor
 * (política del mismo origen), así que no puede fabricar una petición válida.
 */
final class TokenCsrf
{
    private const LLAVE = 'csrf_token';

    public static function emitir(): string
    {
        $existente = Sesiones::leer('general', self::LLAVE);
        if (is_string($existente) && $existente !== '') {
            return $existente;
        }

        return self::rotar();
    }

    public static function campoOculto(): string
    {
        return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(self::emitir(), ENT_QUOTES, 'UTF-8') . '">';
    }

    public static function verificar(?string $presentado): bool
    {
        $guardado = Sesiones::leer('general', self::LLAVE);
        if (!is_string($guardado) || $guardado === '' || $presentado === null || $presentado === '') {
            return false;
        }

        /*
         * hash_equals y no === (ni ==): el operador normal se detiene en el primer carácter
         * distinto, y esa diferencia de tiempo permite adivinar el token byte a byte
         * (ataque de temporización). hash_equals tarda lo mismo acierte o falle.
         */
        return hash_equals($guardado, $presentado);
    }

    /** Se invoca tras una operación exitosa: el token usado no sirve una segunda vez. */
    public static function rotar(): string
    {
        $nuevo = bin2hex(random_bytes(32));
        Sesiones::escribir('general', self::LLAVE, $nuevo);

        return $nuevo;
    }
}
