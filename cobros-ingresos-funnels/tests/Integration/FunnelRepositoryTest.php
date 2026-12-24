<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use App\Nucleo\Database;
use App\Repositories\Funnel\ConversionPorDimension;
use App\Repositories\Funnel\FunnelRepository;

/**
 * Corre contra la base configurada por las env vars DB_*. Requiere haber
 * corrido antes `php bin/recrear_con_datos_de_ejemplo.php` (mismas variables) para tener datos.
 */
final class FunnelRepositoryTest extends IntegracionTestCase
{
    public function testResumenEtapasNuncaSuperaElTotalDeVisitantes(): void
    {
        $r = (new FunnelRepository())->resumenEtapas('2000-01-01', '2100-01-01');

        self::assertLessThanOrEqual($r['visitantes'], $r['registrados']);
        self::assertLessThanOrEqual($r['visitantes'], $r['leads']);
        self::assertLessThanOrEqual($r['visitantes'], $r['clientes']);
        foreach ($r as $valor) {
            self::assertGreaterThanOrEqual(0, $valor);
        }
    }

    public function testCohortesSonAcumulativasYMonotonasCrecientes(): void
    {
        $filas = (new FunnelRepository())->cohortes('2000-01-01', '2100-01-01');

        if ($filas === []) {
            self::markTestSkipped('No hay usuarios de funnel seedeados.');
        }

        foreach ($filas as $fila) {
            self::assertLessThanOrEqual($fila['m1'], $fila['m0'], "cohorte {$fila['cohorte']}: m0 no puede superar a m1");
            self::assertLessThanOrEqual($fila['m2'], $fila['m1'], "cohorte {$fila['cohorte']}: m1 no puede superar a m2");
            self::assertLessThanOrEqual($fila['m3'], $fila['m2'], "cohorte {$fila['cohorte']}: m2 no puede superar a m3");
            self::assertLessThanOrEqual($fila['total'], $fila['m3'], "cohorte {$fila['cohorte']}: ninguna columna puede superar el total");
        }
    }

    /**
     * Las columnas de una cohorte con numeros exactos, en un mes que el seed no usa (1950-03): cada visitante convierte
     * a cliente en un mes distinto (mismo mes, +1, +2, +3, +5) o nunca. mN cuenta los que convirtieron dentro de N meses.
     */
    public function testCohortesContaLosConvertidosDentroDeCadaVentana(): void
    {
        $insertar = Database::connection()->prepare(
            "INSERT INTO usuarios_funnel (nombre, email, canal, pais_codigo, ciudad, idioma, genero, rango_de_edad,
                                          fecha_visita, fecha_registro, fecha_lead, fecha_conversion)
             VALUES ('Cohorte de prueba', :email, 'organico', 'US', 'Miami', 'Ingles', 'No especifica', '35-44',
                     '1950-03-01', :etapa, :etapa, :conversion)"
        );
        foreach ([null, '1950-03-20', '1950-04-05', '1950-05-05', '1950-06-05', '1950-08-05'] as $conversion) {
            $insertar->execute([':email' => 'cohorte-' . uniqid('', true) . '@example.com', ':etapa' => $conversion, ':conversion' => $conversion]);
        }

        $filas = array_column((new FunnelRepository())->cohortes('1950-01-01', '1950-12-31'), null, 'cohorte');

