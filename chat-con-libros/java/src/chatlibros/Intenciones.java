package chatlibros;

import java.util.ArrayList;
import java.util.Comparator;
import java.util.List;
import java.util.regex.Matcher;
import java.util.regex.Pattern;

/** Port de src/Texto/Intenciones.php: qué se le está diciendo al libro, según las frases del perfil del idioma. */
final class Intenciones {
    /** Desde cuántos términos una pregunta dice por sí sola qué buscar (ver Intenciones.php). */
    private static final int TERMINOS = 3;
    private static final int TERMINOS_CJK = 9;

    private static final Pattern SIGNO_AL_FINAL = Pattern.compile("[^\\s\\p{L}\\p{M}\\p{N}]\\s*\\z", Pattern.UNICODE_CHARACTER_CLASS);
    private static final Pattern SIGNO_AL_COMIENZO = Pattern.compile("^\\s*[^\\s\\p{L}\\p{M}\\p{N}]", Pattern.UNICODE_CHARACTER_CLASS);

    private Intenciones() {
    }

    /** «saludo», «gracias», «despedida», «ayuda», «autor», «titulo» o «resumen» si la pregunta se contesta con reglas; si no, null. */
    static String de(Idioma idioma, String pregunta) {
        return de(idioma, pregunta, "");
    }

    /** Con el título y el autor del libro: «resumen del Quijote» pide el del libro entero. */
    static String de(Idioma idioma, String pregunta, String nombres) {
        String sinHola = sinComienzo(idioma, pregunta, "intencion.saludo.inicio");
        Cortesia cortesia = cortesia(idioma, sinHola);
        String resto = cortesia.resto();
        if (cortesia.clave() != null && soloPalabras(idioma, resto).isEmpty()) {
            return cortesia.clave(); // antes que lo demás: «gracias por la ayuda» no pide ayuda
        }
        String clave = deReglas(idioma, resto, nombres); // «Hola, ¿quién es el autor?» pregunta por el autor
        if (clave == null) {
            clave = deReglas(idioma, sinSeguimiento(idioma, resto), nombres); // «¿Y un resumen?»
        }
        if (clave == null && cortesia.clave() != null && !esPregunta(resto) && esCorta(idioma, idioma.terminos(resto).size() + 1)) {
            return cortesia.clave(); // «Gracias, Ana»
        }
        return clave == null && !sinHola.equals(pregunta) && esSoloSaludo(idioma, resto) ? "saludo" : clave;
    }

    /** Como «de», con la pregunta ya sin saludo. */
    private static String deReglas(Idioma idioma, String pregunta, String nombres) {
        String q = soloPalabras(idioma, pregunta);
        if (q.isEmpty()) {
            return null;
        }
        boolean cjk = idioma.esCjk();
        String texto = comparable(q, cjk);
        for (String clave : List.of("ayuda", "autor", "titulo")) {
            if (pide(idioma, clave, texto, nombres)) {
                return clave;
            }
        }
        if (pideResumenDelLibro(idioma, pregunta, nombres) || contiene(idioma, "intencion.resumen.contiene", texto, cjk)) {
            return "resumen";
        }
        return null;
    }

    /** La pregunta sin el saludo ni las gracias con que empieza; igual si no saluda (ver Intenciones.php). */
    static String sinSaludo(Idioma idioma, String pregunta) {
        return cortesia(idioma, sinComienzo(idioma, pregunta, "intencion.saludo.inicio")).resto();
    }

    /** «gracias», «despedida» o null, y el resto del mensaje. */
    private record Cortesia(String clave, String resto) {
    }

