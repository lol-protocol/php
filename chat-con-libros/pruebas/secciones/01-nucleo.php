<?php
declare(strict_types=1);

/*
 * Parte de pruebas/ejecutar.php: normalización, libro, sinónimos, índice y conversador.
 * Se carga con require desde ejecutar.php, así que comparte sus variables y sus ayudantes (comprobar, carpeta_temporal, crear_arbol).
 */

use ChatLibros\Busqueda\Indice;
use ChatLibros\Chat\Conversador;
use ChatLibros\Libros\Libro;
use ChatLibros\Texto\Normalizador;
use ChatLibros\Texto\Sinonimos;

echo "Normalizador\n";
comprobar('texto quita acentos y pasa a minúsculas', Normalizador::texto('Él dijo: ¡Mañana, en la CAÑADA!') === 'el dijo: ¡manana, en la canada!');
comprobar('palabras descarta vacías y cortas', Normalizador::palabras('Los sueños de la casa, y a') === ['suenos', 'casa']);
comprobar('raiz quita -es y -s', Normalizador::raiz('reyes') === 'rey' && Normalizador::raiz('relojeros') === 'relojero');
comprobar('raiz deja las palabras cortas', Normalizador::raiz('mes') === 'mes' && Normalizador::raiz('casa') === 'casa');
comprobar('raiz quita terminaciones verbales y -mente', Normalizador::raiz('esperaban') === 'esper'
    && Normalizador::raiz('llegando') === 'lleg' && Normalizador::raiz('claramente') === 'clara');
comprobar('raiz no destroza las palabras cortas', Normalizador::raiz('mar') === 'mar' && Normalizador::raiz('mujer') === 'mujer'
    && Normalizador::raiz('mente') === 'mente');
comprobar('terminos aplica raíz', Normalizador::terminos('Los sueños de los relojeros') === ['sueno', 'relojero']);

echo "Libro\n";
comprobar('lee título y autor', $libro->titulo === 'Las horas de Tomás' && str_starts_with($libro->autor, 'Elena Varela'));
comprobar('cuenta los 10 pasajes', count($libro->pasajes) === 10, (string) count($libro->pasajes));
comprobar('asigna el capítulo a cada pasaje', $libro->pasajes[0]['capitulo'] === 'Capítulo 1: El relojero'
    && $libro->pasajes[5]['capitulo'] === 'Capítulo 2: La carta'
    && $libro->pasajes[9]['capitulo'] === 'Capítulo 3: El puerto');
comprobar('no mete los títulos ni los encabezados como pasajes', !str_contains(implode('|', array_column($libro->pasajes, 'texto')), 'Autor:'));
$sin = Libro::desdeTexto("Un párrafo suelto.\n\nOtro.");
comprobar('sin título ni autor usa valores por defecto, en el idioma del libro', $sin->titulo === 'Libro sin título' && $sin->autor === 'autor desconocido');
comprobar('un párrafo de varias líneas se une', Libro::desdeTexto("Línea uno\nlínea dos\n\nFin")->pasajes[0]['texto'] === 'Línea uno línea dos');
comprobar('quita el BOM de UTF-8', Libro::desdeTexto("\xEF\xBB\xBFTítulo: X\n\nHola")->titulo === 'X');

echo "Sinonimos\n";
$sin = Sinonimos::desdeTexto("# comentario\ncarta, mensaje, misiva\n\npuerto, muelle");
comprobar('agrega los del grupo después de los originales', $sin->expandir(['mensaje']) === ['mensaje', 'carta', 'misiva']);
comprobar('no repite lo que ya estaba', $sin->expandir(['carta', 'misiva']) === ['carta', 'misiva', 'mensaje']);
comprobar('lo que no está en ningún grupo no cambia', $sin->expandir(['reloj']) === ['reloj']);
comprobar('las palabras valen con acento y plural', Sinonimos::desdeTexto('épocas, tiempos')->expandir(['epoca']) === ['epoca', 'tiempo']);
comprobar('un archivo que no existe se salta', Sinonimos::desdeArchivos('/no/existe.tsv')->expandir(['a1']) === ['a1']);

echo "Indice\n";
$terminos = [['gato', 'perro'], ['perro', 'perro', 'casa'], ['mar', 'sal']];
$indice = new Indice($terminos);
$r = $indice->buscar(['perro'], 3);
comprobar('el pasaje con más repeticiones gana', $r[0]['pasaje'] === 1, json_encode($r));
comprobar('un término ausente da puntaje 0', $indice->buscar(['dragon'], 1)[0]['puntaje'] === 0.0);
comprobar('los empates los decide el número de pasaje', (new Indice([['x'], ['x']]))->buscar(['x'], 2)[0]['pasaje'] === 0);
comprobar('puntaje coseno máximo 1 para el mismo pasaje', abs($indice->buscar(['mar', 'sal'], 1)[0]['puntaje'] - 1.0) < 1e-9);

echo "Conversador\n";
comprobar('saluda con el título', str_contains($conversador->responder('hola'), 'Las horas de Tomás'));
comprobar('dice quién lo escribió', str_contains($conversador->responder('¿quién escribió esto?'), 'lo escribió Elena Varela'));
comprobar('dice cómo se llama', $conversador->responder('¿cómo se llama?') === "El libro se llama «Las horas de Tomás».");
comprobar('resume con temas y el inicio', str_contains($conversador->responder('¿de qué trata?'), 'trata sobre: ') && str_contains($conversador->responder('¿de qué trata?'), 'Empieza así'));
comprobar('un tema del libro cita pasajes con su capítulo', str_contains($conversador->responder('¿qué pasa con la carta de la hermana?'), '[Capítulo 2: La carta]'));
comprobar('cita el pasaje sobre la llave', str_contains($conversador->responder('la llave de la torre'), 'llave de la torre'));
comprobar('no inventa lo que no está', str_starts_with($conversador->responder('¿hay dragones?'), 'No encuentro eso'));
comprobar('pregunta vacía', $conversador->responder('   ') === 'Escribe una pregunta sobre el libro.');
comprobar('con sinónimos, «mensaje» encuentra la carta', str_contains($conversador->responder('¿qué decía el mensaje?'), '[Capítulo 2: La carta]'));
comprobar('sin sinónimos, «mensaje» no está en el libro', str_starts_with((new Conversador($libro))->responder('¿qué decía el mensaje?'), 'No encuentro eso'));
comprobar('intencion es null cuando hay que buscar en el libro', $conversador->intencion('¿qué pasa con la carta?') === null
    && $conversador->intencion('hola') !== null);
$citas = $conversador->pasajesPara('el puerto y el café', 3);
comprobar('pasajesPara devuelve capítulo, texto y puntaje, del mayor al menor', $citas !== [] && $citas[0]['capitulo'] === 'Capítulo 3: El puerto'
    && isset($citas[0]['puntaje']) && ($citas[1]['puntaje'] ?? 0.0) <= $citas[0]['puntaje']);
comprobar('pasajesPara no devuelve nada bajo el umbral', $conversador->pasajesPara('dragones') === []);
comprobar('"qué dice el autor sobre X" busca, no da el autor', str_contains($conversador->responder('qué dice el autor sobre la lluvia'), 'Esto dice el libro'));
// 50 caracteres caen en mitad de la séptima palabra: se corta en el espacio anterior.
comprobar('extracto corta en un espacio y agrega «…»', Conversador::extracto(str_repeat('palabra ', 100), 50)
    === 'palabra palabra palabra palabra palabra palabra…');
comprobar('extracto no toca un texto corto', Conversador::extracto('corto', 50) === 'corto');
