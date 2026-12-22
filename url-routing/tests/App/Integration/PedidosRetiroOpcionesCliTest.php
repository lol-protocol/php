<?php

declare(strict_types=1);

namespace Tests\App\Integration;

/** bin/pedidos-retiro.php: where the deadline comes from, what it refuses and what it says when the database is not migrated. */
final class PedidosRetiroOpcionesCliTest extends PruebaDePedidosRetiroCli
{

    public function testTheDeadlineComesFromTheFlagOrTheEnvironment(): void
    {
        $this->pedido(5);

        $this->assertSame(0, $this->correr()[0], '5 hours is on time for the default 24');
        $this->assertSame(1, $this->correr(['--horas=4'])[0], 'late for 4');
        $this->assertSame(1, $this->correr([], ['RETIRO_PLAZO_HORAS' => '2'])[0], 'late for the environment\'s 2');
        $this->assertSame(0, $this->correr(['--horas=48'], ['RETIRO_PLAZO_HORAS' => '2'])[0], 'the flag wins');
    }

    public function testRefusesWhatItDoesNotUnderstand(): void
    {
        foreach ([['--horas=0'], ['--horas=abc'], ['--horas=9000'], ['--horas'], ['--ocultar=si'], ['--solo-ocultados'], ['hola']] as $args) {
            [$codigo, $salida, $error] = $this->correr($args);

            $this->assertSame(2, $codigo, implode(' ', $args));
            $this->assertSame('', $salida, implode(' ', $args));
            $this->assertStringContainsString('Uso: php bin/pedidos-retiro.php', $error, implode(' ', $args));
        }
    }

    public function testSaysSoWhenTheDatabaseIsNotMigrated(): void
    {
        $vacia = tempnam(sys_get_temp_dir(), 'pedidos_vacia_') . '.sqlite';
        try {
            [$codigo, $salida, $error] = $this->correr([], ['DB_DSN_GENEALOGY' => 'sqlite:' . $vacia]);
        } finally {
            @unlink($vacia);
            @unlink(substr($vacia, 0, -7));
        }

        $this->assertSame(2, $codigo);
        $this->assertSame('', $salida);
        $this->assertStringContainsString('bin/migrate.php genealogy', $error);
    }
}