    /** Port de Intenciones::cortesia: si un mensaje da las gracias o se despide, y lo que dice además. */
    private static Cortesia cortesia(Idioma idioma, String mensaje) {
        String clave = null;
        String resto = mensaje;
        String antes;
        do {
            antes = resto;
            for (String tipo : List.of("despedida", "gracias", "cortesia")) {
                String sin = sinComienzo(idioma, resto, "intencion." + tipo + ".inicio");
                if (!sin.equals(resto) && !tipo.equals("cortesia")) {
                    clave = "despedida".equals(clave) ? clave : tipo;
                }
                resto = sin;
            }
        } while (!resto.equals(antes));
        String dicho = mensaje.substring(0, mensaje.length() - resto.length());
        boolean corta = soloPalabras(idioma, resto).isEmpty() || SIGNO_AL_FINAL.matcher(dicho).find() || SIGNO_AL_COMIENZO.matcher(resto).find();
        return clave != null && corta ? new Cortesia(clave, resto) : new Cortesia(null, mensaje);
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
        return soloHablaDelLibro(idioma, comparable(soloPalabras(idioma, tema), idioma.esCjk()), nombres);
    }

    /** Port de Intenciones::pide: si se pide la ayuda, el autor o el título del libro, y no quién escribió la carta. */
    private static boolean pide(Idioma idioma, String clave, String texto, String nombres) {
        boolean cjk = idioma.esCjk();
        for (String f : deMayorAMenor(idioma.frases("intencion." + clave + ".contiene"))) {
            String frase = comparable(f, cjk);
            int donde = texto.indexOf(frase);
            if (donde >= 0 && soloHablaDelLibro(idioma, cjk ? texto : texto.substring(donde + frase.length() - 1), nombres)) {
                return true;
            }
        }
        return contiene(idioma, "intencion." + clave + ".sola", texto, cjk) && soloHablaDelLibro(idioma, texto, clave.equals("ayuda") ? "" : nombres);
    }

    /** Port de Intenciones::soloHablaDelLibro: si solo quedan palabras vacías, del libro entero o de su título y autor. */
    private static boolean soloHablaDelLibro(Idioma idioma, String texto, String nombres) {
        boolean cjk = idioma.esCjk();
        List<String> frases = new ArrayList<>(idioma.frases("intencion.resumen.libro"));
        for (String clave : List.of("ayuda", "autor", "titulo")) {
            frases.addAll(idioma.frases("intencion." + clave + ".contiene"));
            frases.addAll(idioma.frases("intencion." + clave + ".sola"));
        }
        String queda = texto;
        for (String frase : deMayorAMenor(frases)) {
            queda = queda.replace(comparable(frase, cjk), cjk ? "" : " ");
        }
        return idioma.terminos(nombres).containsAll(idioma.terminos(queda));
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
            if (m.find() && soloPalabras(idioma, m.group()).equals(frase)) {
                return sinComienzo(idioma, pregunta.substring(m.end()), clave);
            }
        }
        return pregunta;
    }

    /** Si lo que sigue a un saludo no pregunta nada del libro: «Hola», «Hola, Ana», «Hola, ¿cómo estás?». */
    private static boolean esSoloSaludo(Idioma idioma, String resto) {
        int terminos = idioma.terminos(resto).size();
        return esPregunta(resto) ? terminos == 0 : esCorta(idioma, terminos);
    }

    /** Si esa cantidad de términos es tan poca que sola puede no alcanzar para encontrar nada. */
    static boolean esCorta(Idioma idioma, int terminos) {
        return terminos < (idioma.esCjk() ? TERMINOS_CJK : TERMINOS);
    }

    /** Si el texto trae un signo de pregunta. */
    static boolean esPregunta(String texto) {
        return texto.chars().anyMatch(c -> "?¿？".indexOf(c) >= 0);
    }

    /** La pregunta normalizada, sin signos y con un solo espacio entre palabras. */
    private static String soloPalabras(Idioma idioma, String pregunta) {
        return Idioma.NO_LETRAS.matcher(idioma.normalizar(pregunta)).replaceAll(" ").trim();
    }

    /** Si el texto (ver comparable) contiene alguna de las frases de la clave. */
    private static boolean contiene(Idioma idioma, String clave, String texto, boolean cjk) {
        for (String frase : idioma.frases(clave)) {
            if (texto.contains(comparable(frase, cjk))) {
                return true;
            }
        }
        return false;
    }
}
