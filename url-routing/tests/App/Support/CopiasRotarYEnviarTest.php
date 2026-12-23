<?php

declare(strict_types=1);

namespace Tests\App\Support;

use App\Support\Operacion\Copias;
use Tests\Support\PruebaDeCopias;

/**
 * Copies: rotating the old ones of a site and sending a copy with a command.
 */
class CopiasRotarYEnviarTest extends PruebaDeCopias
{
    public function testRotatingDeletesOnlyTheOldCopiesOfThatSite(): void
    {
        $copias = new Copias($this->dir . '/copias', 30);
        mkdir($this->dir . '/copias');
        $dia = static fn(int $atras): string => date('Y-m-d', strtotime("-{$atras} days"));
        $archivos = [
            "genealogy-{$dia(31)}.dump" => true,   // one day too old: goes
            "genealogy-{$dia(400)}.sqlite" => true,
            "genealogy-{$dia(30)}.dump" => false,  // exactly the retention: stays
            'genealogy-' . date('Y-m-d') . '.dump' => false,
            "pos-{$dia(90)}.sqlite" => false,      // another site: not this call's business
            "genealogy-{$dia(90)}.txt" => false,   // not a copy
            "notas-{$dia(90)}" => false,
            'genealogy-ayer.dump' => false,
        ];
        foreach (array_keys($archivos) as $nombre) {
            file_put_contents($this->dir . '/copias/' . $nombre, 'x');
        }

        $borrados = $copias->rotar('genealogy');

        sort($borrados);
        $esperados = array_keys(array_filter($archivos));
        sort($esperados);
        $this->assertSame($esperados, $borrados);
        foreach ($archivos as $nombre => $seBorra) {
            $this->assertSame(!$seBorra, file_exists($this->dir . '/copias/' . $nombre), $nombre);
        }
        array_map('unlink', glob($this->dir . '/copias/*') ?: []);
    }

    public function testTheSendCommandGetsTheQuotedPath(): void
    {
        $copias = new Copias($this->dir . '/copias');
        mkdir($this->dir . '/copias');
        $origen = $this->dir . "/copias/con espacio y 'comilla'.sqlite";
        file_put_contents($origen, 'contenido');
        $destino = $this->dir . '/copias/enviado';

        $copias->enviar('cp {archivo} ' . escapeshellarg($destino), $origen);

        $this->assertSame('contenido', file_get_contents($destino));
        unlink($origen);
        unlink($destino);
    }

    public function testAFailingSendCommandIsAnErrorAndOneWithoutThePlaceholderIsRefused(): void
    {
        $copias = new Copias($this->dir . '/copias');

        try {
            $copias->enviar('sh -c "echo no hay red >&2; exit 3" {archivo}', $this->dir . '/x');
            $this->fail('the command failed');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('falló', $e->getMessage());
            $this->assertStringContainsString('no hay red', $e->getMessage());
        }
        $this->expectException(\InvalidArgumentException::class);
        $copias->enviar('true', $this->dir . '/x');
    }
}
