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

    private static final Pattern INVISIBLES = Pattern.compile("[\\x{00AD}\\x{200B}\\x{FEFF}]|\\x{2060}(?!#)");
    private static final Pattern PAUSA_FINAL = Pattern.compile("[;:,；：，、\\p{Z}\\p{Cc}]+\\z");

    /** Ideogramas, kana y signos de ancho completo: entre ellos no va espacio. */
    private static final String ANCHOS = "\\x{3000}-\\x{30FF}\\x{3400}-\\x{9FFF}\\x{F900}-\\x{FAFF}\\x{FF00}-\\x{FF9F}\\x{20000}-\\x{3FFFF}";
    private static final Pattern ADORNO = Pattern.compile("[\\p{Z}\\t\\x{2060}*＊#=＝_~•·⁂※❦❧✻✽◆◇■□●○★☆×\\-–—―─━]+");
    private static final Pattern TERMINA_ANCHO = Pattern.compile("[" + ANCHOS + "][”’…—]*\\z");
    private static final Pattern EMPIEZA_ANCHO = Pattern.compile("^[“‘…—]*[" + ANCHOS + "]");

    private Lineas() {
    }

    /** Varios trozos en uno, con un espacio entre ellos salvo en medio de un texto en chino o japonés (ver Lineas.php). */
    public static String unir(List<String> trozos) {
        StringBuilder unido = new StringBuilder();
        String anterior = null;
        for (String trozo : trozos) {
            if (anterior != null && !(TERMINA_ANCHO.matcher(anterior).find() && EMPIEZA_ANCHO.matcher(trozo).find())) {
                unido.append(' ');
            }
            unido.append(trozo);
            anterior = trozo;
        }
        return unido.toString();
    }

    /** El texto sin los espacios de los lados, también los de Unicode, como «　» en chino y japonés (ver Lineas.php). */
    public static String recortar(String texto) {
        return ESPACIOS_DE_LOS_LADOS.matcher(texto).replaceAll("");
    }

    /** El texto sin los signos que no se ven y parten las palabras al buscarlas, como el guion opcional (ver Lineas.php). */
    static String sinInvisibles(String texto) {
        return INVISIBLES.matcher(texto).replaceAll("");
    }

    /** El texto sin la coma, el punto y coma o los dos puntos en que quedó al cortarlo. */
    static String sinPausaFinal(String texto) {
        return PAUSA_FINAL.matcher(texto).replaceAll("");
    }

    /** Si un texto es solo un adorno que separa escenas: «* * *», «# # #», «———» (ver Lineas.php). */
    static boolean esAdorno(String texto) {
        return ADORNO.matcher(texto).matches();
    }

    /** Las líneas de un texto, con cualquier salto de línea (CRLF, LF o CR). */
    public static List<String> de(String texto) {
        return List.of(texto.split("\r\n|\n|\r", -1));
    }

    /** Las líneas que no están vacías ni empiezan con «#» (sin recortarlas). */
    public static List<String> utiles(String texto) {
        List<String> utiles = new ArrayList<>();
        for (String linea : de(texto)) {
            String sinSangria = recortar(linea);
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
