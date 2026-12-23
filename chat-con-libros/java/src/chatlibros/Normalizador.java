package chatlibros;

import java.io.IOException;
import java.nio.ByteBuffer;
import java.nio.charset.CharacterCodingException;
import java.nio.charset.Charset;
import java.nio.charset.CodingErrorAction;
import java.nio.charset.StandardCharsets;
import java.nio.file.Files;
import java.nio.file.Path;
import java.util.List;

/**
 * Port de src/Texto/Normalizador.php: atajos para normalizar un texto sin tener a mano un Idioma. Lo que depende del idioma
 * lo hace Idioma (por defecto, el español); lo que no —minúsculas y letras sin marcas— es Plegado.
 */
public final class Normalizador {
    private Normalizador() {
    }

    /**
     * Port de Normalizador::aUtf8: el contenido de un archivo de texto como String, sea UTF-16 (con su
     * marca de orden de bytes), UTF-8 con o sin marca o, si los bytes no son UTF-8 válido,
     * Windows-1252. Sin esto, un .txt que no era UTF-8 hacía fallar a Java con MalformedInputException.
     */
    public static String aUtf8(byte[] bytes) {
        if (bytes.length >= 2 && (bytes[0] & 0xFF) == 0xFF && (bytes[1] & 0xFF) == 0xFE) {
            return new String(bytes, 2, bytes.length - 2, StandardCharsets.UTF_16LE);
        }
        if (bytes.length >= 2 && (bytes[0] & 0xFF) == 0xFE && (bytes[1] & 0xFF) == 0xFF) {
            return new String(bytes, 2, bytes.length - 2, StandardCharsets.UTF_16BE);
        }
        int desde = bytes.length >= 3 && (bytes[0] & 0xFF) == 0xEF && (bytes[1] & 0xFF) == 0xBB && (bytes[2] & 0xFF) == 0xBF ? 3 : 0;
        try {
            return StandardCharsets.UTF_8.newDecoder()
                    .onMalformedInput(CodingErrorAction.REPORT)
                    .onUnmappableCharacter(CodingErrorAction.REPORT)
                    .decode(ByteBuffer.wrap(bytes, desde, bytes.length - desde))
                    .toString();
        } catch (CharacterCodingException e) {
            return new String(bytes, desde, bytes.length - desde, Charset.forName("windows-1252"));
        }
    }

    /**
     * Port de Normalizador::leer: el texto de un archivo como String (ver aUtf8); null si no es un archivo. Lo repetían
     * Libro, Sinonimos y Equivalencias.
     */
    public static String leer(Path ruta) throws IOException {
        return Files.isRegularFile(ruta) ? aUtf8(Files.readAllBytes(ruta)) : null;
    }

    /** Minúsculas y sin acentos ni otras marcas (ñ pasa a n, ß a ss). */
    public static String texto(String texto) {
        return Plegado.plegar(texto);
    }

    /** Palabras tal como se leen (sin acentos, en minúsculas), sin las vacías del idioma (español por defecto). */
    public static List<String> palabras(String texto) {
        return Idioma.predeterminado().palabras(texto);
    }

    public static List<String> palabras(String texto, Idioma idioma) {
        return idioma.palabras(texto);
    }

    /** Términos de búsqueda: las palabras con la raíz aplicada. */
    public static List<String> terminos(String texto) {
        return Idioma.predeterminado().terminos(texto);
    }

    public static List<String> terminos(String texto, Idioma idioma) {
        return idioma.terminos(texto);
    }

    /** La raíz de una palabra ya normalizada (español por defecto). */
    public static String raiz(String palabra) {
        return Idioma.predeterminado().raiz(palabra);
    }
}
