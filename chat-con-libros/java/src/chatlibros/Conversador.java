package chatlibros;

import java.util.ArrayList;
import java.util.HashMap;
import java.util.List;
import java.util.Map;
import java.util.stream.Collectors;

/**
 * Port de src/Chat/Conversador.php: responde citando pasajes del libro, sin generar texto nuevo, en el idioma del libro.
 * La búsqueda para libros largos (ventanas, título del capítulo, dos pasos) y la paráfrasis son solo de PHP.
 */
public final class Conversador {
    /** Puntaje coseno mínimo para citar un pasaje. */
    public static final double UMBRAL = 0.10;
    /** Cuántos pasajes se citan como mucho. */
    public static final int MAX_CITAS = 2;

    /** Un pasaje citado: capítulo, texto y puntaje coseno. */
    public record Cita(String capitulo, String texto, double puntaje) {
    }

    private final Libro libro;
    private final Idioma idioma;
    private final BuscadorDePasajes buscador;
    private final RespuestasDeReglas reglas;

    public Conversador(Libro libro) {
        this(libro, null);
    }

    public Conversador(Libro libro, Sinonimos sinonimos) {
        this.libro = libro;
        this.idioma = Idioma.cargar(libro.idioma());
        List<List<String>> terminosPorPasaje = new ArrayList<>();
        Map<String, Integer> cuenta = new HashMap<>();
        Map<String, Map<String, Integer>> escritas = new HashMap<>();
        for (Pasaje pasaje : libro.pasajes()) {
            terminosPorPasaje.add(idioma.terminos(pasaje.texto()));
            // Para mostrar los temas se cuenta la palabra tal como está escrita, no su raíz.
            for (String[] forma : idioma.formas(pasaje.texto())) {
                // En chino y japonés, los pares de caracteres (los de uno solo no dicen nada).
                if (idioma.escritura().equals("cjk") && forma[0].codePointCount(0, forma[0].length()) < 2) {
                    continue;
                }
                cuenta.merge(forma[0], 1, Integer::sum);
                escritas.computeIfAbsent(forma[0], k -> new HashMap<>()).merge(forma[1], 1, Integer::sum);
            }
        }
        List<String> temas = cuenta.entrySet().stream()
                .sorted((a, b) -> {
                    int porVeces = Integer.compare(b.getValue(), a.getValue());
                    return porVeces != 0 ? porVeces : a.getKey().compareTo(b.getKey());
                })
                .limit(5)
                .map(e -> escritas.get(e.getKey()).entrySet().stream()
                        // Se muestra la forma escrita más usada (a igual uso, la primera por orden alfabético).
                        .min((x, y) -> {
                            int porUso = Integer.compare(y.getValue(), x.getValue());
                            return porUso != 0 ? porUso : x.getKey().compareTo(y.getKey());
                        })
                        .get().getKey())
                .collect(Collectors.toList());
        this.buscador = new BuscadorDePasajes(libro, idioma, new Indice(terminosPorPasaje), sinonimos);
        this.reglas = new RespuestasDeReglas(libro, idioma, temas);
    }

    public Libro libro() {
        return libro;
    }

    public String responder(String pregunta) {
        String respuesta = intencion(pregunta);
        return respuesta != null ? respuesta : citar(pregunta);
    }

    /**
     * La respuesta si la pregunta es de las que se contestan con reglas (vacía, saludo, ayuda,
     * autor, título o resumen), en el idioma del libro; null si hay que buscar en el contenido.
     */
    public String intencion(String pregunta) {
        return reglas.intencion(pregunta);
    }

    /**
     * Los pasajes del libro que más se parecen a la pregunta (con sus sinónimos), del más
     * parecido al menos, y solo los que pasan el umbral.
     */
    public List<Cita> pasajesPara(String pregunta, int max) {
        return buscador.pasajesPara(pregunta, max);
    }

    /** Los términos con que se busca una pregunta (ver BuscadorDePasajes). */
    public List<String> terminosParaBuscar(String pregunta) {
        return buscador.terminosParaBuscar(pregunta);
    }

    /** Cuántos términos de búsqueda tiene una pregunta. */
    public int cantidadDeTerminos(String pregunta) {
        return buscador.cantidadDeTerminos(pregunta);
    }

    /** El mensaje de «no encuentro eso», en el idioma de la pregunta (o del libro, si no se dice la pregunta). */
    public String noEncuentro() {
        return noEncuentro("");
    }

    public String noEncuentro(String pregunta) {
        Idioma i = pregunta.isEmpty() ? idioma : reglas.idiomaDeLaPregunta(pregunta);
        return i.mensaje("no-encuentro", "titulo", libro.titulo());
    }

    private String citar(String pregunta) {
        List<Cita> citas = pasajesPara(pregunta, MAX_CITAS);
        if (citas.isEmpty()) {
            return noEncuentro(pregunta);
        }
        List<String> lineas = new ArrayList<>();
        lineas.add(reglas.idiomaDeLaPregunta(pregunta).mensaje("cita.cabecera"));
        for (Cita cita : citas) {
            lineas.add("— [" + cita.capitulo() + "] «" + extracto(cita.texto(), 350) + "»");
        }
        return String.join("\n\n", lineas);
    }

    /** Corta un texto en el último espacio antes de max caracteres y agrega «…». */
    public static String extracto(String texto, int max) {
        if (texto.length() <= max) {
            return texto;
        }
        String corte = texto.substring(0, max);
        int espacio = corte.lastIndexOf(' ');
        if (espacio >= 0 && espacio > max * 0.6) {
            corte = corte.substring(0, espacio);
        }
        int fin = corte.length();
        while (fin > 0 && " ,;:".indexOf(corte.charAt(fin - 1)) >= 0) {
            fin--;
        }
        return corte.substring(0, fin) + "…";
    }
}
