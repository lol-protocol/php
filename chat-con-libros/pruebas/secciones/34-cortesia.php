<?php
declare(strict_types=1);

/* Parte de pruebas/ejecutar.php: las gracias y las despedidas, en todos los idiomas y lo que pregunta por el libro (los mensajes, en pruebas/datos/intenciones.tsv). */

use ChatLibros\Chat\Conversador;
use ChatLibros\Libros\Libro;
use ChatLibros\Rutas;
use ChatLibros\Texto\Idioma;
use ChatLibros\Texto\Intenciones;
use ChatLibros\Texto\Lineas;

echo "Gracias y despedidas\n";

$malEntendidas = [];
foreach (Lineas::filasDelArchivo(__DIR__ . '/../datos/intenciones.tsv', 3) as [$codigo, $clave, $mensaje]) {
    $entendida = Intenciones::de(Idioma::cargar($codigo), $mensaje) ?? '-';
    if ($entendida !== $clave) {
        $malEntendidas[] = "$codigo «$mensaje»: $entendida";
    }
}
comprobar('se entiende qué se contesta con reglas en cada idioma, y no lo que solo se parece', $malEntendidas === [], implode(' | ', $malEntendidas));

$incompletos = [];
foreach (Idioma::todos() as $idioma) {
    foreach (['gracias', 'despedida'] as $clave) {
        $frases = $idioma->frases("intencion.$clave.inicio");
        $sinEntender = array_filter($frases, static fn (string $f): bool => !in_array(Intenciones::de($idioma, $f), [$clave, 'saludo'], true));
        if ($frases === [] || $sinEntender !== [] || !str_contains($idioma->mensaje($clave, ['titulo' => '¡T!']), '¡T!')) {
            $incompletos[] = "$idioma->codigo $clave " . implode(',', $sinEntender);
        }
    }
}
comprobar('cada frase de los perfiles se entiende, y su respuesta nombra el libro', $incompletos === [], implode(' | ', $incompletos));

$deMuestra = new Conversador(Libro::desdeArchivo(Rutas::raiz() . '/' . Rutas::LIBRO_DE_MUESTRA));
comprobar('a un libro en español se le dan las gracias en otro idioma, y responde en ese',
    str_starts_with($deMuestra->responder('gracias'), 'De nada.') && str_starts_with($deMuestra->responder('Danke schön!'), 'Gern geschehen.')
    && str_starts_with($deMuestra->responder('再见'), '再见。') && !$deMuestra->tieneTema('Muchas gracias'));
comprobar('las gracias delante de una pregunta no cambian la respuesta',
    $deMuestra->pasajesPara('Gracias. ¿Qué pasa con el reloj de la plaza?') === $deMuestra->pasajesPara('¿Qué pasa con el reloj de la plaza?'));
