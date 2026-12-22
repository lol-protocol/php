<?php

declare(strict_types=1);

namespace Tests\App\Support;

use App\Support\Privacidad;
use PHPUnit\Framework\Attributes\DataProvider;

/** Privacidad: un alias inválido se rechaza antes de llegar al SQL, y el tipo y el campo de un evento deben ser conocidos. */
final class PrivacidadAliasTest extends PruebaDePrivacidadSql
{

    #[DataProvider('aliasInvalidos')]
    public function testAnInvalidAliasIsRejectedBeforeItReachesSql(string $alias): void
    {
        $this->expectException(\InvalidArgumentException::class);

        Privacidad::publica()->sqlViva($alias);
    }

    #[DataProvider('aliasInvalidos')]
    public function testSiVisibleRejectsInvalidAliasesToo(string $alias): void
    {
        $this->expectException(\InvalidArgumentException::class);

        Privacidad::publica()->siVisible('SELECT 1', $alias);
    }

    #[DataProvider('aliasInvalidos')]
    public function testSqlEventoDeRejectsInvalidAliasesToo(string $alias): void
    {
        $this->expectException(\InvalidArgumentException::class);

        Privacidad::publica()->sqlEventoDe($alias, 'nacimiento', 'fecha');
    }

    /** @return array<string, array{string, string}> [tipo, campo] */
    public static function eventosInvalidos(): array
    {
        return [
            'tipo vacío' => ['', 'fecha'],
            'tipo con comilla' => ["nacimiento' OR 1=1 --", 'fecha'],
            'tipo con espacio' => ['naci miento', 'fecha'],
            'campo desconocido' => ['nacimiento', 'descripcion'],
            'campo con inyección' => ['nacimiento', 'fecha; DROP TABLE sucesos'],
        ];
    }

    #[DataProvider('eventosInvalidos')]
    public function testSqlEventoDeRejectsWhatIsNotAPlainEventTypeAndKnownField(string $tipo, string $campo): void
    {
        $this->expectException(\InvalidArgumentException::class);

        Privacidad::publica()->sqlEventoDe('p', $tipo, $campo);
    }
}
