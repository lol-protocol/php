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
        String resto = sinSaludo(idioma, pregunta);
        if (!resto.equals(pregunta)) {
            if (esSoloSaludo(idioma, resto)) {
                return "saludo";
            }
            pregunta = resto; // «Hola, ¿quién es el autor?» pregunta por el autor
        }
        String q = Idioma.NO_LETRAS.matcher(idioma.normalizar(pregunta)).replaceAll(" ").trim();
        if (q.isEmpty()) {
            return null;
        }
        boolean cjk = idioma.esCjk();
        String texto = cjk ? q.replace(" ", "") : " " + q + " ";
        if (coincide(idioma, "intencion.ayuda.contiene", false, texto, cjk)) {
            return "ayuda";
        }
        if (coincide(idioma, "intencion.autor.contiene", false, texto, cjk)) {
            return "autor";
        }
        if (coincide(idioma, "intencion.titulo.contiene", false, texto, cjk)) {
            return "titulo";
        }
        if (coincide(idioma, "intencion.resumen.inicio", true, texto, cjk) || coincide(idioma, "intencion.resumen.contiene", false, texto, cjk)) {
            return "resumen";
        }
        return null;
    }

    /** La pregunta sin el saludo con que empieza; igual si no saluda (ver Intenciones.php). */
    static String sinSaludo(Idioma idioma, String pregunta) {
        List<String> frases = new ArrayList<>(idioma.frases("intencion.saludo.inicio"));
        frases.sort(Comparator.comparingInt((String f) -> Idioma.largo(f)).reversed()); // «buenas noches» antes que «buenas»
        for (String frase : frases) {
            Matcher m = Pattern.compile(idioma.esCjk()
                    ? "^[^\\p{L}\\p{N}]*(?:[\\p{L}\\p{N}]\\p{M}*){" + Idioma.largo(frase) + "}"
                    : "^[^\\p{L}\\p{N}]*(?:[\\p{L}\\p{M}\\p{N}]+(?:[^\\p{L}\\p{M}\\p{N}]+|\\z)){" + frase.split(" ").length + "}").matcher(pregunta);
            if (m.find() && Idioma.NO_LETRAS.matcher(idioma.normalizar(m.group())).replaceAll(" ").trim().equals(frase)) {
                return sinSaludo(idioma, pregunta.substring(m.end()));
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
            String f = cjk ? frase.replace(" ", "") : " " + frase + " ";
            if (alInicio ? texto.startsWith(f) : texto.contains(f)) {
                return true;
            }
        }
        return false;
    }
}
