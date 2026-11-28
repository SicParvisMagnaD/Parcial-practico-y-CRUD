<?php
declare(strict_types=1);

/**
 * Todo el SQL de usuarios y factores 2FA. Consultas preparadas siempre;
 * ningún valor del usuario se concatena en una sentencia.
 */
final class RepositorioUsuarios
{
    public function existeUsuario(string $usuario): bool
    {
        return $this->existe('SELECT 1 FROM usuarios WHERE usuario = ? LIMIT 1', $usuario);
    }

    public function existeCorreo(string $correo): bool
    {
        return $this->existe('SELECT 1 FROM usuarios WHERE correo = ? LIMIT 1', $correo);
    }

    public function buscarPorUsuario(string $usuario): ?array
    {
        $sentencia = ConexionBD::obtenerConexion()->prepare(
            'SELECT id, nombre, apellido, sexo, usuario, correo, clave_hash, fecha_registro
               FROM usuarios WHERE usuario = ? LIMIT 1'
        );
        $sentencia->execute([$usuario]);

        return $sentencia->fetch() ?: null;
    }

    public function buscarPorId(int $id): ?array
    {
        $sentencia = ConexionBD::obtenerConexion()->prepare(
            'SELECT id, nombre, apellido, sexo, usuario, correo, fecha_registro
               FROM usuarios WHERE id = ? LIMIT 1'
        );
        $sentencia->execute([$id]);

        return $sentencia->fetch() ?: null;
    }

    /**
     * Inserta usuario y factor 2FA en una sola transacción: o quedan las dos filas o ninguna,
     * así nunca existe una cuenta sin su segundo factor.
     */
    public function crearConFactor(array $datos_usuario, string $clave_hash, string $secreto): int
    {
        return (int) ConexionBD::transaccion(function (PDO $conexion) use ($datos_usuario, $clave_hash, $secreto): int {
            $alta_usuario = $conexion->prepare(
                'INSERT INTO usuarios (nombre, apellido, sexo, usuario, correo, clave_hash)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            $alta_usuario->execute([
                $datos_usuario['nombre'],
                $datos_usuario['apellido'],
                $datos_usuario['sexo'],
                $datos_usuario['usuario'],
                $datos_usuario['correo'],
                $clave_hash,
            ]);
            $id_nuevo = (int) $conexion->lastInsertId();

            $alta_factor = $conexion->prepare('INSERT INTO factores_2fa (usuario_id, secreto) VALUES (?, ?)');
            $alta_factor->execute([$id_nuevo, $secreto]);

            return $id_nuevo;
        });
    }

    public function obtenerFactor(int $usuario_id): ?array
    {
        $sentencia = ConexionBD::obtenerConexion()->prepare(
            'SELECT secreto, confirmado, ultimo_paso FROM factores_2fa WHERE usuario_id = ? LIMIT 1'
        );
        $sentencia->execute([$usuario_id]);

        return $sentencia->fetch() ?: null;
    }

    /** Guarda el paso TOTP aceptado y marca el factor como confirmado (primer código válido). */
    public function registrarPasoAceptado(int $usuario_id, int $paso): void
    {
        $sentencia = ConexionBD::obtenerConexion()->prepare(
            'UPDATE factores_2fa SET ultimo_paso = ?, confirmado = 1 WHERE usuario_id = ?'
        );
        $sentencia->execute([$paso, $usuario_id]);
    }

    public function actualizarHash(int $usuario_id, string $hash_nuevo): void
    {
        $sentencia = ConexionBD::obtenerConexion()->prepare('UPDATE usuarios SET clave_hash = ? WHERE id = ?');
        $sentencia->execute([$hash_nuevo, $usuario_id]);
    }

    private function existe(string $sql, string $valor): bool
    {
        $sentencia = ConexionBD::obtenerConexion()->prepare($sql);
        $sentencia->execute([$valor]);

        return $sentencia->fetchColumn() !== false;
    }
}
