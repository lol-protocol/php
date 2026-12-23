<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use App\Nucleo\Database;
use App\Dominio\RangoEdad;
use App\Repositories\Clientes\AnonimizacionRepository;
use App\Repositories\Clientes\ClienteRepository;
use App\Repositories\Clientes\RangoDeEdadDeCliente;

/** Corregir a mano el rango de edad de un cliente: solo tramos de adulto, anota que es de hoy, devuelve el de antes. */
final class CorregirRangoDeEdadTest extends IntegracionTestCase
{
    private ClienteRepository $repo;
    private RangoDeEdadDeCliente $rangos;
    private int $id;

    protected function setUp(): void
    {
        parent::setUp();
        $this->repo = new ClienteRepository();
        $this->rangos = new RangoDeEdadDeCliente();
        $this->id = $this->repo->crear([
            'nombre' => 'Rango a mano', 'email' => 'rango-mano-' . uniqid() . '@example.com', 'segmento' => 'general',
            'fecha_alta' => date('Y-m-d'), 'pais_codigo' => 'AR', 'ciudad' => 'Rosario', 'idioma' => 'Espanol',
            'genero' => 'No especifica', 'fecha_nacimiento' => date('Y-m-d', strtotime('-30 years')),
        ]);
        Database::connection()->exec("UPDATE clientes SET rango_de_edad_al = CURRENT_DATE - interval '2 years' WHERE id = {$this->id}");
    }

    /** @return array<string, mixed> */
    private function cliente(): array
    {
        $c = $this->repo->porId($this->id);
        self::assertNotNull($c);

        return $c;
    }

    public function testCambiaElTramoDevuelveElDeAntesYLoMarcaDeHoy(): void
    {
        self::assertSame('25-34', $this->rangos->corregir($this->id, '35-44'));

        $c = $this->cliente();
        self::assertSame('35-44', $c['rango_de_edad']);
        self::assertSame(date('Y-m-d'), $c['rango_de_edad_al'], 'de hace 2 anios pasa a ser de hoy');
    }

    public function testAceptaCadaTramoDeAdulto(): void
    {
        foreach (RangoEdad::ADULTOS as $rango) {
            $this->rangos->corregir($this->id, $rango);
            self::assertSame($rango, $this->cliente()['rango_de_edad']);
        }
    }

    public function testNoAceptaMenorNiFechaInvalidaNiUnTramoInventado(): void
    {
        foreach (['Menor de 18', 'Fecha inválida', '30-40', '', "25-34'; --"] as $malo) {
            self::assertNull($this->rangos->corregir($this->id, $malo), $malo);
        }

        self::assertSame('25-34', $this->cliente()['rango_de_edad'], 'nada cambio');
    }

    public function testUnClienteQueNoExisteDaNull(): void
    {
        self::assertNull($this->rangos->corregir(2147483000, '25-34'));
    }

    public function testUnClienteAnonimizadoNoSeEdita(): void
    {
        (new AnonimizacionRepository())->anonimizar($this->id);

        self::assertNull($this->rangos->corregir($this->id, '55-64'));
        self::assertSame('25-34', $this->cliente()['rango_de_edad']);
    }

    public function testNoToucaALosDemasClientes(): void
    {
        $otro = Database::connection()->query("SELECT id, rango_de_edad FROM clientes WHERE id <> {$this->id} ORDER BY id LIMIT 1")->fetch();
        self::assertNotFalse($otro);

        $this->rangos->corregir($this->id, '65+');

        $despues = $this->repo->porId((int) $otro['id']);
        self::assertNotNull($despues);
        self::assertSame($otro['rango_de_edad'], $despues['rango_de_edad']);
    }
}
