<?php

declare(strict_types=1);

namespace Tests\App\Integration;

use PHPUnit\Framework\Attributes\DataProvider;

/** Cabeceras de respuesta: una entrega viva no dice de dónde se enlazó, una muerta responde como un enlace inventado, el GEDCOM lleva noindex y un grupo fusionado redirige. */
final class ResponseHeadersEntregasTest extends PruebaDeCabecerasDeRespuesta
{

    /**
     * The page of a delivery with a key has the token in its URL, so the browser must not hand that URL to any other
     * site as the Referer, and nothing may store it. It is sent in place of the site's own policy, not next to it.
     */
    public function testALiveDeliveryNeverSaysWhereItWasLinkedFrom(): void
    {
        $r = $this->pedirAlServidor(self::GENEALOGIA, '/e/' . self::$entregas['vigente'] . '/');

        $this->assertSame(200, $r['status']);
        $this->assertArrayHasKey('x-content-type-options', $r['headers'], 'headers are not being observed');
        $this->assertSame(['no-referrer'], $r['headers']['referrer-policy'] ?? null, 'one Referrer-Policy, and it is no-referrer');
        $this->assertSame(['noindex'], $r['headers']['x-robots-tag'] ?? null);
        $this->assertStringContainsString('no-store', implode(',', $r['headers']['cache-control'] ?? []));
        $this->assertStringNotContainsString('<a href="http', $r['body'], 'and no link leaves the page');
    }

    /**
     * An expired or revoked delivery must look exactly like a link nobody ever made, headers included: if only the dead
     * one sent a header of its own, anyone with a token could tell it once existed.
     *
     * @return array<string, array{string}>
     */
    public static function entregasMuertas(): array
    {
        return ['vencida' => ['vencida'], 'revocada' => ['revocada']];
    }

    #[DataProvider('entregasMuertas')]
    public function testADeadDeliveryAnswersExactlyLikeALinkMadeUp(string $cual): void
    {
        $muerta = $this->pedirAlServidor(self::GENEALOGIA, '/e/' . self::$entregas[$cual] . '/');
        $inventada = $this->pedirAlServidor(self::GENEALOGIA, '/e/' . str_repeat('c', 64) . '/');

        $this->assertSame(404, $inventada['status']);
        $this->assertArrayHasKey('x-content-type-options', $inventada['headers'], 'headers are not being observed');
        $this->assertSame(self::huella($inventada), self::huella($muerta), "a {$cual} delivery must look like one made up");
    }

    /** A GEDCOM file is for whoever asked for it; a hidden collection's export must still look like a missing one (above). */
    public function testTheGedcomExportCarriesNoindex(): void
    {
        $respuesta = $this->pedirAlServidor(self::GENEALOGIA, '/1048293/3/', ['Authorization' => 'Basic ' . base64_encode('propietario:' . self::TOKEN)]);

        $this->assertSame(200, $respuesta['status']);
        $this->assertSame(['noindex'], $respuesta['headers']['x-robots-tag']);
    }

    /** @return array<string, array{string, string}> the merged-away grupo's URL => where it moved to */
    public static function grupoFusionado(): array
    {
        return [
            'la página' => ['/582399/', '/582317/'],
            'la red' => ['/582399/1/', '/582317/1/'],
            'la dispersión' => ['/582399/2/', '/582317/2/'],
        ];
    }

    #[DataProvider('grupoFusionado')]
    public function testAMergedGroupRedirectsToTheOneThatStayed(string $vieja, string $nueva): void
    {
        $respuesta = $this->pedirAlServidor(self::GENEALOGIA, $vieja);

        $this->assertSame(301, $respuesta['status']);
        $this->assertSame([$nueva], $respuesta['headers']['location']);
    }
}
