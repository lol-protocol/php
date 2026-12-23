<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use App\Dominio\ReglasDeCliente;
use App\Operaciones\AltaDeCliente;

/** Lo que hace el alta cuando la base la rechaza: avisar en el formulario y dejar en el log el codigo, nunca los datos del cliente. */
final class AltaDeClienteTest extends IntegracionTestCase
{
    public function testUnEmailRepetidoAvisaYElLogNoTieneDatosDelCliente(): void
    {
        $email = 'alta-repetida-' . uniqid() . '@example.com';
        $post = [
            'nombre' => 'Nombre Reservado', 'email' => $email, 'pais_codigo' => 'AR', 'ciudad' => 'Rosario', 'idioma' => 'Espanol',
            'fecha_nacimiento' => date('Y-m-d', strtotime('-40 years')), ReglasDeCliente::CAMPO_SIN_RESTRICCIONES => '1',
        ];
        self::assertArrayHasKey('redireccion', AltaDeCliente::desdeFormulario($post, bin2hex(random_bytes(16))));

        $log = (string) tempnam(sys_get_temp_dir(), 'log');
        $anterior = (string) ini_set('error_log', $log);
        try {
            $resultado = AltaDeCliente::desdeFormulario($post, bin2hex(random_bytes(16)));
        } finally {
            ini_set('error_log', $anterior);
            $escrito = (string) file_get_contents($log);
            unlink($log);
        }

        self::assertSame(['error' => 'Ya existe un cliente con ese email.'], $resultado);
        self::assertStringContainsString('SQLSTATE 23505', $escrito);
        self::assertStringNotContainsString($email, $escrito);
        self::assertStringNotContainsString('Nombre Reservado', $escrito);
    }
}
