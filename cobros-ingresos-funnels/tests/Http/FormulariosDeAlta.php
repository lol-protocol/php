<?php

declare(strict_types=1);

namespace App\Tests\Http;

use App\Http\EnvioUnico;

/**
 * Los tres formularios de alta (boleta, pago y cliente) llenos con datos validos y con sus tokens, como los mandaria el navegador.
 * Cada prueba cambia solo el campo que le importa. Lo usa AltasTestCase, de donde salen CLIENTE y olvidarToken().
 */
trait FormulariosDeAlta
{
    /**
     * Abre la pantalla y saca sus dos tokens; el de envio se borra de la base al terminar.
     *
     * @return array<string, string>
     */
    protected function tokensDe(string $pantalla): array
    {
        $formulario = $this->get($pantalla)['cuerpo'];
        $envio = self::campoOculto($formulario, EnvioUnico::CAMPO);
        $this->olvidarToken($envio);

        return ['csrf_token' => self::campoOculto($formulario, 'csrf_token'), EnvioUnico::CAMPO => $envio];
    }

    /**
     * @param array<string, scalar> $cambios
     * @return array<string, scalar>
     */
    protected function datosDeBoleta(array $cambios = []): array
    {
        return $cambios + $this->tokensDe(self::BOLETA_NUEVA) + [
            'cliente_id' => self::CLIENTE, 'concepto' => 'Boleta HTTP', 'monto' => '500.00',
            'fecha_emision' => '2020-03-01', 'fecha_vencimiento' => '2020-04-01',
        ];
    }

    /**
     * @param int|string $boletaId '' es un anticipo
     * @param array<string, scalar> $cambios
     * @return array<string, scalar>
     */
    protected function datosDePago(int|string $boletaId, array $cambios = []): array
    {
        return $cambios + $this->tokensDe(self::PAGO_NUEVO) + [
            'cliente_id' => self::CLIENTE, 'boleta_id' => $boletaId, 'monto' => '10.00',
            'fecha_pago' => '2020-01-20', 'metodo' => 'tarjeta',
        ];
    }

    /**
     * El cliente que se cree con ese email se borra al terminar.
     *
     * @param array<string, scalar> $cambios
     * @return array<string, scalar>
     */
    protected function datosDeCliente(string $email, array $cambios = []): array
    {
        $this->borrarClienteAlTerminar($email);

        return $cambios + $this->tokensDe(self::CLIENTE_NUEVO) + [
            'nombre' => 'Cliente HTTP', 'email' => $email, 'pais_codigo' => 'AR', 'ciudad' => 'Rosario', 'idioma' => 'Espanol',
            'genero' => 'No especifica', 'fecha_nacimiento' => '1990-05-05', 'sin_restricciones' => '1', 'segmento' => 'general',
        ];
    }

    /** Un email de prueba que no se repite. */
    protected static function emailNuevo(string $prefijo): string
    {
        return $prefijo . '-' . uniqid() . '@example.com';
    }

    /**
     * El formulario volvio con su error (200, sin redirigir).
     *
     * @param array{status: int, location: ?string, cuerpo: string, cabeceras: string} $respuesta
     */
    protected function assertRechazado(string $mensaje, array $respuesta, string $contexto = ''): void
    {
        $this->assertStatus(200, $respuesta, $contexto);
        self::assertStringContainsString($mensaje, $respuesta['cuerpo'], $contexto);
    }
}
