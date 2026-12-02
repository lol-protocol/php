package chatlibros;

import java.util.List;

/**
 * Port de src/Normaliza.php: atajos para normalizar un texto sin tener a mano un Idioma. Lo que depende del idioma
 * lo hace Idioma (por defecto, el español); lo que no —minúsculas y letras sin marcas— es Plegado.
 */
public final class Normaliza {
    private Normaliza() {
    }

    /** Minúsculas y sin acentos ni otras marcas (ñ pasa a n, ß a ss). */
    public static String texto(String s) {
        return Plegado.plegar(s);
    }

    /** Palabras tal como se leen (sin acentos, en minúsculas), sin las vacías del idioma (español por defecto). */
    public static List<String> palabras(String s) {
        return Idioma.cargar("es").palabras(s);
    }

    public static List<String> palabras(String s, Idioma idioma) {
        return idioma.palabras(s);
    }

    /** Términos de búsqueda: las palabras con la raíz aplicada. */
    public static List<String> terminos(String s) {
        return Idioma.cargar("es").terminos(s);
    }

    public static List<String> terminos(String s, Idioma idioma) {
        return idioma.terminos(s);
    }

    /** La raíz de una palabra ya normalizada (español por defecto). */
    public static String raiz(String palabra) {
        return Idioma.cargar("es").raiz(palabra);
    }
}
