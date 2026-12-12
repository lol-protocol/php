<?php
declare(strict_types=1);

/*
 * Parte de pruebas/ejecutar.php: un libro en ruso de antes de 1918 (ѣ, ъ final, і) se encuentra con una pregunta de hoy.
 * Se carga con require desde ejecutar.php, así que comparte sus variables y sus ayudantes.
 */

use ChatLibros\Chat\Conversador;
use ChatLibros\Libros\Libro;
use ChatLibros\Texto\Plegado;

echo "Ortografía rusa anterior a 1918\n";
comprobar('el plegado lleva ѣ, ѳ, ѵ e і a sus letras de hoy', Plegado::plegar('ѣѳѵі') === 'ефии', Plegado::plegar('ѣѳѵі'));
$libroViejo = Libro::desdeTexto("Title: Старая книга\nLanguage: ru\n\n# Глава 1\n\nГерберштейнъ описалъ путешествіе въ Москву и разсказалъ о царѣ.\n\n# Глава 2\n\nКупецъ продавалъ хлѣбъ на рынкѣ каждое утро.\n");
$conversador = new Conversador($libroViejo);
$citas = $conversador->pasajesPara('Кто такой Герберштейн?');
comprobar('«Герберштейн» (de hoy) encuentra «Герберштейнъ» (de antes de 1918)', $citas !== [] && str_contains($citas[0]['texto'], 'Герберштейнъ'), json_encode($citas, JSON_UNESCAPED_UNICODE) ?: '');
$citas = $conversador->pasajesPara('Где продавали хлеб?');
comprobar('«хлеб» encuentra «хлѣбъ»', $citas !== [] && str_contains($citas[0]['texto'], 'хлѣбъ'), json_encode($citas, JSON_UNESCAPED_UNICODE) ?: '');
