<?php
declare(strict_types=1);

/**
 * Modelo del formulario de registro. Cada método responde una sola pregunta:
 *   cargar()               -> ¿qué datos limpios llegaron?
 *   validar()              -> ¿el formato es correcto? (no consulta la BD)
 *   validarDisponibilidad()-> ¿usuario y correo están libres? (única parte que consulta la BD)
 *   datosParaGuardar() / claveEnTextoPlano() -> entrega de lo ya validado
 */
final class FormularioRegistro
{
    private const MIN_CLAVE = 8;
    private const MAX_CLAVE = 72; // bcrypt ignora lo que pase de 72 bytes

    private array $limpios = [];
    private string $clave = '';
    private string $clave_confirmacion = '';

    public function cargar(array $entrada): static
    {
        $this->limpios = [
            'nombre'   => Sanitizador::nombrePropio((string) ($entrada['nombre'] ?? '')),
            'apellido' => Sanitizador::nombrePropio((string) ($entrada['apellido'] ?? '')),
            'sexo'     => Sanitizador::sexo((string) ($entrada['sexo'] ?? '')),
            'usuario'  => Sanitizador::usuario((string) ($entrada['usuario'] ?? '')),
            'correo'   => Sanitizador::correo((string) ($entrada['correo'] ?? '')),
        ];
        // Nota: las contraseñas no se sanitizan; alterarlas cambiaría lo que la persona eligió.
        $this->clave = (string) ($entrada['clave'] ?? '');
        $this->clave_confirmacion = (string) ($entrada['clave_confirmacion'] ?? '');

        return $this;
    }

    public function validar(): array
    {
        return array_filter([
            'nombre'             => $this->errorNombre(),
            'apellido'           => $this->errorApellido(),
            'sexo'               => $this->errorSexo(),
            'usuario'            => $this->errorUsuario(),
            'correo'             => $this->errorCorreo(),
            'clave'              => $this->errorClave(),
            'clave_confirmacion' => $this->errorConfirmacion(),
        ]);
    }

    public function validarDisponibilidad(RepositorioUsuarios $repositorio): array
    {
        $ocupados = [];
        if ($this->limpios['usuario'] !== '' && $repositorio->existeUsuario($this->limpios['usuario'])) {
            $ocupados['usuario'] = 'Ese nombre de usuario ya está en uso.';
        }
        if ($this->limpios['correo'] !== '' && $repositorio->existeCorreo($this->limpios['correo'])) {
            $ocupados['correo'] = 'Ese correo ya está registrado.';
        }

        return $ocupados;
    }

    public function datosParaGuardar(): array
    {
        return $this->limpios;
    }

    public function claveEnTextoPlano(): string
    {
        return $this->clave;
    }

    private function errorNombre(): ?string
    {
        return $this->limpios['nombre'] === '' ? 'Escribe tu nombre (2 a 60 letras).' : null;
    }

    private function errorApellido(): ?string
    {
        return $this->limpios['apellido'] === '' ? 'Escribe tu apellido (2 a 60 letras).' : null;
    }

    private function errorSexo(): ?string
    {
        return $this->limpios['sexo'] === '' ? 'Selecciona una opción de la lista.' : null;
    }

    private function errorUsuario(): ?string
    {
        return $this->limpios['usuario'] === ''
            ? 'De 4 a 20 caracteres: letras, números o guion bajo.'
            : null;
    }

    private function errorCorreo(): ?string
    {
        return $this->limpios['correo'] === '' ? 'Escribe un correo válido.' : null;
    }

    private function errorClave(): ?string
    {
        $largo = mb_strlen($this->clave);

        if ($largo < self::MIN_CLAVE) {
            return 'La contraseña debe tener al menos ' . self::MIN_CLAVE . ' caracteres.';
        }
        if ($largo > self::MAX_CLAVE) {
            return 'La contraseña no puede pasar de ' . self::MAX_CLAVE . ' caracteres.';
        }
        if (!preg_match('/\p{L}/u', $this->clave) || !preg_match('/\d/', $this->clave)) {
            return 'Incluye al menos una letra y un número.';
        }

        return null;
    }

    private function errorConfirmacion(): ?string
    {
        return hash_equals($this->clave, $this->clave_confirmacion) ? null : 'Las contraseñas no coinciden.';
    }
}
