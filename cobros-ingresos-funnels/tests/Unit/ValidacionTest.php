<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Dominio\Validacion;
use PDOException;
use PHPUnit\Framework\TestCase;

final class ValidacionTest extends TestCase
{
    public function testFaltanCamposUsaElRangoDeMonto(): void
    {
        self::assertFalse(Validacion::faltanCampos(['x'], 10.0));
        self::assertTrue(Validacion::faltanCampos(['x'], 0.004));
        self::assertTrue(Validacion::faltanCampos(['x'], INF));
        self::assertTrue(Validacion::faltanCampos([' '], 10.0));
        self::assertFalse(Validacion::faltanCampos(['x']));
    }

    /** El texto del error cambia con el idioma del servidor; el codigo no. Antes se buscaba "unique" en el mensaje. */
    public function testUnEmailRepetidoSeReconoceAunqueElServidorHableOtroIdioma(): void
    {
        self::assertSame(
            'Ya existe un cliente con ese email.',
            Validacion::mensajeDeConflicto(self::errorDeLaBase('23505', 'llave duplicada viola restricción de unicidad'), 'cliente')
        );
        self::assertSame(
            'No se pudo crear el cliente.',
            Validacion::mensajeDeConflicto(self::errorDeLaBase('42P10', 'there is no unique constraint matching'), 'cliente')
        );
    }

    private static function errorDeLaBase(string $codigo, string $mensaje): PDOException
    {
        // Como lo arma PDO: el SQLSTATE va en code, que PDOException guarda como texto.
        return new class ($mensaje, $codigo) extends PDOException {
            public function __construct(string $mensaje, string $codigo)
            {
                parent::__construct($mensaje);
                $this->code = $codigo;
            }
        };
    }
}
