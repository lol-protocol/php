# Plantillas

- **`clasica`**: fondo crema, marco doble, título centrado en serif, el adorno de la tradición (o un rombo) y el autor en mayúsculas espaciadas.
- **`sobria`**: fondo oscuro, sans, título a la izquierda, friso o barra de color de acento y lomo en ese mismo color.
- **`ilustrada`**: la imagen del libro (`imagen`) ocupa la parte de arriba de la portada, a sangre, con un filete de acento y, debajo, título y autor centrados en serif. Sin `imagen`, dibuja dos anillos concéntricos tenues sobre un fondo tintado, con el emblema de la tradición en el centro (o un punto, si no hay tradición).
- **`cartel`**: sans en negrita, con el título enorme sobre una banda del color de acento que llega al borde del papel, y el autor en mayúsculas espaciadas. Arriba lleva la colección y el volumen en mayúsculas espaciadas, con una regla fina, y abajo solo la editorial. La contratapa repite la franja de acento, arriba y a sangre. Solo letra: no dibuja adornos ni motivos en la portada.
- **`geometrica`**: sans en negrita sobre fondo claro. Arriba, un círculo de acento, un cuadrado tenue y un cuarto de círculo oscuro; abajo, a la izquierda, el título, el subtítulo en acento y el autor. Solo formas y letra: no dibuja adornos de tradición.
- **`monograma`**: serif sobre fondo oscuro. La inicial del título, enorme y casi del color del fondo, detrás del título y el autor centrados, entre dos filetes de acento; con tradición, su friso sustituye al filete de arriba.
- **`tipografica`**: fondo claro sin marco, el autor en mayúsculas espaciadas sobre un título grande en serif, a la izquierda, y el emblema de la tradición en grande, de línea fina, ocupando la parte de abajo.

Para añadir una plantilla, crea `src/Dibujo/Plantillas/Nombre.php` que extienda `Plantilla`. Tiene que declarar las constantes `COLORES` (sus colores sin categoría) y `PALETA` (la saturación y la luminosidad de cada color cuando el libro tiene categoría, que pone el tono) e implementar `portada()`, y puede redefinir `familia()` (`serif` por defecto, o `sans`) y `coloresLomo()`. Para medir un texto antes de colocarlo, usa `$this->medidaDe()`, con los atributos de estilo del texto si no es el normal (`['font-style' => 'italic']`, `['font-weight' => 'bold']`). Después regístrala en `Plantilla::disponibles()`. La contratapa, el lomo y las solapas se heredan.

## Temas claro y oscuro

`tema` (`claro` u `oscuro`) cambia la paleta de cualquier plantilla sin tocar sus colores uno a uno: con `categoria`, el tema tiñe su tono; sin ella usa el crema de la clásica. Los `colores` propios mandan sobre el tema, y el generador avisa si el texto no contrasta lo bastante.

## Formatos con nombre

`formato` también acepta un nombre en lugar de las medidas: `novela` (135 × 210 mm), `bolsillo` (110 × 178), `a5` (148 × 210), `a6` (105 × 148) o `ebook` (100 × 160). En una lista CSV, la columna `formato` es incompatible con `ancho_mm` y `alto_mm`.

## Serie y volumen

`volumen` (`3`, `III`) se escribe en el lomo después del autor («Título · Autor · Vol. 3») y en el pie, tras la colección. En un lomo de 5 mm o más el número va arriba en grande, sin la palabra, y el texto girado no lo repite; en uno más estrecho va dentro del texto girado. La palabra sale en el idioma del libro (`Vol.`, o `T.` en francés; ver `datos/catalogos/frases.json`).

## Imagen y logo

En un lomo de 5 mm o más el `logo` también va abajo, y el motivo de la categoría sube sobre él.

`imagen` es la ilustración de la portada y `logo` el de la editorial (arriba a la derecha de la contratapa, hasta 26 × 12 mm). Pueden ser SVG, PNG, JPG, GIF o WebP de hasta 2 MB, con la ruta relativa al JSON o al CSV. Se incrustan en el SVG como `data:`, así que la cubierta no depende de ningún archivo. Un SVG con scripts, manejadores `on…` o enlaces a otros archivos se rechaza.

La `imagen` se dibuja según la plantilla:

- `ilustrada`: es la ilustración, a sangre en la parte de arriba.
- `clasica`, `sobria`, `tipografica`, `geometrica` y `monograma`: es una **marca de agua** al 25 % de opacidad (cámbiala con `imagen_opacidad`, de 0 a 1) que cubre toda la portada, detrás del texto. El generador mide el contraste: mezcla una muestra de la imagen (PNG, JPG, GIF o WebP, con la extensión `gd`) con el fondo y la opacidad, y avisa si más de una décima parte de la portada baja de 4,5:1 con el color del texto. Un SVG no se puede muestrear: avisa de que lo revises a ojo.
- `cartel`: es solo letra y no la dibuja; el generador avisa.
