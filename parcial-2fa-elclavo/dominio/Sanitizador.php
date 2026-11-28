<?php
declare(strict_types=1);

/**
 * Sanitización de entradas. Cada método devuelve el valor limpio o una cadena vacía
 * (cero para identificador) cuando el dato no cumple el formato; el formulario
 * interpreta el vacío como "inválido".
 *
 * Criterio: se limpia al entrar (estos métodos) y se escapa al salir (paraHtml).
 * Guardar el texto ya escapado provocaría doble codificación al mostrarlo.
 */
final class Sanitizador
{
    /**
     * Texto libre de una línea: sin etiquetas, sin caracteres de control, espacios colapsados.
     * $etiquetas_permitidas es la lista blanca de strip_tags (vacía = ninguna etiqueta).
     */
    public static function texto(string $valor, string $etiquetas_permitidas = ''): string
    {
        $sin_etiquetas = strip_tags($valor, $etiquetas_permitidas);
        $sin_control   = preg_replace('/[\x00-\x1F\x7F]/u', ' ', $sin_etiquetas) ?? '';

        return trim(preg_replace('/\s+/u', ' ', $sin_control) ?? '');
    }

    /**
     * Nombres y apellidos: acepta tildes, ñ, apóstrofes y guiones ("D'Angelo", "Pérez-Ruiz").
     * Patrón: \p{L} letra de cualquier idioma, \p{M} marca combinada (acentos), de 2 a 60 caracteres,
     * empezando por letra.
     */
    public static function nombrePropio(string $valor): string
    {
        $limpio = self::texto($valor);

        return preg_match('/^\p{L}[\p{L}\p{M}\'’ -]{1,59}$/u', $limpio) === 1 ? $limpio : '';
    }

    /**
     * Correo: minúsculas, FILTER_SANITIZE_EMAIL para quitar caracteres ilegales y luego
     * FILTER_VALIDATE_EMAIL para confirmar el formato. Máximo 150 (largo de la columna).
     */
    public static function correo(string $valor): string
    {
        $candidato = strtolower(trim($valor));
        $candidato = filter_var($candidato, FILTER_SANITIZE_EMAIL);

        // si el filtro tuvo que quitar algo, el dato venía contaminado: se rechaza en vez de "arreglarlo"
        if ($candidato === false || $candidato !== strtolower(trim($valor)) || strlen($candidato) > 150) {
            return '';
        }

        return filter_var($candidato, FILTER_VALIDATE_EMAIL) !== false ? $candidato : '';
    }

    /**
     * Nombre de usuario: minúsculas; solo a-z, 0-9 y guion bajo; de 4 a 20 caracteres.
     * Patrón: ^[a-z0-9_]{4,20}$
     */
    public static function usuario(string $valor): string
    {
        $candidato = strtolower(trim($valor));

        return preg_match('/^[a-z0-9_]{4,20}$/', $candidato) === 1 ? $candidato : '';
    }

    /** Sexo: solo valores de la lista cerrada M, F, Otro. Cualquier otra cosa se descarta. */
    public static function sexo(string $valor): string
    {
        $candidato = trim($valor);

        return in_array($candidato, ['M', 'F', 'Otro'], true) ? $candidato : '';
    }

    /** Identificador numérico (ids de tabla): entero positivo o 0 si no es válido. */
    public static function identificador(mixed $valor): int
    {
        $entero = filter_var($valor, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        return $entero === false ? 0 : $entero;
    }

    /**
     * Secreto 2FA en base32. Patrón: ^[A-Z2-7]{16,64}$ (alfabeto RFC 4648, sin relleno).
     */
    public static function secreto(string $valor): string
    {
        $candidato = strtoupper(trim($valor));

        return preg_match('/^[A-Z2-7]{16,64}$/', $candidato) === 1 ? $candidato : '';
    }

    /** Código TOTP: se quitan espacios y guiones que el usuario pueda teclear; deben quedar 6 dígitos. */
    public static function codigoTotp(string $valor): string
    {
        $solo_digitos = preg_replace('/\D/', '', $valor) ?? '';

        return strlen($solo_digitos) === 6 ? $solo_digitos : '';
    }

    /** Escape de salida para HTML (comillas simples y dobles incluidas). */
    public static function paraHtml(string $valor): string
    {
        return htmlspecialchars($valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
