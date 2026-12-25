<?php

declare(strict_types=1);

namespace Tests\App\Support;

use PHPUnit\Framework\TestCase;

/**
 * Everything a visitor sees about a persona, an event or a record goes through Support/Privacidad
 * (personas(), sucesos(), registros()): that is where a living, private or withdrawn persona is hidden.
 * A query that reads the real tables directly skips all of it, so this lists, file by file, how many
 * times the code names them in a FROM or JOIN, and fails when the count changes. A new query that needs
 * the real table is allowed: say so here, with why it cannot show a hidden persona.
 */
class PrivacidadSinAtajosTest extends TestCase
{
    /** Where the real tables are read, and why that cannot leak (file => [how many, why]). */
    private const PERMITIDAS = [
        'src/Support/Privacidad/Causas.php' => [3, 'builds the hidden/visible conditions everything else uses: it asks whether a persona has a death, and when, or a collection'],
        'src/Support/Privacidad/SinFechas.php' => [3, 'asks whether anything dates a persona, or a descendant of hers: a condition of sqlOculta()'],
        'src/Support/Privacidad/Vistas.php' => [2, 'builds the masked view of personas that everything else reads instead of the real table'],
        'src/Support/Privacidad/VistasDeSucesos.php' => [4, 'builds the masked views of sucesos and registros that everything else reads instead of the real tables'],
        'src/Support/Privacidad/Eventos.php' => [1, 'reads the persona\'s own birth and death, cutting the date to its year when a hidden participant is in it'],
        'src/Repositories/Genealogy/PersonaRepository.php' => [1, 'marcaViva() reads the owner\'s own flag personas.viva of one persona by id (bin/persona.php); it never serves a page'],
        'src/Repositories/Genealogy/Persona/Parentesco.php' => [11, 'walks parent/child ids; every row it returns is joined to personas() (masked) before it is shown'],
        'src/Repositories/Genealogy/Persona/Busquedas.php' => [1, 'buscar() asks sqlVisible() of the real table to pick the rows, which personas() then masks'],
        'src/Repositories/Genealogy/Rectificacion/Cambios.php' => [2, 'the owner\'s tool to correct one field of a persona by id (bin/persona.php rectificar): it reads her real row to change it and to say whether the change hides her, and never serves a page'],
        'src/Repositories/Genealogy/GrupoRepository.php' => [1, 'delGrupo() only picks which ids to look at; every row the queries return is read from personas() (masked), and each keeps asking the masked grupo_id too, which leaves the hidden ones out'],
        'src/Repositories/Genealogy/Coleccion/Miembros.php' => [1, 'cuantasSinArbol() only counts, for the owner\'s account page'],
        'src/Repositories/Genealogy/Coleccion/Composicion.php' => [1, 'agregar() only inserts the ids the owner ticked that exist; it returns how many'],
        'src/Repositories/Genealogy/SitemapRepository.php' => [1, 'asks NOT sqlOculta() of the real table'],
        'src/Repositories/Genealogy/Supresion/AccesoPersona.php' => [5, 'the owner\'s tool to answer one persona by id (bin/persona.php acceso): it needs her real rows, and it never serves a page'],
        'src/Repositories/Genealogy/Supresion/Borrado.php' => [3, 'the owner\'s tool to erase one persona by id (bin/persona.php suprimir): it counts and deletes the real rows, and it never serves a page'],
        'src/Repositories/Genealogy/Supresion/Reaplicacion.php' => [1, 'the owner\'s tool to find the personas a restored backup brought back (bin/persona.php reaplicar): it never serves a page'],
        'src/Repositories/Genealogy/Supresion/Requisitos.php' => [1, 'asks whether the persona exists before the owner\'s tool erases or corrects her or makes her a delivery (bin/persona.php): it only answers yes or no and never serves a page'],
        'src/Repositories/Genealogy/Exclusion/Consultas.php' => [1, 'personaExiste() only decides whether the public exclusion form writes a request: the form answers the same whether she exists or not, so it never reaches a page'],
        'src/Repositories/Genealogy/FusionGrupoRepository.php' => [1, 'the owner\'s grupo merge tool (bin/fusionar.php grupo): it counts personas to say what would move and never serves a page'],
        'src/Repositories/Genealogy/FusionRepository.php' => [1, 'the owner\'s merge tool (bin/fusionar.php): it never serves a page'],
        'src/Repositories/Genealogy/Fusion/Validacion.php' => [1, 'the owner\'s merge tool (bin/fusionar.php): it never serves a page'],
    ];

    /** @return array<string, int> file (relative to url-routing/) => how many FROM/JOIN personas|sucesos|registros it has */
    private static function lecturas(): array
    {
        $raiz = dirname(__DIR__, 3);
        $cuenta = [];
        $archivos = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($raiz, \FilesystemIterator::SKIP_DOTS));
        foreach ($archivos as $archivo) {
            $ruta = substr($archivo->getPathname(), strlen($raiz) + 1);
            if ($archivo->getExtension() !== 'php' || preg_match('#^(vendor|tests|database|docs|resources)/#', $ruta) === 1) {
                continue;
            }
            $n = preg_match_all('/\b(?:FROM|JOIN)\s+(?:personas|sucesos|registros)\b/', (string)file_get_contents($archivo->getPathname()));
            if ($n > 0) {
                $cuenta[$ruta] = $n;
            }
        }
        ksort($cuenta);

        return $cuenta;
    }

    public function testNoQueryReadsTheRealTablesOutsideTheListedPlaces(): void
    {
        $esperado = array_map(static fn(array $p): int => $p[0], self::PERMITIDAS);
        ksort($esperado);

        $this->assertSame(
            $esperado,
            self::lecturas(),
            'A query reads personas, sucesos or registros directly. A visitor must only see them through '
            . 'Privacidad::personas(), sucesos() or registros(); if this one really cannot show a hidden persona, '
            . 'list it in PERMITIDAS with the reason.'
        );
    }

    public function testEveryPlaceExplainsWhyItIsSafe(): void
    {
        foreach (self::PERMITIDAS as $archivo => [, $porQue]) {
            $this->assertNotSame('', trim($porQue), $archivo);
            $this->assertFileExists(dirname(__DIR__, 3) . '/' . $archivo);
        }
    }
}
