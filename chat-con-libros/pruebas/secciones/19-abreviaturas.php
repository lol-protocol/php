<?php
declare(strict_types=1);

/*
 * Parte de pruebas/ejecutar.php: el punto de una abreviatura no cierra la oración, y las marcas del texto plano de Gutenberg.
 */

use ChatLibros\Libros\Gutenberg;
use ChatLibros\Libros\Ventanas;

echo "Abreviaturas y marcas de Gutenberg\n";
comprobar('el punto de una abreviatura o de una inicial no corta la oración, y el de «It was I.», sí',
    Ventanas::oraciones('She saw Mr. Darcy. E. Gardiner came. It was I. He left.') === ['She saw Mr. Darcy.', 'E. Gardiner came.', 'It was I.', 'He left.']);
comprobar('las abreviaturas valen en cada idioma',
    Ventanas::oraciones('Llegó la Sra. Pérez. Se fue.') === ['Llegó la Sra. Pérez.', 'Se fue.']
    && Ventanas::oraciones('Il vit M. Bovary. Puis Mme. Homais.') === ['Il vit M. Bovary.', 'Puis Mme. Homais.']
    && Ventanas::oraciones('Это проф. Иванов. Он ушёл.') === ['Это проф. Иванов.', 'Он ушёл.']);
comprobar('una palabra que termina como una abreviatura sí cierra la oración', Ventanas::oraciones('Vio el fulgor del Qatar. Volvió.') === ['Vio el fulgor del Qatar.', 'Volvió.']);
$conMarcas = Gutenberg::convertir("*** START OF THE PROJECT GUTENBERG EBOOK X ***\n\nCHAPTER I\n\n--Do _you_ care--he said--for snake_case_names or Mr. ----?\n\n*** END OF THE PROJECT GUTENBERG EBOOK X ***");
comprobar('Gutenberg: la cursiva pierde los guiones bajos y «--» pasa a raya, sin tocar lo demás',
    str_contains($conMarcas['texto'], '—Do you care—he said—for snake_case_names or Mr. ----?'), $conMarcas['texto']);
