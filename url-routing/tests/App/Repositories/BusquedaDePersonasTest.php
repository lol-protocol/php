<?php

declare(strict_types=1);

namespace Tests\App\Repositories;

use App\Repositories\Genealogy\PersonaRepository;
use App\Support\Privacidad;
use PHPUnit\Framework\Attributes\DataProvider;

/** La búsqueda de personas: el visitante ve exactamente las visibles y en su orden, nunca el nombre enmascarado de una oculta; el propietario ve todas. */
final class BusquedaDePersonasTest extends PruebaDeBusquedaDePersonas
{

    #[DataProvider('drivers')]
    public function testElVisitanteVeExactamenteLasPersonasVisiblesYEnSuOrden(string $driver): void
    {
        $db = $this->catalogo($driver);
        $repo = new PersonaRepository($db, Privacidad::publica(self::hoy()));

        foreach (self::paginas() as $nombre => [$texto, $limite, $desplazamiento]) {
            $this->assertSame(
                array_slice(self::esperados($texto), $desplazamiento, $limite),
                self::ids($repo->buscar($texto, $limite, $desplazamiento)),
                "{$driver}: {$nombre}"
            );
        }
    }

    #[DataProvider('drivers')]
    public function testElVisitanteNuncaVeNiElNombreEnmascaradoDeUnaPersonaOculta(string $driver): void
    {
        $repo = new PersonaRepository($this->catalogo($driver), Privacidad::publica(self::hoy()));

        $filas = $repo->buscar('', 100);

        $this->assertNotSame([], $filas);
        foreach ($filas as $fila) {
            $this->assertFalse($fila['oculta']);
            $this->assertNotSame(Privacidad::NOMBRE_OCULTO, $fila['nombres']);
            $this->assertNotSame(Privacidad::NOMBRE_PRIVADO, $fila['nombres']);
            $esperada = self::persona((int)$fila['id'] - 1_000_000_000);
            $this->assertSame($esperada['nombres'], $fila['nombres'], 'the real name, not a masked one');
            $this->assertSame($esperada['apellidos'], $fila['apellidos']);
        }
    }

    #[DataProvider('drivers')]
    public function testElPropietarioVeATodosEnElMismoOrden(string $driver): void
    {
        $repo = new PersonaRepository($this->catalogo($driver), Privacidad::propietario());

        $ids = self::ids($repo->buscar('', 1000));

        $this->assertCount(self::PERSONAS, $ids);
        $this->assertSame(array_slice($ids, 7, 10), self::ids($repo->buscar('', 10, 7)));
    }
}
