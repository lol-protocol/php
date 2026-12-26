package chatlibros;

import java.util.ArrayList;
import java.util.LinkedHashSet;
import java.util.List;
import java.util.Set;
import java.util.regex.Pattern;

/**
 * Port de src/Libros/Ventanas.php: parte los párrafos de un libro largo en ventanas de unas pocas oraciones que se
 * solapan. Cada ventana conserva el capítulo de su párrafo.
 */
final class Ventanas {
    /** Corta después de «. ? ! …» (y del cierre de comillas o paréntesis, también los del alemán y el francés: ver Ventanas.php) si sigue una mayúscula o un signo de apertura; y en chino y japonés, después de «。！？». */
    private static final Pattern ORACIONES = Pattern.compile(
            "(?<=[.?!…]|[.?!…][»«\"”“’‘)\\]]|[.?!…]\\s»)\\s+(?=[\\p{Lu}¿¡«\"“‘„‚(—–-]|»\\p{L})|(?<=[。！？]|[。！？][」』”）])(?![」』”）。！？])(?=\\S)",
            Pattern.UNICODE_CHARACTER_CLASS);

    private Ventanas() {
    }

    /** Las oraciones de un texto. */
    static List<String> oraciones(String texto) {
        List<String> salida = new ArrayList<>();
        boolean sigue = false;
        for (String parte : ORACIONES.split(Lineas.recortar(texto), -1)) {
            String o = Lineas.recortar(parte);
            if (o.isEmpty()) {
                continue;
            }
            if (sigue) {
                salida.set(salida.size() - 1, salida.get(salida.size() - 1) + " " + o);
            } else {
                salida.add(o);
            }
            sigue = abreviaturaAlFinal().matcher(o).find();
        }
        return salida;
    }

    private static Pattern abreviaturas;

    /** Un texto que termina en una abreviatura de cualquier perfil o en una inicial: su punto no cierra la oración (ver Ventanas.php). */
    private static synchronized Pattern abreviaturaAlFinal() {
        if (abreviaturas == null) {
            Set<String> todas = new LinkedHashSet<>();
            for (Idioma i : Idioma.todos()) {
                todas.addAll(i.frases("abreviaturas"));
            }
            abreviaturas = Pattern.compile("(?<![\\p{L}\\p{M}\\p{N}])(?:(?!I)\\p{Lu}|" + String.join("|", todas) + ")\\.\\z");
        }
        return abreviaturas;
    }

    /** Un párrafo de menos de {@code corto} caracteres se une con el siguiente del mismo capítulo. */
    static List<Pasaje> unirCortos(List<Pasaje> parrafos, int corto) {
        if (corto <= 0) {
            return parrafos;
        }
        List<Pasaje> salida = new ArrayList<>();
        Pasaje pendiente = null;
        for (Pasaje p : parrafos) {
            if (pendiente != null && pendiente.capitulo().equals(p.capitulo())) {
                p = new Pasaje(p.capitulo(), Lineas.unir(List.of(pendiente.texto(), p.texto())));
            } else if (pendiente != null) {
                salida.add(pendiente);
            }
            pendiente = null;
            if (Idioma.largo(p.texto()) < corto) {
                pendiente = p;
                continue;
            }
            salida.add(p);
        }
        if (pendiente != null) {
            salida.add(pendiente);
        }
        return salida;
    }

    /** Ventanas de {@code tamano} oraciones que avanzan de {@code tamano - solape}; un párrafo corto es una sola ventana. */
    static List<Pasaje> partir(List<Pasaje> parrafos, int tamano, int solape, int corto) {
        tamano = Math.max(1, tamano);
        int paso = Math.max(1, tamano - solape);
        List<Pasaje> ventanas = new ArrayList<>();
        for (Pasaje p : unirCortos(parrafos, corto)) {
            List<String> o = oraciones(p.texto());
            if (o.size() <= tamano) {
                ventanas.add(p);
                continue;
            }
            for (int k = 0; k < o.size(); k += paso) {
                ventanas.add(new Pasaje(p.capitulo(), Lineas.unir(o.subList(k, Math.min(o.size(), k + tamano)))));
                if (k + tamano >= o.size()) {
                    break;
                }
            }
        }
        return ventanas;
    }
}
