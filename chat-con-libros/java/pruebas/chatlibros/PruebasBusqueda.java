package chatlibros;

import java.nio.charset.StandardCharsets;
import java.nio.file.Files;
import java.nio.file.Path;
import java.util.LinkedHashMap;
import java.util.List;
import java.util.Map;
import java.nio.charset.Charset;
import java.util.Locale;

import static chatlibros.EjecutarPruebas.*;

/** Parte de EjecutarPruebas: los vectores, la codificación de los archivos y la evaluación de la búsqueda. Comparte con ella los contadores, el libro de ejemplo y los ayudantes. */
final class PruebasBusqueda {
    private PruebasBusqueda() {
    }

    static void vectores() throws Exception {
        indiceLibro = new Indice(libro.pasajes().stream()
                .map(p -> Normalizador.terminos(p.texto())).toList());
        int filas = 0;
        for (String[] campos : Lineas.filasDelArchivo(raiz.resolve("pruebas/datos/vectores.tsv"))) {
            Indice.Resultado mejor = indiceLibro.buscar(sinonimos.expandir(Normalizador.terminos(campos[0])), 1).get(0);
            filas++;
            String obtenido = String.format(Locale.ROOT, "%.6f", mejor.puntaje());
            comprobar("«" + campos[0] + "» → pasaje " + campos[1] + ", puntaje " + campos[2],
                    Integer.parseInt(campos[1]) == mejor.pasaje() && obtenido.equals(campos[2]),
                    "obtuve pasaje " + mejor.pasaje() + ", puntaje " + obtenido);
    }
    comprobar("el archivo tiene consultas", filas > 0);
    }

