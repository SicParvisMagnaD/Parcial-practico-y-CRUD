<?php
declare(strict_types=1);

/*
 * Arranque común: autocarga de clases (nucleo/ y dominio/) y utilidades
 * compartidas por vistas y endpoints.
 */

spl_autoload_register(static function (string $clase): void {
    foreach (['nucleo', 'dominio'] as $carpeta) {
        $archivo = dirname(__DIR__) . '/' . $carpeta . '/' . $clase . '.php';
        if (is_file($archivo)) {
            require_once $archivo;
            return;
        }
    }
});

/** Escapa para imprimir en HTML. Todo dato de usuario que se muestre pasa por aquí. */
function h(?string $texto): string
{
    return Sanitizador::paraHtml($texto ?? '');
}

/** Redirección con salida inmediata (solo para vistas). */
function ir_a(string $destino): never
{
    header('Location: ' . $destino);
    exit;
}
