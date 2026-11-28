<?php
declare(strict_types=1);

/**
 * Conexión PDO compartida (singleton). La aplicación siempre entra con un usuario
 * de privilegios mínimos (ver sql/02_usuarios_mysql.sql), nunca con root.
 */
final class ConexionBD
{
    private static ?PDO $principal = null;

    private function __construct()
    {
    }

    public static function obtenerConexion(): PDO
    {
        if (self::$principal === null) {
            self::$principal = self::abrirAparte(
                Configuracion::valor('DB_USER'),
                Configuracion::valor('DB_PASS')
            );
        }

        return self::$principal;
    }

    /**
     * Conexión independiente con otras credenciales. Solo la usa la pantalla de
     * privilegios para comparar usuarios; el resto del sistema usa obtenerConexion().
     */
    public static function abrirAparte(string $usuario_mysql, string $clave_mysql): PDO
    {
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
            Configuracion::valor('DB_HOST'),
            (int) Configuracion::valor('DB_PORT'),
            Configuracion::valor('DB_NAME')
        );

        return new PDO($dsn, $usuario_mysql, $clave_mysql, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    }

    /**
     * begin / commit / rollback en un solo lugar. El callable recibe el PDO activo.
     * Cualquier excepción revierte la operación y se vuelve a lanzar.
     */
    public static function transaccion(callable $fn): mixed
    {
        $conexion_activa = self::obtenerConexion();
        $conexion_activa->beginTransaction();

        try {
            $resultado = $fn($conexion_activa);
            $conexion_activa->commit();
            return $resultado;
        } catch (Throwable $causa) {
            if ($conexion_activa->inTransaction()) {
                $conexion_activa->rollBack();
            }
            throw $causa;
        }
    }
}
