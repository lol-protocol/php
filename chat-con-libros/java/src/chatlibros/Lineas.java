package chatlibros;

import java.io.IOException;
import java.nio.file.Path;
import java.util.ArrayList;
import java.util.List;
import java.util.regex.Pattern;

/**
 * Port de src/Texto/Lineas.php: lo que se repetía en cada lector de archivos de texto de datos/: partir en líneas, saltar
 * las vacías y los comentarios, y partir cada línea en campos por tabuladores.
 */
public final class Lineas {
    private static final Pattern ESPACIOS_DE_LOS_LADOS = Pattern.compile("^[\\p{Z}\\p{Cc}]+|[\\p{Z}\\p{Cc}]+\\z");

    private Lineas() {
    }

    /** El texto sin los espacios de los lados, también los de Unicode, como «　» en chino y japonés (ver Lineas.php). */
    public static String recortar(String texto) {
        return ESPACIOS_DE_LOS_LADOS.matcher(texto).replaceAll("");
    }

    /** Las líneas de un texto, con cualquier salto de línea (CRLF, LF o CR). */
    public static List<String> de(String texto) {
        return List.of(texto.split("\r\n|\n|\r", -1));
    }

    /** Las líneas que no están vacías ni empiezan con «#» (sin recortarlas). */
    public static List<String> utiles(String texto) {
        List<String> utiles = new ArrayList<>();
        for (String linea : de(texto)) {
            String sinSangria = linea.stripLeading();
            if (!sinSangria.isEmpty() && sinSangria.charAt(0) != '#') {
                utiles.add(linea);
            }
        }
        return utiles;
    }

    /** Las filas de un texto de datos separado por tabuladores, con un tope de campos (como el de explode; -1 = sin tope). */
    public static List<String[]> filas(String texto, int campos) {
        List<String[]> filas = new ArrayList<>();
        for (String linea : utiles(texto)) {
            filas.add(linea.split("\t", campos));
        }
        return filas;
    }

    public static List<String[]> filas(String texto) {
        return filas(texto, -1);
    }

    /** Las filas de un archivo de datos con tabuladores (ninguna si no es un archivo que se pueda leer). */
    public static List<String[]> filasDelArchivo(Path ruta, int campos) throws IOException {
        String texto = Normalizador.leer(ruta);
        return filas(texto == null ? "" : texto, campos);
    }

    public static List<String[]> filasDelArchivo(Path ruta) throws IOException {
        return filasDelArchivo(ruta, -1);
    }
}
