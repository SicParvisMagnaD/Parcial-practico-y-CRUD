<?php
declare(strict_types=1);

/** Codificación base32 (RFC 4648), el formato que esperan las apps de autenticación. */
final class Base32
{
    private const ALFABETO = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    public static function codificar(string $binario): string
    {
        $bits = '';
        foreach (str_split($binario) as $byte) {
            $bits .= str_pad(decbin(ord($byte)), 8, '0', STR_PAD_LEFT);
        }

        $salida = '';
        foreach (str_split($bits, 5) as $grupo) {
            $salida .= self::ALFABETO[bindec(str_pad($grupo, 5, '0', STR_PAD_RIGHT))];
        }

        return $salida;
    }

    public static function decodificar(string $texto): string
    {
        $texto = strtoupper(rtrim($texto, '='));
        $bits = '';
        foreach (str_split($texto) as $letra) {
            $posicion = strpos(self::ALFABETO, $letra);
            if ($posicion === false) {
                throw new InvalidArgumentException('Carácter fuera del alfabeto base32.');
            }
            $bits .= str_pad(decbin($posicion), 5, '0', STR_PAD_LEFT);
        }

        $binario = '';
        foreach (str_split($bits, 8) as $octeto) {
            if (strlen($octeto) === 8) {
                $binario .= chr(bindec($octeto));
            }
        }

        return $binario;
    }
}
