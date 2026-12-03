package chatlibros;

import java.io.IOException;
import java.io.UncheckedIOException;
import java.nio.charset.StandardCharsets;
import java.nio.file.Files;
import java.util.HashMap;
import java.util.Locale;
import java.util.Map;

/**
 * Port de src/Plegado.php: la tabla de datos/plegado.tsv (cada letra con su forma sin marcas: é → e, ñ → n,
 * ß → ss, ё → е), que lee también PHP, así que los dos pliegan igual.
 */
public final class Plegado {
    private static Map<Integer, String> tabla;

    private Plegado() {
    }

    private static synchronized Map<Integer, String> tabla() {
        if (tabla == null) {
            Map<Integer, String> t = new HashMap<>();
            try {
                for (String linea : Files.readAllLines(Datos.carpeta().resolve("plegado.tsv"), StandardCharsets.UTF_8)) {
                    if (linea.isEmpty() || linea.charAt(0) == '#') {
                        continue;
                    }
                    int tab = linea.indexOf('\t');
                    t.put(linea.codePointAt(0), linea.substring(tab + 1));
                }
            } catch (IOException e) {
                throw new UncheckedIOException(e);
            }
            tabla = t;
        }
        return tabla;
    }

    /** Minúsculas, sin marcas combinantes (U+0300–U+036F) y con cada letra de la tabla plegada. */
    public static String plegar(String texto) {
        String sinMarcas = texto.toLowerCase(Locale.ROOT).replaceAll("[\\u0300-\\u036F]", "");
        Map<Integer, String> t = tabla();
        StringBuilder sb = new StringBuilder(sinMarcas.length());
        sinMarcas.codePoints().forEach(cp -> {
            String reemplazo = t.get(cp);
            if (reemplazo != null) {
                sb.append(reemplazo);
            } else {
                sb.appendCodePoint(cp);
            }
        });
        return sb.toString();
    }
}
