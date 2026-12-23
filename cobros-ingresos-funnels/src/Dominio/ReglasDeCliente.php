<?php

declare(strict_types=1);

namespace App\Dominio;

use App\Repositories\Clientes\ClienteRepository;
use DateTimeImmutable;

/**
 * Las reglas del alta de un cliente, separadas de ClientesController: funciones puras (reciben el pais ya leido y
 * devuelven el mensaje del primer error), asi que se prueban sin HTTP ni base, como ReglasDePago y ReglasDeBoleta.
 */
final class ReglasDeCliente
{
    /** El campo de la casilla del formulario de alta (ver MENSAJE_SIN_RESTRICCIONES). */
    public const CAMPO_SIN_RESTRICCIONES = 'sin_restricciones';

    /**
     * La empresa no atiende a personas privadas de libertad ni interdictas, pero la app no
     * tiene ese dato y no puede verificarlo. Lo que si puede es exigir que quien carga al
     * cliente lo confirme, y dejarlo asentado: sin la casilla marcada no se da el alta, y la
     * entrada de auditoria del cliente dice que se confirmo.
     */
    public const MENSAJE_SIN_RESTRICCIONES = 'Confirmá que la persona no está privada de libertad ni interdicta.';

    /** Lo que queda escrito en la auditoria del alta. */
    public const DECLARACION_AUDITADA = 'Se confirmó que la persona no está privada de libertad ni interdicta.';

    /** Lo que dice el alta de una boleta o de un pago para un cliente anonimizado (la base lo rechaza igual, migracion 022). */
    public const MENSAJE_ANONIMIZADO = 'Ese cliente está anonimizado: no se le pueden cargar boletas ni pagos nuevos.';

    /**
     * Nadie nacio despues de hoy. Las dos fechas son Y-m-d y ya validadas, asi
     * que alcanza con compararlas como texto. Que ademas sea mayor de edad, segun
     * el pais, se revisa aparte (MayoriaDeEdad::cumplida()). La fecha solo sirve para eso: no se guarda, queda el rango de edad.
     */
    public static function nacimientoNoEsFuturo(string $fechaNacimiento, string $hoy): bool
    {
        return Validacion::fechaNoEsFutura($fechaNacimiento, $hoy);
    }

    /**
     * El idioma es un conjunto abierto (cualquier texto vale), pero el dashboard
     * agrupa por el texto exacto: "ingles", "INGLES" y " Ingles " eran tres
     * filas distintas. Se guarda sin espacios sobrantes y con cada palabra en
     * mayuscula inicial ("Ingles"), como lo carga el seed. Vacio sigue vacio.
     */
    public static function normalizarIdioma(string $idioma): string
    {
        $limpio = trim((string) preg_replace('/\s+/u', ' ', $idioma));

        return mb_convert_case($limpio, MB_CASE_TITLE, 'UTF-8');
    }

    /** El genero tiene que ser uno de los que ofrece el formulario: lo valida la app y lo restringe la base (migracion 004). */
    public static function generoEsValido(string $genero): bool
    {
        return in_array($genero, ClienteRepository::GENEROS, true);
    }

    /** El segmento tiene que ser uno de los que ofrece el formulario: lo valida la app y lo restringe la base (migracion 004). */
    public static function segmentoEsValido(string $segmento): bool
    {
        return in_array($segmento, ClienteRepository::SEGMENTOS, true);
    }

    /**
     * El primer error del alta, o null si todo esta bien. $pais es la mayoria de edad del pais elegido
     * (PaisRepository::mayoriaDeEdad()), o null si no existe: cuantos anios se piden depende de el, asi que ese chequeo
     * va antes que el de la edad. Los mensajes salen tal cual en el formulario.
     *
     * @param array{nombre: string, email: string, paisCodigo: string, ciudad: string, idioma: string, genero: string, fechaNacimiento: string, segmento: string, sinRestricciones: bool} $c
     * @param array{mayoria_de_edad: int, nombre: string}|null $pais
     */
    public static function errorDelAlta(array $c, ?array $pais, DateTimeImmutable $hoy): ?string
    {
        if (Validacion::faltanCampos([$c['nombre'], $c['email'], $c['paisCodigo'], $c['ciudad'], $c['fechaNacimiento']])) {
            return 'Completá todos los campos obligatorios.';
        }
        if (!Validacion::emailEsValido($c['email'])) {
            return 'El email no es válido.';
        }
        $largo = Validacion::primerTextoLargo([
            ['El nombre', $c['nombre'], Validacion::MAX_NOMBRE],
            ['El email', $c['email'], Validacion::MAX_EMAIL],
            ['La ciudad', $c['ciudad'], Validacion::MAX_CIUDAD],
            ['El idioma', $c['idioma'], Validacion::MAX_IDIOMA],
        ]);
        if ($largo !== null) {
            return $largo;
        }
        // Antes un pais que no existe llegaba hasta la base y volvia como "No se pudo crear el cliente."
        if ($pais === null) {
            return 'Elegí un país válido.';
        }
        if (!Validacion::fechaEsValida($c['fechaNacimiento'])) {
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
