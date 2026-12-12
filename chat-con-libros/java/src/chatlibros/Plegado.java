package chatlibros;

import java.io.IOException;
import java.io.UncheckedIOException;
import java.util.HashMap;
import java.util.Locale;
import java.util.Map;

/**
 * Port de src/Texto/Plegado.php: la tabla de datos/estaticos/plegado.tsv (cada letra con su forma sin marcas: é → e, ñ → n,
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
                for (String[] fila : Lineas.filasDelArchivo(Datos.carpeta().resolve("plegado.tsv"), 2)) {
                    t.put(fila[0].codePointAt(0), fila[1]);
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
