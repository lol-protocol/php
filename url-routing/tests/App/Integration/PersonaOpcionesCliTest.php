<?php

declare(strict_types=1);

namespace Tests\App\Integration;

/** bin/persona.php: reaplicar tras restaurar una copia, lo que rechaza y qué dice con la base sin migrar. */
final class PersonaOpcionesCliTest extends PruebaDePersonaCli
{

    public function testReaplicarRemovesAgainWhoCameBackWithABackup(): void
    {
        $this->assertStringContainsString('no hay nada que volver a quitar', $this->correr('reaplicar')[1]);
        $this->correr('suprimir', (string)self::ELLA, '--confirmar');
        $this->db->ejecutar("INSERT INTO personas (id, nombres, apellidos) VALUES (?, 'Rosa Elena', 'Quintana Soto')", [self::ELLA]);

        [$codigo, $salida] = $this->correr('reaplicar');
        $this->assertSame(0, $codigo);
        $this->assertStringContainsString('volvió con la copia de seguridad: ' . self::ELLA, $salida);
        $this->assertStringContainsString('Nada cambió', $salida);
        $this->assertTrue($this->existe(self::ELLA), 'a dry run changes nothing');

        [$codigo, $salida] = $this->correr('reaplicar', '--confirmar');
        $this->assertSame(0, $codigo);
        $this->assertStringContainsString('Quitadas otra vez', $salida);
        $this->assertFalse($this->existe(self::ELLA));
    }

    public function testRefusesWhatItDoesNotUnderstand(): void
    {
        $casos = [
            [], ['hola'], ['acceso'], ['acceso', 'abc'], ['acceso', '1', '2'], ['acceso', '1', '--confirmar'],
            ['suprimir'], ['suprimir', '1', '--pedido=x'], ['suprimir', '1', '--borrar'], ['reaplicar', '5'], ['reaplicar', '--pedido=1'],
        ];
        foreach ($casos as $args) {
            [$codigo, $salida, $error] = $this->correr(...$args);

            $this->assertSame(2, $codigo, implode(' ', $args));
            $this->assertSame('', $salida, implode(' ', $args));
            $this->assertStringContainsString('Uso: php bin/persona.php', $error, implode(' ', $args));
        }
        $this->assertTrue($this->existe(self::ELLA));
    }

    public function testSaysSoWhenTheDatabaseIsNotMigrated(): void
    {
        $vacia = tempnam(sys_get_temp_dir(), 'persona_vacia_') . '.sqlite';
        try {
            [$codigo, $salida, $error] = $this->ejecutarComando('persona', ['acceso', (string)self::ELLA], ['DB_DSN_GENEALOGY' => 'sqlite:' . $vacia]);

            $this->assertSame(2, $codigo);
            $this->assertSame('', $salida);
            $this->assertStringContainsString('bin/migrate.php genealogy', $error);
        } finally {
            self::borrarBase($vacia);
        }
    }
}
