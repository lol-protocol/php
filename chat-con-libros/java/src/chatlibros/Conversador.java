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
    private final Sinonimos sinonimos;
    private final Indice indice;
    private final List<String> temas;
    private final Idioma idioma;

    public Conversador(Libro libro) {
        this(libro, null);
    }

    public Conversador(Libro libro, Sinonimos sinonimos) {
        this.libro = libro;
        this.sinonimos = sinonimos;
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
        this.indice = new Indice(terminosPorPasaje);

        this.temas = cuenta.entrySet().stream()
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
        if (pregunta.trim().isEmpty()) {
            return idioma.mensaje("vacia");
        }
        if (pregunta.trim().toLowerCase(java.util.Locale.ROOT).matches("/(original|moderno)")) {
            // La paráfrasis y sus estilos son de PHP (libros largos en español); aquí nunca están.
            return idioma.mensaje("estilo.no-disponible");
        }
        // Se entiende en el idioma del libro; si no, en el de la pregunta y, si no, en cualquiera de los 9
        // («hola» a un libro en inglés es un saludo) y se responde en el idioma en que se entendió.
        for (Idioma i : idiomasParaEntender(pregunta)) {
            String clave = i.intencion(pregunta);
            if (clave != null) {
                return contestar(i, clave);
            }
        }
        return null;
    }

    /** La respuesta de una pregunta de reglas («saludo», «autor»…), en el idioma i. */
    private String contestar(Idioma i, String clave) {
        String[] datos = {"titulo", libro.titulo(), "autor", libro.autor()};
        return switch (clave) {
            case "saludo" -> i.mensaje("saludo", datos);
            case "ayuda" -> i.mensaje("ayuda", datos);
            case "autor" -> i.mensaje("autor", datos);
            case "titulo" -> i.mensaje("titulo", datos);
            default -> resumen(i);
        };
    }

    /** El idioma del libro, el de la pregunta (si se reconoce y es otro) y los demás, en ese orden. */
    private List<Idioma> idiomasParaEntender(String pregunta) {
        List<Idioma> orden = new ArrayList<>();
        orden.add(idioma);
        Idioma de = idiomaDeLaPregunta(pregunta);
        if (!de.codigo().equals(idioma.codigo())) {
            orden.add(de);
        }
        for (Idioma i : Idioma.todos()) {
            if (orden.stream().noneMatch(o -> o.codigo().equals(i.codigo()))) {
                orden.add(i);
            }
        }
        return orden;
    }

    /** El idioma en que parece estar escrita la pregunta; el del libro si no se reconoce, o si es dudoso. */
    private Idioma idiomaDeLaPregunta(String pregunta) {
        Idioma detectado = Idioma.detectar(pregunta, idioma);
        return detectado.codigo().equals(Idioma.GENERICO) ? idioma : detectado;
    }

    /**
     * Los pasajes del libro que más se parecen a la pregunta (con sus sinónimos), del más
     * parecido al menos, y solo los que pasan el umbral.
     */
    public List<Cita> pasajesPara(String pregunta, int max) {
        List<String> terminos = terminosParaBuscar(pregunta);
        List<Cita> citas = new ArrayList<>();
        for (Indice.Resultado r : indice.buscar(terminos, max)) {
            if (r.puntaje() < UMBRAL) {
                continue;
            }
            Pasaje pasaje = libro.pasajes().get(r.pasaje());
            citas.add(new Cita(pasaje.capitulo(), pasaje.texto(), r.puntaje()));
        }
        return citas;
    }

    /**
     * Los términos con que se busca una pregunta: los suyos en el idioma del libro, los que el diccionario de equivalencias
     * da si está en otro idioma, y los sinónimos de unos y otros.
     */
    public List<String> terminosParaBuscar(String pregunta) {
        List<String> terminos = new ArrayList<>(idioma.terminos(pregunta));
        for (Idioma de : Idioma.candidatas(pregunta, idioma)) {
            for (String t : Equivalencias.estandar().traducir(de.terminos(pregunta), de.codigo(), idioma.codigo())) {
                if (!terminos.contains(t)) {
                    terminos.add(t);
                }
            }
        }
        return sinonimos != null ? sinonimos.expandir(terminos) : terminos;
    }

    /** Cuántos términos de búsqueda tiene una pregunta. */
    public int cantidadDeTerminos(String pregunta) {
        return idioma.terminos(pregunta).size();
    }

    /** El mensaje de «no encuentro eso», en el idioma de la pregunta (o del libro, si no se dice la pregunta). */
    public String noEncuentro() {
        return noEncuentro("");
    }

    public String noEncuentro(String pregunta) {
        Idioma i = pregunta.isEmpty() ? idioma : idiomaDeLaPregunta(pregunta);
        return i.mensaje("no-encuentro", "titulo", libro.titulo());
    }

    private String resumen(Idioma idioma) {
        String separador = idioma.mensaje("separador") + (idioma.escritura().equals("cjk") ? "" : " ");
        String temas = this.temas.isEmpty() ? idioma.mensaje("resumen.sin-temas") : String.join(separador, this.temas);
        String primero = libro.pasajes().isEmpty() ? "" : libro.pasajes().get(0).texto();
        String inicio = primero.isEmpty() ? "" : idioma.mensaje("resumen.inicio", "texto", extracto(primero, 300));
        return idioma.mensaje("resumen", "titulo", libro.titulo(), "autor", libro.autor(), "temas", temas, "inicio", inicio);
    }

    private String citar(String pregunta) {
        List<Cita> citas = pasajesPara(pregunta, MAX_CITAS);
        if (citas.isEmpty()) {
            return noEncuentro(pregunta);
        }
        List<String> lineas = new ArrayList<>();
        lineas.add(idiomaDeLaPregunta(pregunta).mensaje("cita.cabecera"));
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
