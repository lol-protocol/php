package chatlibros;

import java.util.ArrayList;
import java.util.Comparator;
import java.util.List;
import java.util.regex.Matcher;
import java.util.regex.Pattern;

/** Port de src/Texto/Intenciones.php: qué se le está diciendo al libro, según las frases del perfil del idioma. */
final class Intenciones {
    /** Sin signo de pregunta, desde cuántos términos lo que sigue a un saludo es una consulta (ver Intenciones.php). */
    private static final int TERMINOS = 3;
    private static final int TERMINOS_CJK = 9;

    private Intenciones() {
    }

    /** «saludo», «ayuda», «autor», «titulo» o «resumen» si la pregunta se contesta con reglas; si no, null. */
    static String de(Idioma idioma, String pregunta) {
        return de(idioma, pregunta, "");
    }

    /** Con el título y el autor del libro: «resumen del Quijote» pide el del libro entero. */
    static String de(Idioma idioma, String pregunta, String nombres) {
        String resto = sinSaludo(idioma, pregunta);
        String clave = deReglas(idioma, resto, nombres); // «Hola, ¿quién es el autor?» pregunta por el autor
        if (clave == null) {
            clave = deReglas(idioma, sinSeguimiento(idioma, resto), nombres); // «¿Y un resumen?»
        }
        return clave == null && !resto.equals(pregunta) && esSoloSaludo(idioma, resto) ? "saludo" : clave;
    }

    /** Como «de», con la pregunta ya sin saludo. */
    private static String deReglas(Idioma idioma, String pregunta, String nombres) {
        String q = Idioma.NO_LETRAS.matcher(idioma.normalizar(pregunta)).replaceAll(" ").trim();
        if (q.isEmpty()) {
            return null;
        }
        boolean cjk = idioma.esCjk();
        String texto = comparable(q, cjk);
        if (coincide(idioma, "intencion.ayuda.contiene", false, texto, cjk)) {
            return "ayuda";
        }
        if (coincide(idioma, "intencion.autor.contiene", false, texto, cjk)) {
            return "autor";
        }
        if (coincide(idioma, "intencion.titulo.contiene", false, texto, cjk)) {
            return "titulo";
        }
        if (pideResumenDelLibro(idioma, pregunta, nombres) || coincide(idioma, "intencion.resumen.contiene", false, texto, cjk)) {
            return "resumen";
        }
        return null;
    }

    /** La pregunta sin el saludo con que empieza; igual si no saluda (ver Intenciones.php). */
    static String sinSaludo(Idioma idioma, String pregunta) {
        return sinComienzo(idioma, pregunta, "intencion.saludo.inicio");
    }

    /** Lo que hay que buscar: la pregunta sin saludo ni «resumen de…», que no son palabras del libro. */
    static String loQueSeBusca(Idioma idioma, String pregunta) {
        String sin = sinSaludo(idioma, pregunta);
        String peticion = sinSeguimiento(idioma, sin); // «¿Y un resumen de la carta?»
        String tema = sinComienzo(idioma, peticion, "intencion.resumen.inicio");
        return tema.equals(peticion) || idioma.terminos(tema).isEmpty() ? sin : tema;
    }

    /** Si empieza como quien sigue con lo anterior: «¿Y la hermana?» (ver Intenciones.php). */
    static boolean sigueLaAnterior(Idioma idioma, String pregunta) {
        return !sinSeguimiento(idioma, pregunta).equals(pregunta);
    }

    /** La pregunta sin el «y», «entonces»… con que sigue a la anterior (ver Intenciones.php). */
    static String sinSeguimiento(Idioma idioma, String pregunta) {
        return sinComienzo(idioma, pregunta, "intencion.seguimiento.inicio");
    }

    /** «Resumen» o «¿De qué trata esta novela?», pero no «resumen de la carta» (ver Intenciones.php). */
    private static boolean pideResumenDelLibro(Idioma idioma, String pregunta, String nombres) {
        String tema = sinComienzo(idioma, pregunta, "intencion.resumen.inicio");
        if (tema.equals(pregunta)) {
            return false;
        }
        boolean cjk = idioma.esCjk();
        tema = comparable(Idioma.NO_LETRAS.matcher(idioma.normalizar(tema)).replaceAll(" ").trim(), cjk);
        for (String palabra : deMayorAMenor(idioma.frases("intencion.resumen.libro"))) {
            tema = tema.replace(comparable(palabra, cjk), cjk ? "" : " ");
        }
        return idioma.terminos(nombres).containsAll(idioma.terminos(tema));
    }

    /** Con un espacio a cada lado, para no acertar a media palabra; en chino y japonés, sin espacios. */
    private static String comparable(String texto, boolean cjk) {
        return cjk ? texto.replace(" ", "") : " " + texto + " ";
    }

    /** La más larga primero: «buenas noches» antes que «buenas». */
    private static List<String> deMayorAMenor(List<String> frases) {
        List<String> orden = new ArrayList<>(frases);
        orden.sort(Comparator.comparingInt((String f) -> Idioma.largo(f)).reversed());
        return orden;
    }

    /** La pregunta sin las frases de la clave con que empieza. */
    private static String sinComienzo(Idioma idioma, String pregunta, String clave) {
        for (String frase : deMayorAMenor(idioma.frases(clave))) {
            Matcher m = Pattern.compile(idioma.esCjk()
                    ? "^[^\\p{L}\\p{N}]*(?:[\\p{L}\\p{N}]\\p{M}*){" + Idioma.largo(frase) + "}"
                    : "^[^\\p{L}\\p{N}]*(?:[\\p{L}\\p{M}\\p{N}]+(?:[^\\p{L}\\p{M}\\p{N}]+|\\z)){" + frase.split(" ").length + "}").matcher(pregunta);
            if (m.find() && Idioma.NO_LETRAS.matcher(idioma.normalizar(m.group())).replaceAll(" ").trim().equals(frase)) {
                return sinComienzo(idioma, pregunta.substring(m.end()), clave);
            }
        }
        return pregunta;
    }

    /** Si lo que sigue a un saludo no pregunta nada del libro: «Hola», «Hola, Ana», «Hola, ¿cómo estás?». */
    private static boolean esSoloSaludo(Idioma idioma, String resto) {
        boolean pregunta = resto.chars().anyMatch(c -> "?¿？".indexOf(c) >= 0);
        return idioma.terminos(resto).size() < (pregunta ? 1 : idioma.esCjk() ? TERMINOS_CJK : TERMINOS);
    }

    private static boolean coincide(Idioma idioma, String clave, boolean alInicio, String texto, boolean cjk) {
        for (String frase : idioma.frases(clave)) {
            String f = comparable(frase, cjk);
            if (alInicio ? texto.startsWith(f) : texto.contains(f)) {
                return true;
            }
        }
        return false;
    }
}
