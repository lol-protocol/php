package chatlibros;

import java.util.regex.Pattern;

/** Port de src/Texto/Intenciones.php: qué se le está diciendo al libro, según las frases del perfil del idioma. */
final class Intenciones {
    private static final Pattern NO_LETRAS = Pattern.compile("[^\\p{L}\\p{M}\\p{N}]+");

    private Intenciones() {
    }

    /** «saludo», «ayuda», «autor», «titulo» o «resumen» si la pregunta se contesta con reglas; si no, null. */
    static String de(Idioma idioma, String pregunta) {
        String q = NO_LETRAS.matcher(idioma.normalizar(pregunta)).replaceAll(" ").trim();
        if (q.isEmpty()) {
            return null;
        }
        boolean cjk = idioma.escritura().equals("cjk");
        String texto = cjk ? q.replace(" ", "") : " " + q + " ";
        if (coincide(idioma, "intencion.saludo.inicio", true, texto, cjk)) {
            return "saludo";
        }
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
