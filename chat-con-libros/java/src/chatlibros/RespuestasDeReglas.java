package chatlibros;

import java.util.ArrayList;
import java.util.List;

/**
 * Port de src/Chat/RespuestasDeReglas.php: lo que se contesta sin buscar en el contenido (vacía, saludo, ayuda,
 * autor, título y resumen), en el idioma en que se entendió la pregunta.
 */
final class RespuestasDeReglas {
    private final Libro libro;
    private final Idioma delLibro;
    private final List<String> temas;

    RespuestasDeReglas(Libro libro, Idioma delLibro, List<String> temas) {
        this.libro = libro;
        this.delLibro = delLibro;
        this.temas = temas;
    }

    /**
     * La respuesta si la pregunta es de las que se contestan con reglas (vacía, saludo, ayuda,
     * autor, título o resumen), en el idioma del libro; null si hay que buscar en el contenido.
     */
    String intencion(String pregunta) {
        if (Lineas.recortar(pregunta).isEmpty()) {
            return delLibro.mensaje("vacia");
        }
        if (Lineas.recortar(pregunta).toLowerCase(java.util.Locale.ROOT).matches("/(original|moderno)")) {
            // La paráfrasis y sus estilos son de PHP (libros largos en español); aquí nunca están.
            return delLibro.mensaje("estilo.no-disponible");
        }
        // Se entiende en el idioma del libro; si no, en el de la pregunta y, si no, en cualquiera de los 9
        // («hola» a un libro en inglés es un saludo) y se responde en el idioma en que se entendió.
        for (Idioma idioma : idiomasParaEntender(pregunta)) {
            String clave = idioma.intencion(pregunta, libro.titulo() + " " + libro.autor());
            if (clave != null) {
                return contestar(idioma, clave);
            }
        }
        return null;
    }

    /** La respuesta de una pregunta de reglas («saludo», «autor»…), en el idioma dado. */
    private String contestar(Idioma idioma, String clave) {
        String[] datos = {"titulo", libro.titulo(), "autor", libro.autor()};
        return switch (clave) {
            case "saludo" -> idioma.mensaje("saludo", datos);
            case "ayuda" -> idioma.mensaje("ayuda", datos);
            case "autor" -> idioma.mensaje("autor", datos);
            case "titulo" -> idioma.mensaje("titulo", datos);
            default -> resumen(idioma);
        };
    }

    /** El idioma del libro, el de la pregunta (si se reconoce y es otro) y los demás, en ese orden. */
    private List<Idioma> idiomasParaEntender(String pregunta) {
        List<Idioma> orden = new ArrayList<>();
        orden.add(delLibro);
        Idioma deLaPregunta = idiomaDeLaPregunta(pregunta);
        if (!deLaPregunta.codigo().equals(delLibro.codigo())) {
            orden.add(deLaPregunta);
        }
        for (Idioma idioma : Idioma.todos()) {
            if (orden.stream().noneMatch(o -> o.codigo().equals(idioma.codigo()))) {
                orden.add(idioma);
            }
        }
        return orden;
    }

    /** El idioma en que parece estar escrita la pregunta; el del libro si no se reconoce, o si es dudoso. */
    Idioma idiomaDeLaPregunta(String pregunta) {
        return DetectorDeIdioma.deLaPregunta(pregunta, delLibro);
    }

    private String resumen(Idioma idioma) {
        String separador = idioma.mensaje("separador") + idioma.espacio();
        String lista = temas.isEmpty() ? idioma.mensaje("resumen.sin-temas") : String.join(separador, temas);
        String primero = libro.pasajes().isEmpty() ? "" : libro.pasajes().get(0).texto();
        String inicio = primero.isEmpty() ? "" : idioma.mensaje("resumen.inicio", "texto", Conversador.extracto(primero, 300));
        return idioma.mensaje("resumen", "titulo", libro.titulo(), "autor", libro.autor(), "temas", lista, "inicio", inicio);
    }
}
