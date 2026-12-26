<?php

namespace Tests\PhoneDirectory;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use PhoneDirectory\LinkText;

/** Which ways of writing a street count as the same address. */
class LinkTextTest extends TestCase
{
    /** @return array<string, array{string, string, bool}> */
    public static function streets(): array
    {
        return [
            'calle abreviada' => ['C/ Luna 3', 'Calle Luna 3', true],
            'pegada, en mayúsculas y con coma' => ['C/LUNA, 3', 'Calle Luna 3', true],
            'avenida' => ['Avda. Sol 9', 'AVENIDA SOL 9', true],
            'plaza' => ['Pza. Mayor 1', 'Plaza Mayor 1', true],
            'rua' => ['R. Augusta 100', 'Rua Augusta 100', true],
            'inglés' => ['12 Oak St.', '12 Oak Street', true],
            'boulevard' => ['8 bd Voltaire', '8 boulevard Voltaire', true],
            'avenue en francés' => ['Av. Foch 12', 'Avenue Foch 12', true],
            'ave en inglés' => ['9 Park Ave', '9 Park Avenue', true],
            'strasse' => ['Hauptstr. 5', 'Hauptstraße 5', true],
            'via' => ['V. Roma 10', 'Via Roma 10', true],
            'piazza' => ['P.za Duomo 1', 'Piazza Duomo 1', true],
            'pl' => ['Pl. Mayor 1', 'Plaza Mayor 1', true],
            'cl' => ['Cl. Luna 3', 'Calle Luna 3', true],
            'con n.º' => ['Calle Luna, n.º 3', 'Calle Luna 3', true],
            'con núm.' => ['Calle Luna núm. 3', 'Calle Luna 3', true],
            'de la' => ['Calle de la Luna 3', 'Calle Luna 3', true],
            'el piso sí cuenta' => ['Calle Luna 3, 2.º B', 'Calle Luna 3', false],
            'otro número' => ['C/ Luna 3', 'Calle Luna 33', false],
            'otro tipo de vía' => ['Plaza Luna 3', 'Calle Luna 3', false],
        ];
    }

    #[DataProvider('streets')]
    public function testStreetKey(string $one, string $other, bool $same): void
    {
        $this->assertSame($same, LinkText::streetKey($one) === LinkText::streetKey($other));
    }

    public function testAStreetWithNoLatinLettersHasNoKey(): void
    {
        $this->assertSame('', LinkText::streetKey('12'));
        $this->assertSame('', LinkText::streetKey('ул. Мира 12'));
    }
}
