<?php

namespace Tests;

use Marcalibros\IniSize;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class IniSizeTest extends TestCase
{
    /** @return array<string, array{string, int}> */
    public static function values(): array
    {
        return [
            'megabytes' => ['8M', 8_388_608],
            'kilobytes' => ['512K', 524_288],
            'gigabytes' => ['1G', 1_073_741_824],
            'minúscula' => ['2m', 2_097_152],
            'con espacio' => ['2 M', 2_097_152],
            'bytes' => ['1000', 1000],
            'sin límite' => ['0', 0],
            'menos uno' => ['-1', 0],
            'vacío' => ['', 0],
            'basura' => ['abc', 0],
        ];
    }

    #[DataProvider('values')]
    public function testToBytes(string $value, int $expected): void
    {
        $this->assertSame($expected, IniSize::toBytes($value));
    }

    public function testReadsADirective(): void
    {
        $this->assertSame(IniSize::toBytes((string) ini_get('post_max_size')), IniSize::read('post_max_size'));
        $this->assertSame(0, IniSize::read('no_existe_esta_directiva'));
    }
}