        self::assertSame(['total' => 6, 'm0' => 1, 'm1' => 2, 'm2' => 3, 'm3' => 4], array_map('intval', array_intersect_key($filas['1950-03'], array_flip(['total', 'm0', 'm1', 'm2', 'm3']))));
    }

    public function testCohortesDicenCuantosMesesLlevanCerrados(): void
    {
        $filas = (new FunnelRepository())->cohortes('2000-01-01', '2100-01-01');
        if ($filas === []) {
            self::markTestSkipped('No hay usuarios de funnel seedeados.');
        }

        $esteMes = (int) date('Y') * 12 + (int) date('n');
        foreach ($filas as $fila) {
            [$anio, $mes] = array_map('intval', explode('-', $fila['cohorte']));
            self::assertSame($esteMes - ($anio * 12 + $mes), (int) $fila['meses_cerrados'], "cohorte {$fila['cohorte']}");
        }
    }

    public function testTiempoPromedioDeConversionObedeceAlPeriodo(): void
    {
        $repo = new FunnelRepository();
        self::assertGreaterThan(0.0, $repo->tiempoPromedioConversionDias('2000-01-01', '2100-01-01'));
        self::assertSame(0.0, $repo->tiempoPromedioConversionDias('2000-01-01', '2000-01-31'), 'sin visitas en el periodo no hay promedio');
    }

    /**
     * Un periodo que el seed no usa (1950), para contar exacto sin sumarle los datos de ejemplo.
     * Los primeros $cuantos nombres del catalogo de paises, en orden alfabetico.
     *
     * @return array<int, array{codigo: string, nombre: string}>
     */
    private function paisesDelCatalogo(int $cuantos): array
    {
        $paises = Database::connection()->query("SELECT codigo, nombre FROM paises ORDER BY nombre LIMIT {$cuantos}")->fetchAll();
        self::assertCount($cuantos, $paises, 'el catalogo trae paises de sobra');

        return $paises;
    }

    /** $cuantos visitantes de $pais en el periodo de prueba; los $convertidos llegan hasta cliente. */
    private function visitantes(string $pais, int $cuantos, int $convertidos = 0, string $rango = '35-44'): void
    {
        $stmt = Database::connection()->prepare(
            "INSERT INTO usuarios_funnel (nombre, email, canal, pais_codigo, ciudad, idioma, genero, rango_de_edad,
                                          fecha_visita, fecha_registro, fecha_lead, fecha_conversion)
             VALUES ('Visitante de prueba', :email, 'organico', :pais, 'X', 'Espanol', 'No especifica', :rango,
                     '1950-03-01', '1950-03-02', :lead, :conversion)"
        );
        for ($i = 0; $i < $cuantos; $i++) {
            $llega = $i < $convertidos;
            $stmt->execute([
                ':email' => 'funnel-' . uniqid('', true) . '@example.com',
                ':pais' => $pais,
                ':rango' => $rango,
                ':lead' => $llega ? '1950-03-03' : null,
                ':conversion' => $llega ? '1950-03-04' : null,
            ]);
        }
    }

    /** La conversion por rango de edad agrupa por usuarios_funnel.rango_de_edad (migracion 021), con las etapas de cada tramo. */
    public function testPorRangoEdadAgrupaPorElTramoGuardado(): void
    {
        $pais = $this->paisesDelCatalogo(1)[0]['codigo'];
        $this->visitantes($pais, 3);                       // '35-44'
        $this->visitantes($pais, 2, 1, '65+');             // uno llega a cliente
        $this->visitantes($pais, 1, 0, 'Menor de 18');

        $filas = (new ConversionPorDimension())->porRangoEdad('1950-01-01', '1950-12-31');
        $porTramo = array_column($filas, null, 'etiqueta');

        self::assertSame(['35-44', '65+', 'Menor de 18'], array_keys($porTramo), 'de mas a menos visitantes');
        self::assertSame([3, 0], [(int) $porTramo['35-44']['visitantes'], (int) $porTramo['35-44']['clientes']]);
        self::assertSame([2, 1], [(int) $porTramo['65+']['visitantes'], (int) $porTramo['65+']['clientes']]);
        self::assertSame([1, 0], [(int) $porTramo['Menor de 18']['visitantes'], (int) $porTramo['Menor de 18']['clientes']]);
    }

    public function testPorPaisJuntaLosPaisesDeSobraEnUnaFilaOtrosQueCuadraConElResumen(): void
    {
        $paises = $this->paisesDelCatalogo(13);
        foreach ($paises as $i => $pais) {
            // 13, 12, 11 ... 1 visitantes: el orden por cantidad queda fijo; el ultimo pais convierte a su unico visitante.
            $this->visitantes($pais['codigo'], 13 - $i, $i === 12 ? 1 : 0);
        }

        $repo = new FunnelRepository();
        $conversion = new ConversionPorDimension();
        $filas = $conversion->porPais('1950-01-01', '1950-12-31');

        self::assertCount(ConversionPorDimension::PAISES_EN_LA_TABLA + 1, $filas);
        self::assertSame(array_column(array_slice($paises, 0, 10), 'nombre'), array_column(array_slice($filas, 0, 10), 'etiqueta'));
        $otros = $filas[10];
        self::assertSame('Otros (3 países)', $otros['etiqueta']);
        self::assertSame(3 + 2 + 1, $otros['visitantes']);
        self::assertSame(3 + 2 + 1, $otros['registrados']);
        self::assertSame(1, $otros['leads']);
        self::assertSame(1, $otros['clientes']);

        $resumen = $repo->resumenEtapas('1950-01-01', '1950-12-31');
        foreach (['visitantes', 'registrados', 'leads', 'clientes'] as $etapa) {
            self::assertSame($resumen[$etapa], array_sum(array_column($filas, $etapa)), "{$etapa}: la tabla tiene que sumar lo mismo que el resumen");
        }
    }

    public function testPorPaisNombraUnicoPaisSobranteEnVezDeEsconderloEnOtros(): void
    {
        $paises = $this->paisesDelCatalogo(11);
        foreach ($paises as $i => $pais) {
            $this->visitantes($pais['codigo'], 11 - $i);
        }

        $filas = (new ConversionPorDimension())->porPais('1950-01-01', '1950-12-31');

        self::assertSame(array_column($paises, 'nombre'), array_column($filas, 'etiqueta'), 'los once con su nombre, sin fila «Otros»');
    }

    public function testPorPaisDesempataPorNombreParaQueElCorteSeaEstable(): void
    {
        $paises = $this->paisesDelCatalogo(12);
        // Los nueve primeros con mas visitantes, y cuantos mas, mas atras en el alfabeto: asi la
        // base tiene que reordenar de verdad por cantidad. Los tres ultimos, empatados.
        foreach (array_slice($paises, 0, 9) as $i => $pais) {
            $this->visitantes($pais['codigo'], 12 + $i);
        }
        foreach (array_reverse(array_slice($paises, 9)) as $pais) {
            $this->visitantes($pais['codigo'], 1);
        }

        // Con el plan por defecto la base agrupa ordenando por nombre y los empates salen alfabeticos
        // aunque la consulta no los desempate. Sin ordenar, agrupa con hash y los empates salen como caigan.
        Database::connection()->exec('SET LOCAL enable_sort = off');
        $filas = (new ConversionPorDimension())->porPais('1950-01-01', '1950-12-31');

        self::assertSame($paises[9]['nombre'], $filas[9]['etiqueta'], 'entre los empatados se nombra el de nombre menor');
        self::assertSame('Otros (2 países)', $filas[10]['etiqueta']);
    }

    /**
     * Las tablas «por canal / pais / genero / rango de edad» y el resumen comparten las columnas de
     * etapa (ConversionPorDimension::ETAPAS_SQL): cada tabla tiene que repartir exactamente lo mismo que
     * el resumen, etapa por etapa. «Otros» de la de paises cuenta como una fila mas.
     */
    public function testTodasLasTablasPorDimensionSumanLoMismoQueElResumen(): void
    {
        $repo = new FunnelRepository();
        $conversion = new ConversionPorDimension();
        $resumen = $repo->resumenEtapas('2000-01-01', '2100-01-01');
        $tablas = [
            'canal' => $conversion->porCanal('2000-01-01', '2100-01-01'),
            'pais' => $conversion->porPais('2000-01-01', '2100-01-01'),
            'genero' => $conversion->porGenero('2000-01-01', '2100-01-01'),
            'rango de edad' => $conversion->porRangoEdad('2000-01-01', '2100-01-01'),
        ];

        foreach ($tablas as $nombre => $filas) {
            self::assertNotEmpty($filas, "por {$nombre} tiene que traer filas");
            foreach (['visitantes', 'registrados', 'leads', 'clientes'] as $etapa) {
                self::assertSame($resumen[$etapa], array_sum(array_map('intval', array_column($filas, $etapa))), "por {$nombre}: {$etapa}");
            }

            // «Otros» suma lo que quedo fuera y puede pesar mas que la ultima nombrada: no entra en el orden.
            $nombradas = array_filter($filas, static fn (array $fila): bool => !str_starts_with((string) $fila['etiqueta'], 'Otros ('));
            $visitantes = array_map('intval', array_column($nombradas, 'visitantes'));
            $ordenados = $visitantes;
            rsort($ordenados);
            self::assertSame($ordenados, $visitantes, "por {$nombre}: de mas a menos visitantes");
        }
    }

    public function testPorCanalSumaLoMismoQueElResumenGeneral(): void
    {
        $funnelRepo = new FunnelRepository();
        $resumen = $funnelRepo->resumenEtapas('2000-01-01', '2100-01-01');
        $porCanal = (new ConversionPorDimension())->porCanal('2000-01-01', '2100-01-01');

        self::assertSame($resumen['visitantes'], array_sum(array_column($porCanal, 'visitantes')));
        self::assertSame($resumen['clientes'], array_sum(array_column($porCanal, 'clientes')));
    }
}
