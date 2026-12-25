package chatlibros;

import java.util.ArrayList;
import java.util.HashSet;
import java.util.LinkedHashSet;
import java.util.List;
import java.util.Set;

/**
 * Port de src/Chat/TerminosDeLaPregunta.php: de una pregunta a los términos con que se busca en el libro (sus palabras, los
 * sinónimos y, si puede estar en otro idioma, sus traducciones).
 */
record TerminosDeLaPregunta(Idioma idioma, Sinonimos sinonimos) {
    /** Las palabras de la pregunta como las lee el idioma del libro, sin saludo ni «resumen de…». */
    private List<String> propios(String pregunta) {
        String sin = Intenciones.loQueSeBusca(idioma, pregunta);
        return idioma.terminos(Intenciones.loQueSeBusca(DetectorDeIdioma.deLaPregunta(sin, idioma), sin));
    }

    /** Cuántas palabras con contenido tiene una pregunta. */
    int cuantos(String pregunta) {
        return propios(pregunta).size();
    }

    /** Si la pregunta puede estar en un idioma distinto al del libro. */
    boolean hayQueTraducir(String pregunta) {
        return !DetectorDeIdioma.candidatas(pregunta, idioma).isEmpty();
    }

    /** Cada palabra propia de la pregunta, sin repetir, con sus sinónimos (y sin traducciones). */
    List<List<String>> palabras(String pregunta) {
        List<List<String>> palabras = new ArrayList<>();
        for (String t : new LinkedHashSet<>(propios(pregunta))) {
            palabras.add(sinonimos.expandir(List.of(t)));
        }
        return palabras;
    }

    /**
     * Los términos con que se busca una pregunta: los suyos en el idioma del libro, los que el diccionario de equivalencias
     * da si está en otro idioma, y los sinónimos de unos y otros.
     */
    List<String> todos(String pregunta) {
        List<String> terminos = new ArrayList<>(propios(pregunta));
        for (List<String> traducida : traducciones(pregunta)) {
            for (String t : traducida) {
                if (!terminos.contains(t)) {
                    terminos.add(t);
                }
            }
        }
        return sinonimos.expandir(terminos);
    }

    /** Los mismos términos agrupados por idea: cada palabra con sus sinónimos y traducciones (ver TerminosDeLaPregunta.php). */
    List<List<String>> ideas(String pregunta) {
        List<List<String>> ideas = new ArrayList<>();
        for (String t : propios(pregunta)) {
            ideas.add(List.of(t));
        }
        for (List<String> traducida : traducciones(pregunta)) {
            if (idioma.esCjk()) {
                traducida.forEach(x -> ideas.add(List.of(x)));
            } else {
                ideas.add(traducida);
            }
        }
        Set<String> vistos = new HashSet<>();
        List<List<String>> salida = new ArrayList<>();
        for (List<String> idea : ideas) {
            List<String> nuevos = new ArrayList<>();
            for (String t : sinonimos.expandir(idea)) {
                if (vistos.add(t)) {
                    nuevos.add(t);
                }
            }
            if (!nuevos.isEmpty()) {
                salida.add(nuevos);
            }
        }
        return salida;
    }

    /** Si la pregunta puede estar en otro idioma, lo que el diccionario de equivalencias da para cada una de sus palabras. */
    private List<List<String>> traducciones(String pregunta) {
        List<List<String>> traducciones = new ArrayList<>();
        for (Idioma de : DetectorDeIdioma.candidatas(pregunta, idioma)) {
            for (String t : de.terminos(Intenciones.loQueSeBusca(de, pregunta))) {
                traducciones.add(Equivalencias.estandar().traducir(List.of(t), de.codigo(), idioma.codigo()));
            }
        }
        return traducciones;
    }
}
