<?php
declare(strict_types=1);

/*
 * Parte de pruebas/ejecutar.php: las comillas con que el alemán y el francés cierran una oración, lo que un turno anterior no
 * debe cambiar (el estilo, las palabras permitidas), la respuesta cuando falla la IA, y los argumentos y pedidos ya revisados.
 */

use ChatLibros\Busqueda\AjustesDeBusqueda;
use ChatLibros\Chat\Conversador;
use ChatLibros\Chat\Dialogo;
use ChatLibros\Consola\ArgumentosDeChat;
use ChatLibros\Estilo\Modernizador;
use ChatLibros\Ia\Generador;
use ChatLibros\Ia\GeneradorError;
use ChatLibros\Libros\Libro;
use ChatLibros\Libros\Ventanas;
use ChatLibros\Rutas;
use ChatLibros\Texto\Intenciones;
use ChatLibros\Texto\Lineas;
use ChatLibros\Web\PedidoDePregunta;
use ChatLibros\Web\PedidoRechazado;

echo "Comillas de cierre, turnos anteriores y pedidos\n";
$raizDelProyecto = Rutas::raiz();

comprobar('una oración que cierra con comillas alemanas se separa de la que sigue',
    Ventanas::oraciones('„Er kam.“ Sie ging. „Wohin?“ Stille.') === ['„Er kam.“', 'Sie ging.', '„Wohin?“', 'Stille.']
    && Ventanas::oraciones('»Er kam.« Sie ging. »Ja!« »Nein.«') === ['»Er kam.«', 'Sie ging.', '»Ja!«', '»Nein.«']);
comprobar('en francés, el «»» va tras un espacio y se queda con su oración',
    Ventanas::oraciones("« Il vient. » Il part. «\u{a0}Oui\u{a0}!\u{a0}» Elle rit.") === ['« Il vient. »', 'Il part.', "«\u{a0}Oui\u{a0}!\u{a0}»", 'Elle rit.']
    && Ventanas::oraciones('« Il vient. » dit-elle.') === ['« Il vient. » dit-elle.']);

comprobar('sinPausaFinal quita la puntuación ancha y no parte una letra', Lineas::sinPausaFinal('他来了， ') === '他来了' && Lineas::sinPausaFinal('жить;') === 'жить' && Lineas::sinPausaFinal("\xC3,") === "\xC3,");
comprobar('un extracto en chino no termina en «，…»', Conversador::extracto('他来了，他走了', 4) === '他来了…');
comprobar('«¿» sin su cierre también es una pregunta', Intenciones::esPregunta('¿Por qué') && Intenciones::esPregunta('谁？') && !Intenciones::esPregunta('Hola.'));

// Las palabras de un pronombre separado («le dijo») valen para el texto en que salieron, no para los que vengan después.
$modernizadorDeEjemplo = new Modernizador("$raizDelProyecto/pruebas/datos/modernizar-ejemplo.json");
$modernizadorDeEjemplo->aplicar('Díjole que no.');
$conPronombre = isset($modernizadorDeEjemplo->permitidas()['dijo']);
$modernizadorDeEjemplo->aplicar('La mesa es grande.');
comprobar('lo que la garantía permite no se acumula de una respuesta a otra', $conPronombre && !isset($modernizadorDeEjemplo->permitidas()['dijo']));

$conversadorConEstilos = new Conversador(
    Libro::desdeArchivo("$raizDelProyecto/" . Rutas::LIBRO_DE_MUESTRA),
    ajustes: AjustesDeBusqueda::largo(false),
    modernizador: $modernizadorDeEjemplo,
);
$conversadorConEstilos->conEstilo('moderno');
(new Dialogo($conversadorConEstilos))->responder('¿Qué decía la carta?', [['pregunta' => '/original', 'respuesta' => 'ok']]);
comprobar('un «/original» en el historial no cambia el estilo de la pregunta de ahora',
    $conversadorConEstilos->tieneEstilos() && $conversadorConEstilos->estilo() === 'moderno' && !$conversadorConEstilos->tieneTema('/original'));

$iaCaida = new class () implements Generador {
    public function generar(string $titulo, string $autor, string $pregunta, array $pasajes, array $historial = []): string
    {
        throw new GeneradorError('sin red');
    }
};
$trasFallar = (new Dialogo($conversadorConEstilos, $iaCaida))->responder('¿Y la carta?', [['pregunta' => '¿Por qué lloró la hermana?', 'respuesta' => 'x']]);
comprobar('si la IA falla, lo encontrado se presenta según la pregunta de ahora («¿Y la carta?») y no según las dos juntas',
    $trasFallar['modo'] === 'busqueda' && isset($trasFallar['aviso']) && str_starts_with($trasFallar['texto'], 'Según'), $trasFallar['texto']);

$leidos = ArgumentosDeChat::leer(['--ia', '--estilo=original', '--', '-raro.txt']);
comprobar('ArgumentosDeChat lee las opciones y una ruta que empieza con «-»', $leidos->conIa && $leidos->estilo === 'original' && $leidos->ruta === '-raro.txt' && !$leidos->pideAyuda);
$quejas = [];
foreach ([['a', 'b'], ['--estilo'], ['--estilo='], ['--estilo=x'], ['--nada']] as $malos) {
    try {
        ArgumentosDeChat::leer($malos);
    } catch (\UnexpectedValueException $e) {
        $quejas[] = strtok($e->getMessage(), ' ') . '/' . (str_contains($e->getMessage(), 'necesita un valor') ? 'valor' : '');
    }
}
comprobar('ArgumentosDeChat dice qué está mal en cada caso', $quejas === ['Solo/', '--estilo/valor', '--estilo/valor', '--estilo/', 'Opción/'], implode(' ', $quejas));

$json = ['content-type' => 'application/json'];
$pedido = PedidoDePregunta::leer($json, (string) json_encode(['libro' => 'a', 'pregunta' => "　\u{a0}¿Quién?　"]), ['a']);
comprobar('la web quita de la pregunta los espacios de Unicode, como la terminal', $pedido->pregunta === '¿Quién?' && !$pedido->conIa && $pedido->estilo === 'moderno');
try {
    PedidoDePregunta::leer($json, (string) json_encode(['libro' => 'otro', 'pregunta' => 'Who is the watchmaker?']), ['a']);
    $codigoDelRechazo = 0;
} catch (PedidoRechazado $rechazado) {
    $codigoDelRechazo = $rechazado->codigo;
}
comprobar('un libro que no está en la lista se rechaza con 404', $codigoDelRechazo === 404);
