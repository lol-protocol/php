<?php

declare(strict_types=1);

namespace App\Dominio;

use App\Repositories\Clientes\ClienteRepository;
use DateTimeImmutable;

/** Las reglas del alta de un cliente: funciones puras, se prueban sin HTTP ni base. Ver docs/REGLAS-DE-CLIENTE.md. */
final class ReglasDeCliente
{
    /** El campo de la casilla del formulario de alta. */
    public const CAMPO_SIN_RESTRICCIONES = 'sin_restricciones';

    /** Se exige confirmar que la persona no esta privada de libertad ni interdicta (la app no puede verificarlo): docs/REGLAS-DE-CLIENTE.md. */
    public const MENSAJE_SIN_RESTRICCIONES = 'Confirmá que la persona no está privada de libertad ni interdicta.';

    /** Lo que queda escrito en la auditoria del alta. */
    public const DECLARACION_AUDITADA = 'Se confirmó que la persona no está privada de libertad ni interdicta.';

    /** Lo que dice el alta de una boleta o un pago para un cliente anonimizado (la base lo rechaza igual, migracion 022). */
    public const MENSAJE_ANONIMIZADO = 'Ese cliente está anonimizado: no se le pueden cargar boletas ni pagos nuevos.';

    /** Nadie nacio despues de hoy; las dos fechas son Y-m-d ya validadas. La mayoria de edad se revisa aparte. */
    public static function nacimientoNoEsFuturo(string $fechaNacimiento, string $hoy): bool
    {
        return ValidacionDeFechas::fechaNoEsFutura($fechaNacimiento, $hoy);
    }

    /** Idioma sin espacios sobrantes y con cada palabra en mayuscula inicial, para que el dashboard no lo parta en filas. */
    public static function normalizarIdioma(string $idioma): string
    {
        $limpio = trim((string) preg_replace('/\s+/u', ' ', $idioma));

        return mb_convert_case($limpio, MB_CASE_TITLE, 'UTF-8');
    }

    /** Uno de los generos del formulario (lo restringe tambien la base, migracion 004). */
    public static function generoEsValido(string $genero): bool
    {
        return in_array($genero, ClienteRepository::GENEROS, true);
    }

    /** Uno de los segmentos del formulario (lo restringe tambien la base, migracion 004). */
    public static function segmentoEsValido(string $segmento): bool
    {
        return in_array($segmento, ClienteRepository::SEGMENTOS, true);
    }

    /**
     * El primer error del alta, o null si todo esta bien. $pais es la mayoria de edad del pais elegido, o null si no existe. docs/REGLAS-DE-CLIENTE.md.
     *
     * @param array{nombre: string, email: string, paisCodigo: string, ciudad: string, idioma: string, genero: string, fechaNacimiento: string, segmento: string, sinRestricciones: bool} $c
     * @param array{mayoria_de_edad: int, nombre: string}|null $pais
     */
    public static function errorDelAlta(array $c, ?array $pais, DateTimeImmutable $hoy): ?string
    {
        if (Validacion::faltanCampos([$c['nombre'], $c['email'], $c['paisCodigo'], $c['ciudad'], $c['fechaNacimiento']])) {
            return 'Completá todos los campos obligatorios.';
        }
        if (!ValidacionDeTextos::emailEsValido($c['email'])) {
            return 'El email no es válido.';
        }
        $largo = ValidacionDeTextos::primerTextoLargo([
            ['El nombre', $c['nombre'], ValidacionDeTextos::MAX_NOMBRE],
            ['El email', $c['email'], ValidacionDeTextos::MAX_EMAIL],
            ['La ciudad', $c['ciudad'], ValidacionDeTextos::MAX_CIUDAD],
            ['El idioma', $c['idioma'], ValidacionDeTextos::MAX_IDIOMA],
        ]);
        if ($largo !== null) {
            return $largo;
        }
        if ($pais === null) {
            return 'Elegí un país válido.';
        }
        if (!ValidacionDeFechas::fechaEsValida($c['fechaNacimiento'])) {
            return 'La fecha de nacimiento no es válida.';
        }
        if (!self::nacimientoNoEsFuturo($c['fechaNacimiento'], $hoy->format('Y-m-d'))) {
            return 'La fecha de nacimiento no puede ser posterior a hoy.';
        }
        if (!MayoriaDeEdad::cumplida($c['fechaNacimiento'], $hoy, $pais['mayoria_de_edad'])) {
            return MayoriaDeEdad::mensaje($pais['mayoria_de_edad'], $pais['nombre']);
        }
        if (!$c['sinRestricciones']) {
            return self::MENSAJE_SIN_RESTRICCIONES;
        }
        if (!self::generoEsValido($c['genero'])) {
            return 'Elegí un género válido.';
        }
        if (!self::segmentoEsValido($c['segmento'])) {
            return 'Elegí un segmento válido.';
        }

        return null;
    }
}
