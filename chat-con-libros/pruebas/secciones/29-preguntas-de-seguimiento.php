<?php
declare(strict_types=1);

/*
 * Parte de pruebas/ejecutar.php: sin IA, una pregunta que sigue a otra («¿Y la hermana?») se busca con la anterior.
 * Usa: $raiz.
 */

use ChatLibros\Chat\Dialogo;
use ChatLibros\Libros\Biblioteca;

echo "Preguntas de seguimiento sin IA\n";
$cvSeguido = Biblioteca::conversadorDeRuta($raiz, "$raiz/datos/estaticos/ejemplos/muestra.txt");
$dialogoSeguido = new Dialogo($cvSeguido);
$tras = static fn (string $anterior, string $pregunta): string => $dialogoSeguido->responder($pregunta, [['pregunta' => $anterior, 'respuesta' => 'algo']])['texto'];
comprobar('«¿Por qué?» sola no encuentra nada, y tras otra pregunta sí', str_starts_with($cvSeguido->responder('¿Por qué?'), 'No encuentro eso')
    && $tras('¿Qué decía la carta?', '¿Por qué?') === $cvSeguido->responder('¿Qué decía la carta? ¿Por qué?'));
comprobar('«¿Y la hermana?» tras la carta habla de la hermana', str_contains($tras('¿Qué decía la carta?', '¿Y la hermana?'), 'hermana'));
comprobar('«¿Y los dragones?» no repite la respuesta anterior', str_starts_with($tras('¿Qué decía la carta?', '¿Y los dragones?'), 'No encuentro eso'));
comprobar('una pregunta corta que se entiende sola no se mezcla con la anterior', $tras('¿Qué decía la carta?', '¿Quién es Lucía?') === $cvSeguido->responder('¿Quién es Lucía?'));
$turnos = [['pregunta' => '¿Qué decía la carta?', 'respuesta' => 'a'], ['pregunta' => '¿Quién escribió el libro?', 'respuesta' => 'b']];
comprobar('las preguntas de reglas no cuentan como la anterior', $dialogoSeguido->responder('¿Por qué?', $turnos)['texto'] === $tras('¿Qué decía la carta?', '¿Por qué?'));
$turnos = [['pregunta' => '¿Qué decía la carta?', 'respuesta' => 'a'], ['pregunta' => '¿Por qué?', 'respuesta' => 'b']];
comprobar('«¿Por qué?» no tiene tema: la que viene después sigue a la de antes', $dialogoSeguido->responder('¿Y la hermana?', $turnos)['texto'] === $tras('¿Qué decía la carta?', '¿Y la hermana?'));
comprobar('sin nada antes, se responde como siempre', $dialogoSeguido->responder('¿Y la hermana?')['texto'] === $cvSeguido->responder('¿Y la hermana?'));
