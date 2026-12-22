<?php

declare(strict_types=1);

namespace MortalidadHistorica;

require_once __DIR__ . '/Causas.php';
require_once __DIR__ . '/EdadesDeMuerte.php';
require_once __DIR__ . '/Epidemias.php';
require_once __DIR__ . '/Esperanza.php';
require_once __DIR__ . '/Inglaterra.php';
require_once __DIR__ . '/Londres.php';
require_once __DIR__ . '/Perfiles.php';
require_once __DIR__ . '/Tablas.php';

use RuntimeException;

/**
 * Port a PHP de consultas.py: causas de defunción históricas, epidemias, registro civil, esperanza de vida y
 * muertes en Londres, leídas de datos/*.csv. Devuelve las mismas respuestas que Python: lo comprueba
 * pruebas/ejecutar.php con datos/vectores.json, que genera generar_tabla.py con consultas.py.
 *
 * Ninguna función recibe una persona, una ficha ni un origen: trabajan con términos, años y regiones. Las que
 * hablan de causas devuelven correspondencias posibles de un **término** con su confianza, no diagnósticos.
 *
 * Necesita las extensiones mbstring e intl (para plegar mayúsculas y quitar tildes). Una instancia lee cada CSV
 * una vez y lo guarda; como las consultas de Python, lanza InvalidArgumentException ante una entrada no válida
 * (TypeError si el tipo es otro, con strict_types).
 *
 * Es la fachada: cada consulta la hace una clase interna por tema (Causas, Epidemias, Esperanza, EdadesDeMuerte, Londres e
 * Inglaterra, que siguen a los módulos consultas_*.py), y todas comparten la caché de CSV de Tablas.
 */
final class Mortalidad
{
    public const IDIOMAS = Causas::IDIOMAS;

    public const REGIONES = Epidemias::REGIONES;

    public const SEXOS = Esperanza::SEXOS;

    private Causas $causas;

    private Epidemias $epidemias;

    private Esperanza $esperanza;

    private EdadesDeMuerte $edades;

    private Londres $londres;

    private Inglaterra $inglaterra;

    /** @param string|null $carpetaDeDatos Carpeta con los CSV; por omisión, la datos/ del proyecto. */
    public function __construct(?string $carpetaDeDatos = null)
    {
        $tablas = new Tablas($carpetaDeDatos ?? __DIR__ . '/../../datos');
        if (!extension_loaded('intl') || !extension_loaded('mbstring')) {
            throw new RuntimeException('Mortalidad necesita las extensiones intl y mbstring.');
        }
        $this->causas = new Causas($tablas);
        $this->epidemias = new Epidemias($tablas);
        $this->esperanza = new Esperanza($tablas);
        $this->edades = new EdadesDeMuerte(new Perfiles($tablas));
        $this->londres = new Londres($tablas);
        $this->inglaterra = new Inglaterra($tablas);
    }

    /**
     * Forma para comparar términos: sin tildes ni diacríticos, en minúsculas y con espacios simples. Es la
     * misma que `normalizar` de textos.py.
     */
    public static function normalizar(string $texto): string
    {
        return Causas::normalizar($texto);
    }

    /**
     * Causas modernas a las que puede corresponder un término histórico, de más a menos segura. Cada resultado
     * tiene `causa_id`, `nombre`, `cie10` (lista), `confianza` y `nota`. Lista vacía si el término no está.
     *
     * @return list<array{causa_id: string, nombre: string, cie10: list<string>, confianza: string, nota: string}>
     */
    public function causaModerna(string $termino, string $idioma): array
    {
        return $this->causas->causaModerna($termino, $idioma);
    }

    /** Región (África, América, Asia, Europa u Oceanía) de un país por su ISO alfa-2, o null si no está. */
    public function regionDe(string $pais): ?string
    {
        return $this->epidemias->regionDe($pais);
    }

    /**
     * Epidemias que cubren un año, filtradas por región y/o por país. Una epidemia sin `hasta` sigue abierta.
     * Con `$pais`, salen las que lo nombran en `paises` y las que no nombran ningún país pero cubren su región.
     * Cada resultado es la fila del CSV, con `regiones` y `paises` como listas.
     *
     * @return list<array<string, mixed>>
     */
    public function epidemiasEn(int $anio, ?string $region = null, ?string $pais = null): array
    {
        return $this->epidemias->epidemiasEn($anio, $region, $pais);
    }

    /**
     * Hitos de registro (civil o parroquial) de un país (ISO alfa-2), del más antiguo al más reciente.
     *
     * @return list<array<string, string>>
     */
    public function hitosDe(string $codigo): array
    {
        return $this->epidemias->hitosDe($codigo);
    }

    /**
     * Años que le quedaban por vivir, en promedio, a quien tenía esa edad en ese país y ese año. Es una cifra de
     * período (la mortalidad de la década que contiene `$anio`) de toda la población, no de una generación ni de
     * una persona. Null si no hay dato: país sin serie, año fuera de 1800-2009, o una edad que no está (hoy 0, 5,
     * 15, 30, 45 y 60; todas menos la 0 solo para ambos sexos). No interpola entre edades. De los 15 años en adelante
     * la cifra es modelada, no medida.
     */
    public function esperanzaRestante(string $codigo, int $anio, int $edad = 0, string $sexo = 'T'): ?float
    {
        return $this->esperanza->esperanzaRestante($codigo, $anio, $edad, $sexo);
    }

