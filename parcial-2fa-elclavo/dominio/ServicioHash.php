<?php
declare(strict_types=1);

/**
 * Generación y verificación de hashes de contraseña.
 * Usa Argon2id cuando esta compilación de PHP lo trae; si no, bcrypt.
 */
final class ServicioHash
{
    public function algoritmoActivo(): string
    {
        return defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT;
    }

    public function nombreAlgoritmo(): string
    {
        return defined('PASSWORD_ARGON2ID') ? 'argon2id' : 'bcrypt';
    }

    public function generar(string $clave_plana): string
    {
        return password_hash($clave_plana, $this->algoritmoActivo());
    }

    public function verificar(string $clave_plana, string $hash_guardado): bool
    {
        return password_verify($clave_plana, $hash_guardado);
    }

    public function necesitaRehash(string $hash_guardado): bool
    {
        return password_needs_rehash($hash_guardado, $this->algoritmoActivo());
    }

    /** Metadatos legibles de un hash (algoritmo y costo) para mostrar en la interfaz. */
    public function describir(string $hash_guardado): array
    {
        $info = password_get_info($hash_guardado);

        return [
            'algoritmo' => $info['algoName'],
            'opciones'  => $info['options'],
            'longitud'  => strlen($hash_guardado),
        ];
    }

    /**
     * Hash descartable para comparar cuando el usuario no existe: el tiempo de respuesta
     * es parecido exista o no la cuenta, y no se filtra cuál usuario está registrado.
     */
    public function hashSenuelo(): string
    {
        static $senuelo = null;
        return $senuelo ??= $this->generar(bin2hex(random_bytes(8)));
    }
}
