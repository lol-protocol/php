<?php

namespace Tests\PhoneDirectory;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use PhoneDirectory\PhoneKey;

/** Qué formas de escribir un teléfono cuentan como el mismo número. */
class PhoneKeyTest extends TestCase
{
	/** @return array<string, array{string, string, bool}> */
	public static function phones(): array
	{
		return [
			'espacio y guion' => ['555-0002', '555 0002', true],
			'prefijo con +' => ['+34 91 234 56 78', '91 234 56 78', true],
			'prefijo con 00' => ['0034 912345678', '91 234 56 78', true],
			'cero nacional' => ['+33 1 42 68 53 00', '01.42.68.53.00', true],
			'cero entre paréntesis' => ['+44 (0)20 7946 0000', '020 7946 0000', true],
			'Estados Unidos sin +' => ['1-555-123-4567', '(555) 123-4567', true],
			'otro número' => ['555-0002', '555-0003', false],
			'otra central' => ['BUtterfield 8-4521', 'PEnnsylvania 8-4521', false],
		];
	}

	#[DataProvider('phones')]
	public function testOf(string $one, string $other, bool $same): void
	{
		$this->assertSame($same, PhoneKey::of($one) === PhoneKey::of($other));
	}

	public function testAPhoneWithoutDigitsHasNoKey(): void
	{
		$this->assertSame('', PhoneKey::of(null));
		$this->assertSame('', PhoneKey::of(' - '));
	}
}
