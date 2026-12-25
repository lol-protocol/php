<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Dominio\ValidacionDeTextos;
use PHPUnit\Framework\TestCase;

final class ValidacionDeTextosTest extends TestCase
{
    /** Las columnas son TEXT: sin tope se guardaba un nombre de 100.000 caracteres. */
    public function testUnTextoQueSePasaDeSuLargoSeRechazaConSuMensaje(): void
    {
        self::assertNull(ValidacionDeTextos::primerTextoLargo([['El nombre', str_repeat('a', ValidacionDeTextos::MAX_NOMBRE), ValidacionDeTextos::MAX_NOMBRE]]), 'justo en el maximo entra');
        self::assertSame(
            'El nombre no puede superar los 120 caracteres.',
            ValidacionDeTextos::primerTextoLargo([['El nombre', str_repeat('a', 121), ValidacionDeTextos::MAX_NOMBRE]])
        );
    }

    public function testElMensajeEsElDelPrimerCampoQueSePasa(): void
    {
        $mensaje = ValidacionDeTextos::primerTextoLargo([
            ['El nombre', 'Ana', ValidacionDeTextos::MAX_NOMBRE],
            ['La ciudad', str_repeat('c', ValidacionDeTextos::MAX_CIUDAD + 1), ValidacionDeTextos::MAX_CIUDAD],
            ['El idioma', str_repeat('i', ValidacionDeTextos::MAX_IDIOMA + 1), ValidacionDeTextos::MAX_IDIOMA],
        ]);

        self::assertSame('La ciudad no puede superar los 100 caracteres.', $mensaje);
    }

    /** Se cuentan caracteres, no bytes: 120 "ñ" son 240 bytes y tienen que entrar. */
    public function testElLargoSeCuentaEnCaracteresNoEnBytes(): void
    {
        self::assertNull(ValidacionDeTextos::primerTextoLargo([['El nombre', str_repeat('ñ', 120), 120]]));
        self::assertNotNull(ValidacionDeTextos::primerTextoLargo([['El nombre', str_repeat('ñ', 121), 120]]));
    }

    public function testElEmailSeValidaEnElServidor(): void
    {
        foreach (['ana@example.com', 'ana.perez+facturas@sub.example.com.ar'] as $valido) {
            self::assertTrue(ValidacionDeTextos::emailEsValido($valido), $valido);
        }
        foreach (['', 'ana', 'ana@', '@example.com', 'ana@@example.com', 'ana perez@example.com', 'ana@example'] as $invalido) {
            self::assertFalse(ValidacionDeTextos::emailEsValido($invalido), "'{$invalido}'");
        }
    }
}
