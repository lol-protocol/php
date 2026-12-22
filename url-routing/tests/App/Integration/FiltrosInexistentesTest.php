<?php

declare(strict_types=1);

namespace Tests\App\Integration;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\PruebaDeSitio;

/** Un filtro que no puede existir es un 404, y con dígito de control se revisa el id sin consultar la base. */
final class FiltrosInexistentesTest extends PruebaDeSitio
{

    /** @return array<string, array{string}> */
    public static function filtrosQueNoExisten(): array
    {
        return [
            'un color que no existe' => ['/1001/48999/'],
            'una etiqueta que no existe' => ['/1001/520999/'],
            'una categoría que no existe' => ['/1099/48213/'],
            'dos colores' => ['/1001/48213/48214/'],
            'un producto como filtro' => ['/1001/81372047/'],
            'un ancho que no es ningún tipo' => ['/1001/482/'],
            'una acción: la categoría no tiene' => ['/1001/1/'],
            'un filtro a un color (no los filtran)' => ['/48213/1001/'],
            'un filtro a un producto' => ['/81372047/48213/'],
            'más allá de los filtros' => ['/1001/48213/520002/48214/'],
        ];
    }

    #[DataProvider('filtrosQueNoExisten')]
    public function testAFilterThatCannotBeIsA404(string $uri): void
    {
        $this->assertSame(404, $this->get(self::POS, $uri)[0], $uri);
    }

    /** The filters are ids too: with the check digit on, one that does not add up is turned away without a query. */
    public function testWithACheckDigitAFilterIdIsCheckedToo(): void
    {
        [$codigo, $cuerpo] = $this->get(self::POS, '/1007/48213/', entorno: ['IDS_DIGITO_VERIFICADOR' => 'true']);

        $this->assertSame(404, $codigo);
        $this->assertStringContainsString('dígito', $cuerpo, '1007 adds up, 48213 does not: the filter is what is refused');
    }

    /**
     * With the check digit on, an id that does not add up is a 404 that never reaches the database; one that does
     * add up is looked up as always. 6128473101 happens to be valid (the demo's ids are plain numbers), 6128473105
     * exists and is not: with the setting off both are the pages they are.
     */
    public function testACheckDigitTurnsAwayAMisspelledIdWithoutAQuery(): void
    {
        $activo = ['IDS_DIGITO_VERIFICADOR' => 'true'];

        $this->assertSame(200, $this->get(self::GENEALOGIA, '/6128473101/', entorno: $activo)[0], 'valid and present');
        [$codigo, $cuerpo] = $this->get(self::GENEALOGIA, '/6128473105/', entorno: $activo);
        $this->assertSame(404, $codigo, 'present, but its digit does not add up');
        $this->assertStringContainsString('dígito', $cuerpo);
        $this->assertSame(404, $this->get(self::GENEALOGIA, '/6128473105/1/', entorno: $activo)[0], 'also its actions');

        [$codigo, $cuerpo] = $this->get(self::GENEALOGIA, '/6128473107/', entorno: ['IDS_DIGITO_VERIFICADOR' => 'false']);
        $this->assertSame(200, $codigo, 'off: ids are plain numbers');
        $this->assertStringNotContainsString('dígito de verificación', $cuerpo);
    }
}
