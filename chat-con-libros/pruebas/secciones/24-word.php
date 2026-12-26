<?php
declare(strict_types=1);

/* Parte de pruebas/ejecutar.php: libros en Word (.docx), armados al vuelo como los EPUB de 08-libros.php. */

use ChatLibros\Libros\Biblioteca;
use ChatLibros\Libros\CarpetaDeLibros;
use ChatLibros\Libros\Epub;
use ChatLibros\Libros\Libro;

echo "Libros en Word (.docx)\n";
if (!Epub::disponible()) {
    comprobar('las extensiones zip y dom están para leer Word', false);
} else {
    $carpetaWord = carpeta_temporal('word');
    $espacio = 'xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main" xmlns:mc="http://schemas.openxmlformats.org/markup-compatibility/2006"';
    $tipoRel = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
    $p = static fn (string $texto, string $estilo = ''): string => '<w:p>' . ($estilo === '' ? '' : "<w:pPr><w:pStyle w:val=\"$estilo\"/></w:pPr>") . "<w:r><w:t>$texto</w:t></w:r></w:p>";
    $word = static function (string $nombre, string $cuerpo, string $propiedades = '') use ($carpetaWord, $espacio, $tipoRel): string {
        $zip = new \ZipArchive();
        $zip->open("$carpetaWord/$nombre", \ZipArchive::CREATE | \ZipArchive::OVERWRITE);
        // Las propiedades van antes que el documento, como las escribe LibreOffice.
        $zip->addFromString('_rels/.rels', "<Relationships><Relationship Type=\"$tipoRel/extended-properties\" Target=\"docProps/app.xml\"/><Relationship Type=\"$tipoRel/officeDocument\" Target=\"word/document.xml\"/></Relationships>");
        $zip->addFromString('word/document.xml', "<w:document $espacio><w:body>$cuerpo</w:body></w:document>");
        $zip->addFromString('word/styles.xml', "<w:styles $espacio><w:style w:styleId=\"Ttulo\"><w:name w:val=\"Title\"/></w:style><w:style w:styleId=\"Ttulo1\"><w:name w:val=\"heading 1\"/></w:style>"
            . '<w:style w:styleId="Ttulo5"><w:name w:val="heading 5"/></w:style><w:style w:styleId="Mio"><w:name w:val="Mi capítulo"/><w:basedOn w:val="Ttulo1"/></w:style><w:style w:styleId="TDC1"><w:name w:val="toc 1"/></w:style>'
            . '<w:style w:styleId="A"><w:name w:val="A"/><w:basedOn w:val="B"/></w:style><w:style w:styleId="B"><w:name w:val="B"/><w:basedOn w:val="A"/></w:style></w:styles>');
        if ($propiedades !== '') {
            $zip->addFromString('docProps/core.xml', '<cp:coreProperties xmlns:cp="c" xmlns:dc="http://purl.org/dc/elements/1.1/">' . $propiedades . '</cp:coreProperties>');
        }
        $zip->close();
        return "$carpetaWord/$nombre";
    };
    $propiedades = '<dc:title>Documento1</dc:title><dc:creator>Elena Varela</dc:creator>';
    $capitulos = static fn (Libro $l): array => array_column($l->pasajes, 'capitulo');
    $textos = static fn (Libro $l): array => array_column($l->pasajes, 'texto');

    $novela = Libro::desdeArchivo($word('novela.docx', $p('Las horas de Tomás', 'Ttulo') . $p('Elena Varela') . $p('El relojero 3', 'TDC1') . $p('El relojero', 'Ttulo1')
        . '<w:p><w:r><w:t xml:space="preserve">El relo</w:t></w:r><w:r><w:t>jero vivía</w:t><w:tab/><w:t>en el pueblo</w:t></w:r><w:del><w:r><w:delText>viejo</w:delText><w:t>viejo</w:t></w:r></w:del><w:r><w:t>.</w:t></w:r></w:p>'
        . $p('La carta', 'Mio') . $p('Muy adentro', 'Ttulo5') . '<w:tbl><w:tr><w:tc>' . $p('Una celda con la carta.') . '</w:tc></w:tr></w:tbl>' . $p('Círculo', 'A'), $propiedades));
    comprobar('Word: el título sale del párrafo con estilo «Título» y el autor, de las propiedades', $novela->titulo === 'Las horas de Tomás' && $novela->autor === 'Elena Varela');
    comprobar('Word: los capítulos son los «Título 1» y los estilos basados en él; un «Título 5» es texto',
        $capitulos($novela) === ['El relojero', 'La carta', 'La carta', 'La carta'], implode(' | ', $capitulos($novela)));
    comprobar('Word: una palabra partida en dos trozos queda entera; ni el índice, ni lo borrado, ni el autor de la portada son texto; las tablas sí',
        $textos($novela) === ['El relojero vivía en el pueblo.', 'Muy adentro', 'Una celda con la carta.', 'Círculo'], implode(' | ', $textos($novela)));

    $dicho = Libro::desdeArchivo($word('dicho.docx', '<w:p><w:r><w:t>Título: Otro nombre</w:t><w:br/><w:t>Autor: Ana</w:t></w:r></w:p>' . $p('Capítulo 1') . $p('El barco salió del puerto.'), $propiedades));
    comprobar('Word: lo que dice el texto manda sobre las propiedades, y «Capítulo 1» sin estilo abre capítulo',
        [$dicho->titulo, $dicho->autor, $capitulos($dicho), $textos($dicho)] === ['Otro nombre', 'Ana', ['Capítulo 1'], ['El barco salió del puerto.']]);
    comprobar('Word: sin título en ninguna parte, el nombre del archivo', Libro::desdeArchivo($word('mi_novela.DOCX', $p('El barco.')))->titulo === 'Mi novela');
    $cuadro = $p('Uno') . '<w:p><w:r><mc:AlternateContent><mc:Choice>' . $p('En un cuadro') . '</mc:Choice><mc:Fallback>' . $p('En un cuadro') . '</mc:Fallback></mc:AlternateContent></w:r></w:p>';
    comprobar('Word: un cuadro de texto se lee una vez', $textos(Libro::desdeArchivo($word('cuadro.docx', $cuadro))) === ['Uno', 'En un cuadro']);

    $alRaiz = "$carpetaWord/raiz.docx";
    $zip = new \ZipArchive();
    $zip->open($alRaiz, \ZipArchive::CREATE);
    $zip->addFromString('_rels/.rels', "<Relationships><Relationship Type=\"$tipoRel/officeDocument\" Target=\"document.xml\"/></Relationships>");
    $zip->addFromString('document.xml', "<w:document $espacio><w:body>" . $p('El relojero', 'T1') . $p('El barco salió del puerto.') . '</w:body></w:document>');
    $zip->addFromString('styles.xml', "<w:styles $espacio><w:style w:styleId=\"T1\"><w:name w:val=\"heading 1\"/></w:style></w:styles>");
    $zip->close();
    comprobar('Word: con el documento en la raíz del zip, también se leen sus estilos', $capitulos(Libro::desdeArchivo($alRaiz)) === ['El relojero']);

    $motivoDelWord = static function (string $ruta): string {
        try {
            Libro::desdeArchivo($ruta);
            return '';
        } catch (\RuntimeException $e) {
            return $e->getMessage();
        }
    };
    file_put_contents("$carpetaWord/clave.docx", "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1resto");
    file_put_contents("$carpetaWord/roto.docx", 'no es un zip');
    $vacio = new \ZipArchive();
    $vacio->open("$carpetaWord/otro.docx", \ZipArchive::CREATE);
    $vacio->addFromString('hola.txt', 'hola');
    $vacio->close();
    comprobar('Word: con contraseña (o .doc antiguo), roto o sin texto, dice qué pasa',
        str_contains($motivoDelWord("$carpetaWord/clave.docx"), 'contraseña') && str_contains($motivoDelWord("$carpetaWord/roto.docx"), 'No se pudo abrir el Word')
        && str_contains($motivoDelWord("$carpetaWord/otro.docx"), 'No encontré el texto'));

    mkdir("$carpetaWord/saga");
    copy("$carpetaWord/novela.docx", "$carpetaWord/saga/uno.docx");
    file_put_contents("$carpetaWord/saga/dos.txt", "Título: Dos\nIdioma: es\n\nEl faro se apagó.");
    file_put_contents("$carpetaWord/saga/~\$uno.docx", 'marca de Word');
    comprobar('Word: entra en una colección, y la marca «~$uno.docx» de un documento abierto no es un libro',
        count(CarpetaDeLibros::librosDe("$carpetaWord/saga")) === 2 && Biblioteca::cargarRuta("$carpetaWord/saga")->obras === ['Dos', 'Las horas de Tomás']);
}
