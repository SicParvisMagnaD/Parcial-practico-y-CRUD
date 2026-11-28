<?php
declare(strict_types=1);

/**
 * TOTP (RFC 6238) sobre HMAC-SHA1, 6 dígitos, intervalos de 30 s: la configuración
 * por defecto de Google Authenticator, Microsoft Authenticator y Authy.
 */
final class Totp
{
    public function __construct(
        private readonly int $digitos = 6,
        private readonly int $periodo = 30,
        private readonly int $ventana = 1
    ) {
    }

    /** 20 bytes aleatorios (160 bits) codificados en base32 = 32 caracteres. */
    public function generarSecreto(int $bytes = 20): string
    {
        return Base32::codificar(random_bytes($bytes));
    }

    public function pasoActual(?int $instante = null): int
    {
        return intdiv($instante ?? time(), $this->periodo);
    }

    public function codigoParaPaso(string $secreto_base32, int $paso): string
    {
        $llave_binaria = Base32::decodificar($secreto_base32);
        $contador      = pack('J', $paso); // 8 bytes, big-endian
        $huella        = hash_hmac('sha1', $contador, $llave_binaria, true);

        // Truncado dinámico (RFC 4226, sección 5.3)
        $desplazamiento = ord($huella[19]) & 0x0F;
        $numero = (
            ((ord($huella[$desplazamiento])     & 0x7F) << 24) |
            ((ord($huella[$desplazamiento + 1]) & 0xFF) << 16) |
            ((ord($huella[$desplazamiento + 2]) & 0xFF) << 8)  |
             (ord($huella[$desplazamiento + 3]) & 0xFF)
        ) % (10 ** $this->digitos);

        return str_pad((string) $numero, $this->digitos, '0', STR_PAD_LEFT);
    }

    /**
     * Revisa el paso actual y los vecinos (tolerancia a desfase de reloj).
     * Devuelve el paso que coincidió o null. Solo se aceptan pasos mayores que
     * $ultimo_paso_usado: así un mismo código no sirve dos veces.
     */
    public function verificar(string $secreto_base32, string $codigo, int $ultimo_paso_usado = 0, ?int $instante = null): ?int
    {
        if (!preg_match('/^\d{' . $this->digitos . '}$/', $codigo)) {
            return null;
        }

        $centro = $this->pasoActual($instante);
        for ($desfase = -$this->ventana; $desfase <= $this->ventana; $desfase++) {
            $paso_candidato = $centro + $desfase;
            if ($paso_candidato <= $ultimo_paso_usado) {
                continue;
            }
            // hash_equals: comparación de tiempo constante, igual que con el token CSRF
            if (hash_equals($this->codigoParaPaso($secreto_base32, $paso_candidato), $codigo)) {
                return $paso_candidato;
            }
        }

        return null;
    }

    /** URI que leen las apps de autenticación (formato otpauth://, vía QR). */
    public function urlOtpauth(string $emisor, string $cuenta, string $secreto_base32): string
    {
        $etiqueta = rawurlencode($emisor) . ':' . rawurlencode($cuenta);

        return sprintf(
            'otpauth://totp/%s?secret=%s&issuer=%s&algorithm=SHA1&digits=%d&period=%d',
            $etiqueta,
            $secreto_base32,
            rawurlencode($emisor),
            $this->digitos,
            $this->periodo
        );
    }
}
