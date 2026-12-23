package chatlibros;

import java.util.ArrayList;
import java.util.List;

/**
 * Port de src/Chat/RespuestasDeReglas.php: lo que se contesta sin buscar en el contenido (vacía, saludo, ayuda,
 * autor, título y resumen), en el idioma en que se entendió la pregunta.
 */
final class RespuestasDeReglas {
    private final Libro libro;
    private final Idioma idioma;
    private final List<String> temas;

    RespuestasDeReglas(Libro libro, Idioma idioma, List<String> temas) {
        this.libro = libro;
        this.idioma = idioma;
        this.temas = temas;
    }

    /**
     * La respuesta si la pregunta es de las que se contestan con reglas (vacía, saludo, ayuda,
     * autor, título o resumen), en el idioma del libro; null si hay que buscar en el contenido.
     */
    String intencion(String pregunta) {
        if (Lineas.recortar(pregunta).isEmpty()) {
            return idioma.mensaje("vacia");
        }
        if (Lineas.recortar(pregunta).toLowerCase(java.util.Locale.ROOT).matches("/(original|moderno)")) {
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
    Idioma idiomaDeLaPregunta(String pregunta) {
        Idioma detectado = DetectorDeIdioma.detectar(pregunta, idioma);
        return detectado.codigo().equals(Idioma.GENERICO) ? idioma : detectado;
    }

    private String resumen(Idioma idioma) {
        String separador = idioma.mensaje("separador") + (idioma.escritura().equals("cjk") ? "" : " ");
        String lista = temas.isEmpty() ? idioma.mensaje("resumen.sin-temas") : String.join(separador, temas);
        String primero = libro.pasajes().isEmpty() ? "" : libro.pasajes().get(0).texto();
        String inicio = primero.isEmpty() ? "" : idioma.mensaje("resumen.inicio", "texto", Conversador.extracto(primero, 300));
        return idioma.mensaje("resumen", "titulo", libro.titulo(), "autor", libro.autor(), "temas", lista, "inicio", inicio);
    }
}
