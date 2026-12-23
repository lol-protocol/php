<?php

declare(strict_types=1);

namespace Tests\App\Routing;

use App\Support\Rutas\Router;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\PruebaDeFiltrosEnLaRuta;

/**
 * UrlHelper::filtrado(): the link it writes is canonical and reads back.
 */
class FiltrosEnLaRutaEnlacesTest extends PruebaDeFiltrosEnLaRuta
{
    /** @return array<string, array{array<string, int|string>, string}> */
    public static function enlaces(): array
    {
        return [
            'sin filtros' => [[], '/1001/'],
            'un atributo' => [['atributo' => 48213], '/1001/48213/'],
            'una etiqueta (rellena con ceros)' => [['etiqueta' => 7], '/1001/000007/'],
            'un atributo corto se rellena' => [['atributo' => 5], '/1001/00005/'],
            'siempre el ancho menor primero' => [['etiqueta' => 520002, 'atributo' => 48213], '/1001/48213/520002/'],
            'ya en orden' => [['atributo' => 48213, 'etiqueta' => 520002], '/1001/48213/520002/'],
        ];
    }

    /** @param array<string, int|string> $filtros */
    #[DataProvider('enlaces')]
    public function testFiltrado(array $filtros, string $esperado): void
    {
        $this->assertSame($esperado, $this->ayudante()->filtrado('grupo', 1001, $filtros));
    }

    public function testFiltradoRejectsAnUnknownType(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->ayudante()->filtrado('grupo', 1001, ['marciano' => 1]);
    }

    /** The link and the router agree: what filtrado() writes is what the router reads back, and it is canonical. */
    public function testWhatFiltradoWritesIsCanonicalAndReadsBack(): void
    {
        $url = $this->ayudante()->filtrado('grupo', 1001, ['etiqueta' => 520002, 'atributo' => 48213]);

        $this->assertNull(Router::canonica($url));
        $match = $this->estrategia->resolve(array_values(array_filter(explode('/', $url))), $this->config);
        $this->assertSame(['atributo' => '48213', 'etiqueta' => '520002'], $match['params']['filtros'] ?? null);
    }
}