    static void codificacion() throws Exception {
        Path tmp = Files.createTempDirectory("chat-libros-java-");
        String original = "Título: El año del señor\nAutor: José Ñandú\n\n# Capítulo 1: La niñez\n\nLa señora cantó una canción en la montaña, bajo el cielo azul.\n";
        Map<String, byte[]> codificaciones = new LinkedHashMap<>();
        codificaciones.put("UTF-8", original.getBytes(StandardCharsets.UTF_8));
        codificaciones.put("UTF-8 con marca", unir(new byte[] {(byte) 0xEF, (byte) 0xBB, (byte) 0xBF}, original.getBytes(StandardCharsets.UTF_8)));
        codificaciones.put("Windows-1252", original.getBytes(Charset.forName("windows-1252")));
        codificaciones.put("UTF-16 LE", unir(new byte[] {(byte) 0xFF, (byte) 0xFE}, original.getBytes(StandardCharsets.UTF_16LE)));
        codificaciones.put("UTF-16 BE", unir(new byte[] {(byte) 0xFE, (byte) 0xFF}, original.getBytes(StandardCharsets.UTF_16BE)));
        Path archivo = tmp.resolve("libro.txt");
        for (Map.Entry<String, byte[]> e : codificaciones.entrySet()) {
            Files.write(archivo, e.getValue());
            Libro leido = Libro.desdeArchivo(archivo);
            comprobar("un .txt en " + e.getKey() + " se lee bien (título, autor y texto con ñ y acentos)",
                    leido.titulo().equals("El año del señor") && leido.autor().equals("José Ñandú") && leido.pasajes().size() == 1
                            && leido.pasajes().get(0).texto().contains("La señora cantó una canción en la montaña"),
                    leido.titulo() + " | " + leido.autor());
    }
    String[][] viejas = {{"windows-1251", "ru"}, {"KOI8-R", "ru"}, {"IBM866", "ru"}, {"GB18030", "zh"}, {"x-windows-950", ""}, {"windows-31j", "ja"}, {"EUC-JP", "ja"}, {"windows-1252", "it"}};
    for (String[] v : viejas) {
        Charset charset = Charset.forName(v[0]);
        String texto = v[1].isEmpty() ? "他們在這個城裏住了十年，從來沒有見過那樣的大雪。她說：「我們的鐘不走了。」"
                : Normalizador.leer(Path.of("datos/estaticos/ejemplos/muestra-" + v[1] + ".txt"));
        byte[] viejo = texto.getBytes(charset);
        comprobar("un .txt viejo en " + v[0] + " se reconoce por sus letras",
                Codificacion.detectar(viejo).equals(charset) && Normalizador.aUtf8(viejo).equals(new String(viejo, charset).replace(v[0].equals("EUC-JP") ? '\u2014' : '\u2015', '\u2015')), Codificacion.detectar(viejo).name());
    }
    String sano = "El niño soñó. ".repeat(10);
    comprobar("un byte dañado no estropea un .txt en UTF-8, ni que esté cortado al final",
            Normalizador.aUtf8(unir(sano.getBytes(StandardCharsets.UTF_8), new byte[] {'a', (byte) 0xE9, (byte) 0xE9, ' ', 'b', (byte) 0xC3})).equals(sano + "a\uFFFD b\uFFFD"));
    comprobar("un .txt en UTF-16 sin marca se lee igual, y un nulo suelto no lo confunde",
            Normalizador.aUtf8("Привет, мир. El año".getBytes(StandardCharsets.UTF_16LE)).equals("Привет, мир. El año")
                    && Normalizador.aUtf8(original.getBytes(StandardCharsets.UTF_16BE)).equals(original)
                    && Normalizador.aUtf8((original + "\0").getBytes(StandardCharsets.UTF_8)).equals(original + "\0"));
    comprobar("Normalizador.aUtf8 no convierte dos veces un UTF-8 válido",
            Normalizador.aUtf8("año señor".getBytes(StandardCharsets.UTF_8)).equals("año señor") && Normalizador.aUtf8(new byte[0]).isEmpty());
    Path sinTsv = tmp.resolve("sin.tsv");
    Files.write(sinTsv, "épocas, tiempos\n".getBytes(Charset.forName("windows-1252")));
    comprobar("un archivo de sinónimos en Windows-1252 también se lee",
            Sinonimos.desdeArchivos(sinTsv).expandir(List.of("epoca")).equals(List.of("epoca", "tiempo")));
    comprobar("Lineas.filas parte cada línea útil en campos por tabulador, con un tope opcional",
            Lineas.filas("a\tb\tc\n# nota\n\nd\te").stream().map(f -> String.join("|", f)).toList().equals(List.of("a|b|c", "d|e"))
                    && String.join("|", Lineas.filas("a\tb\tc", 2).get(0)).equals("a|b\tc"));
    comprobar("Lineas.utiles salta las líneas vacías, las de solo espacios y los comentarios, con cualquier salto de línea",
            Lineas.utiles("a\tb\r\n\r\n# nota\n   # otra\n  \nc\rd").equals(List.of("a\tb", "c", "d")));
    comprobar("Lineas.de parte con CRLF, LF y CR", Lineas.de("a\r\nb\nc\rd").equals(List.of("a", "b", "c", "d")));
    Path datos = tmp.resolve("datos.tsv");
    Files.write(datos, "# comentario\nñandú\tvalor\n".getBytes(Charset.forName("windows-1252")));
    List<String[]> filasDeDatos = Lineas.filasDelArchivo(datos);
    comprobar("Lineas.filasDelArchivo lee un archivo en cualquier codificación, y no da nada si no se puede leer",
            filasDeDatos.size() == 1 && filasDeDatos.get(0)[0].equals("ñandú") && filasDeDatos.get(0)[1].equals("valor")
                    && Lineas.filasDelArchivo(tmp.resolve("no-existe.tsv")).isEmpty());
    comprobar("Normalizador.leer da el texto en UTF-8, y null si no hay archivo o es una carpeta",
            "# comentario\nñandú\tvalor\n".equals(Normalizador.leer(datos)) && Normalizador.leer(tmp.resolve("no-existe.tsv")) == null && Normalizador.leer(tmp) == null);
    Files.delete(datos);
    Files.delete(archivo);
    Files.delete(sinTsv);
    Files.delete(tmp);
    }

    static void evaluacion() throws Exception {
        int[] conSin = evaluar(raiz, indiceLibro, sinonimos);
        int[] sinSin = evaluar(raiz, indiceLibro, null);
        System.out.println("  con sinónimos: " + conSin[0] + " de " + conSin[1] + "; sin sinónimos: " + sinSin[0] + " de " + sinSin[1]);
        comprobar("con sinónimos acierta todas las preguntas de la evaluación", conSin[1] > 0 && conSin[0] == conSin[1],
                conSin[0] + " de " + conSin[1]);
        comprobar("los sinónimos mejoran la búsqueda", conSin[0] > sinSin[0], "con " + conSin[0] + ", sin " + sinSin[0]);
    }
}