    /**
     * (bajo, alto) de la esperanza restante de esperanzaRestante(), o null si no hay dato o no tiene banda. Desde 1950
     * la banda es la discrepancia entre fuentes (el percentil 80); antes de 1950 es un supuesto del proyecto, no una
     * medición. Mismas reglas y límites que esperanzaRestante().
     *
     * @return array{float, float}|null
     */
    public function bandaEsperanza(string $codigo, int $anio, int $edad = 0, string $sexo = 'T'): ?array
    {
        return $this->esperanza->bandaEsperanza($codigo, $anio, $edad, $sexo);
    }

    /** Probabilidad de llegar con vida a esa edad (de 0 a 1), en la década que contiene `$anio`; se guarda desde la edad 5. */
    public function supervivencia(string $codigo, int $anio, int $edad = 5, string $sexo = 'T'): ?float
    {
        return $this->esperanza->supervivencia($codigo, $anio, $edad, $sexo);
    }

    /**
     * Muertes en Londres ese año (1629-1902), de las Bills of Mortality y los registros que las siguieron:
     * ['totales' => int, 'viruela' => int], o null si el año falta (hay huecos). Es la ciudad, no el país.
     *
     * @return array{totales: int, viruela: int}|null
     */
    public function muertesLondres(int $anio): ?array
    {
        return $this->londres->muertesLondres($anio);
    }

    /**
     * Cuántas veces las muertes totales de ese año superan a las de sus vecinos (mediana de ±`$ventana` años).
     * Null si el año falta o hay menos de 4 vecinos con dato.
     */
    public function excesoDeMuertesLondres(int $anio, int $ventana = 5): ?float
    {
        return $this->londres->excesoDeMuertesLondres($anio, $ventana);
    }

    /**
     * Tasas brutas de natalidad y mortalidad (por mil) de Inglaterra y Gales, de 1541 a 2015 (Wrigley y Schofield, y
     * después el registro civil). Hasta 1861 hay un punto cada cinco años, que resume el quinquenio. Null si ese año
     * no tiene punto.
     *
     * @return array{natalidad: float, mortalidad: float}|null
     */
    public function tasasInglaterra(int $anio): ?array
    {
        return $this->inglaterra->tasasInglaterra($anio);
    }

    /**
     * Cuántas veces la tasa de mortalidad de ese punto supera a la de los `$vecinos` puntos de cada lado (mediana). Los
     * vecinos se cuentan en puntos de la serie, no en años. Null si el año no tiene punto o hay menos de 4 vecinos.
     */
    public function excesoDeMortalidadInglaterra(int $anio, int $vecinos = 2): ?float
    {
        return $this->inglaterra->excesoDeMortalidadInglaterra($anio, $vecinos);
    }

    /**
     * Los puntos de la serie de Inglaterra cuyo exceso de mortalidad llega a `$umbral`, en orden. Hasta 1861 la serie es
     * quinquenal: sirve para ver épocas, no para fechar un brote.
     *
     * @return list<array{anio: int, exceso: float}>
     */
    public function aniosDeMortalidadAnormalInglaterra(float $umbral = 1.15): array
    {
        return $this->inglaterra->aniosDeMortalidadAnormalInglaterra($umbral);
    }

    /**
     * Probabilidad (0 a 1) de que un recién nacido de esa década y ese país llegue con vida a `$edad` (0 a 110). Null si no
     * hay datos (hacen falta la esperanza al nacer y la mortalidad de 0 a 5 años de la década). Estadística de población
     * por país y década, modelada: no dice nada de una persona ni de una familia.
     */
    public function probabilidadDeLlegarA(string $codigo, int $anio, float $edad, string $sexo = 'T'): ?float
    {
        return $this->edades->probabilidadDeLlegarA($codigo, $anio, $edad, $sexo);
    }

    /** Cuántos de `$nacidos` niños llegaban en promedio a `$edad`: un valor esperado de la población, no lo que pasó en una familia. */
    public function supervivientesEsperados(string $codigo, int $anio, int $nacidos, float $edad, string $sexo = 'T'): ?float
    {
        return $this->edades->supervivientesEsperados($codigo, $anio, $nacidos, $edad, $sexo);
    }

    /** De quienes llegaban a `$desdeEdad`, la fracción (0 a 1) que moría antes de cumplir `$edad` en esa década. */
    public function fraccionDeMuertesAntesDe(string $codigo, int $anio, float $edad, float $desdeEdad = 0, string $sexo = 'T'): ?float
    {
        return $this->edades->fraccionDeMuertesAntesDe($codigo, $anio, $edad, $desdeEdad, $sexo);
    }

    /** La edad por debajo de la cual había muerto la fracción `$p` (0 < p < 1) de quienes llegaban a `$desdeEdad`; como mucho 110. */
    public function edadDeMuertePercentil(string $codigo, int $anio, float $p, float $desdeEdad = 0, string $sexo = 'T'): ?float
    {
        return $this->edades->edadDeMuertePercentil($codigo, $anio, $p, $desdeEdad, $sexo);
    }

    /**
     * ['p10', 'p25', 'p50', 'p75', 'p90']: las edades por debajo de las cuales moría el 10, 25, 50, 75 y 90 % de quienes
     * llegaban a `$desdeEdad`. De p10 a p90 está el 80 % central de las muertes. Null si no hay datos.
     *
     * @return array<string, float>|null
     */
    public function edadesDeMuerteComunes(string $codigo, int $anio, float $desdeEdad = 0, string $sexo = 'T'): ?array
    {
        return $this->edades->edadesDeMuerteComunes($codigo, $anio, $desdeEdad, $sexo);
    }
}
