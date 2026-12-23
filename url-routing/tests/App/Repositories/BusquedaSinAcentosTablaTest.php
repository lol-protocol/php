<?php

declare(strict_types=1);

namespace Tests\App\Repositories;

use App\Repositories\Repository;
use Tests\Support\PruebaDeBusquedaSinAcentos;

/**
 * The accent table: every entry is a non-ASCII letter that becomes an ASCII one, and the combining marks are Latin.
 */
class BusquedaSinAcentosTablaTest extends PruebaDeBusquedaSinAcentos
{
    public function testCadaEntradaEsUnaLetraNoASCIIQueSeVuelveUnaLetraASCII(): void
    {
        foreach (self::acentos() as $letra => $base) {
            $this->assertSame(1, mb_strlen((string)$letra), "{$letra} is more than one code point");
            $this->assertGreaterThan(127, mb_ord((string)$letra), "{$letra} is ASCII: sinAcentos() skips the translation for ASCII texts");
            $this->assertMatchesRegularExpression('/^[a-z]$/', $base, "{$letra} => {$base}");
        }
    }

    public function testCadaLetraTieneSuMayusculaYSuMinuscula(): void
    {
        $acentos = self::acentos();

        foreach ($acentos as $letra => $base) {
            // dotless i has no ASCII capital to list: its capital is "I", which LOWER() already handles
            if ($letra === 'ı') {
                continue;
            }
            $otra = mb_strtolower((string)$letra) === $letra ? mb_strtoupper((string)$letra) : mb_strtolower((string)$letra);
            // "İ" lowercases to "i" plus a combining dot, which is erased on its own
            if ($letra === 'İ') {
                continue;
            }
            $this->assertArrayHasKey($otra, $acentos, "{$letra} is listed but {$otra} is not");
            $this->assertSame($base, $acentos[$otra], "{$letra} and {$otra} must become the same letter");
        }
    }

    public function testLasMarcasCombinantesSonDelBloqueLatino(): void
    {
        $marcas = (new \ReflectionClassConstant(Repository::class, 'MARCAS_COMBINANTES'))->getValue();

        $this->assertNotSame('', $marcas);
        foreach (mb_str_split($marcas) as $marca) {
            $this->assertGreaterThanOrEqual(0x0300, mb_ord($marca));
            $this->assertLessThanOrEqual(0x036F, mb_ord($marca));
        }
        $this->assertSame(count(array_unique(mb_str_split($marcas))), mb_strlen($marcas), 'a mark is listed twice');
    }
}
