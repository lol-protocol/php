<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Dominio\MayoriaDeEdad;
use App\Dominio\ReglasDeCliente;
use App\Repositories\Clientes\ClienteRepository;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ReglasDeClienteTest extends TestCase
{
    public function testLosGenerosQueOfreceElFormularioSonValidos(): void
    {
        foreach (ClienteRepository::GENEROS as $genero) {
            self::assertTrue(ReglasDeCliente::generoEsValido($genero), $genero);
        }
    }

    /** Antes solo lo impedia el <select> del navegador: un POST a mano guardaba cualquier texto. */
    public function testUnGeneroFueraDeLaListaNoEsValido(): void
    {
        foreach (['Alienigena', '', 'masculino', 'Masculino '] as $genero) {
            self::assertFalse(ReglasDeCliente::generoEsValido($genero), "'{$genero}'");
        }
    }

    public function testLosSegmentosQueOfreceElFormularioSonValidos(): void
    {
        foreach (ClienteRepository::SEGMENTOS as $segmento) {
            self::assertTrue(ReglasDeCliente::segmentoEsValido($segmento), $segmento);
        }
    }

    public function testUnSegmentoFueraDeLaListaNoEsValido(): void
    {
        foreach (['vip', '', 'Pro', 'pro '] as $segmento) {
            self::assertFalse(ReglasDeCliente::segmentoEsValido($segmento), "'{$segmento}'");
        }
    }

    /** Antes el alta aceptaba cualquier fecha real, futura incluida, y los reportes la contaban como "18-24". */
    public function testElNacimientoNoPuedeSerPosteriorAHoy(): void
    {
        self::assertTrue(ReglasDeCliente::nacimientoNoEsFuturo('1990-05-05', '2026-10-05'));
        self::assertTrue(ReglasDeCliente::nacimientoNoEsFuturo('2026-10-05', '2026-10-05'), 'nacer hoy es posible');
        self::assertFalse(ReglasDeCliente::nacimientoNoEsFuturo('2026-10-06', '2026-10-05'), 'mañana');
        self::assertFalse(ReglasDeCliente::nacimientoNoEsFuturo('2030-01-01', '2026-10-05'));
    }

    /** No hay piso de edad: un menor es un cliente posible y los reportes lo muestran en su propio tramo. */
    public function testUnMenorDeEdadSiPuedeSerCliente(): void
    {
        self::assertTrue(ReglasDeCliente::nacimientoNoEsFuturo('2015-03-01', '2026-10-05'));
    }

    /** El valor por defecto de la base ('general') y el que usa el alta sin elegir tienen que estar en la lista. */
    public function testLosValoresPorDefectoEstanEnLasListas(): void
    {
        self::assertContains('general', ClienteRepository::SEGMENTOS);
        self::assertContains('No especifica', ClienteRepository::GENEROS);
    }

    /** "ingles", "INGLES" y " Ingles " eran tres filas distintas en el dashboard. */
    public function testElIdiomaSeNormalizaAMayusculaInicialSinEspaciosSobrantes(): void
    {
        self::assertSame('Ingles', ReglasDeCliente::normalizarIdioma('ingles'));
        self::assertSame('Ingles', ReglasDeCliente::normalizarIdioma('INGLES'));
        self::assertSame('Ingles', ReglasDeCliente::normalizarIdioma("   Ingles \t"));
        self::assertSame('Portugues De Brasil', ReglasDeCliente::normalizarIdioma("portugues   de\n brasil"));
        self::assertSame('Inglés', ReglasDeCliente::normalizarIdioma('inglés'), 'las tildes se respetan');
        self::assertSame('', ReglasDeCliente::normalizarIdioma("  \t "), 'vacio sigue vacio (el alta usa el valor por defecto)');
    }

    /** @return array{nombre: string, email: string, paisCodigo: string, ciudad: string, idioma: string, genero: string, fechaNacimiento: string, segmento: string, sinRestricciones: bool} */
    private static function altaValida(): array
    {
        return [
            'nombre' => 'Ana Paz', 'email' => 'ana@example.com', 'paisCodigo' => 'AR', 'ciudad' => 'Rosario', 'idioma' => 'Espanol',
            'genero' => 'No especifica', 'fechaNacimiento' => '1990-05-05', 'segmento' => 'general', 'sinRestricciones' => true,
        ];
    }

    public function testUnAltaCompletaNoTieneError(): void
    {
        self::assertNull(ReglasDeCliente::errorDelAlta(self::altaValida(), ['mayoria_de_edad' => 18, 'nombre' => 'Argentina'], new DateTimeImmutable('2026-10-05')));
    }

    /** @return iterable<string, array{array<string, mixed>, string}> */
    public static function altasConError(): iterable
    {
        yield 'campo vacio' => [['ciudad' => ' '], 'Completá todos los campos obligatorios.'];
        yield 'email' => [['email' => 'no-es-un-email'], 'El email no es válido.'];
        yield 'fecha que no existe' => [['fechaNacimiento' => '1990-02-31'], 'La fecha de nacimiento no es válida.'];
        yield 'nacio mañana' => [['fechaNacimiento' => '2026-10-06'], 'La fecha de nacimiento no puede ser posterior a hoy.'];
        yield 'sin la casilla' => [['sinRestricciones' => false], ReglasDeCliente::MENSAJE_SIN_RESTRICCIONES];
        yield 'genero' => [['genero' => 'otro'], 'Elegí un género válido.'];
        yield 'segmento' => [['segmento' => 'vip'], 'Elegí un segmento válido.'];
    }

    /**
     * @param array<string, mixed> $cambio
     */
    #[DataProvider('altasConError')]
    public function testElAltaDiceElPrimerError(array $cambio, string $mensaje): void
    {
        $alta = $cambio + self::altaValida();

        self::assertSame($mensaje, ReglasDeCliente::errorDelAlta($alta, ['mayoria_de_edad' => 18, 'nombre' => 'Argentina'], new DateTimeImmutable('2026-10-05')));
    }

    public function testUnPaisQueNoExisteSeDiceAntesQueLaEdad(): void
    {
        $alta = ['fechaNacimiento' => '2026-10-05'] + self::altaValida();

        self::assertSame('Elegí un país válido.', ReglasDeCliente::errorDelAlta($alta, null, new DateTimeImmutable('2026-10-05')));
    }

    public function testUnMenorDeLaMayoriaDelPaisSeRechaza(): void
    {
        $alta = ['fechaNacimiento' => '2015-03-01'] + self::altaValida();

        self::assertSame(
            MayoriaDeEdad::mensaje(18, 'Argentina'),
            ReglasDeCliente::errorDelAlta($alta, ['mayoria_de_edad' => 18, 'nombre' => 'Argentina'], new DateTimeImmutable('2026-10-05'))
        );
    }
}
