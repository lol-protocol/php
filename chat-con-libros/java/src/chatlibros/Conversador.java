package chatlibros;

import java.util.ArrayList;
import java.util.List;

/**
 * Port de src/Chat/Conversador.php: responde citando pasajes del libro, sin generar texto nuevo, en el idioma del libro.
 * En un libro largo busca por ventanas de oraciones y en dos pasos, como PHP. La paráfrasis y la caché de términos son solo de PHP.
 */
public final class Conversador {
    /** Puntaje coseno mínimo para citar un pasaje. */
    public static final double UMBRAL = 0.10;
    /** Con menos de esta parte de las palabras de la pregunta en el vocabulario del libro, se calla. */
    public static final double MIN_CONOCIDOS = 0.4;
    /** Si conoce la mitad o menos, en qué parte de los pasajes tiene que estar alguna de ellas para no callar (ver Conversador.php). */
    public static final double MIN_PRESENCIA = 0.002;
    /** Cuántos pasajes se citan como mucho. */
    public static final int MAX_CITAS = 2;
    /** En la búsqueda en dos pasos: cuántos pasajes de los mejores votan por su capítulo. */
    public static final int PASAJES_PARA_CAPITULO = 5;

    /** Un pasaje citado: capítulo, texto y puntaje coseno. */
    public record Cita(String capitulo, String texto, double puntaje) {
    }

    private final Libro libro;
    private final Idioma idioma;
    private final TerminosDeLaPregunta terminos;
    private final BuscadorDePasajes buscador;
    private final Indice indice;
    private final RespuestasDeReglas reglas;

    public Conversador(Libro libro) {
        this(libro, null, null);
    }

    public Conversador(Libro libro, Sinonimos sinonimos) {
        this(libro, sinonimos, null);
    }

    /** @param ajustes cómo se busca; null = por párrafos o, si el libro es largo, por ventanas y en dos pasos */
    public Conversador(Libro libro, Sinonimos sinonimos, AjustesDeBusqueda ajustes) {
        this.libro = libro;
        this.idioma = libro.perfil();
        this.terminos = new TerminosDeLaPregunta(idioma, sinonimos != null ? sinonimos : new Sinonimos(idioma));
        AjustesDeBusqueda a = ajustes != null ? ajustes : AjustesDeBusqueda.paraLibro(libro);
        List<Pasaje> unidades = a.ventana() > 0
                ? Ventanas.partir(libro.pasajes(), a.ventana(), a.solape(), a.corto())
                : libro.pasajes();

        PreparadorDeTerminos preparado = PreparadorDeTerminos.preparar(libro, unidades, idioma, a);
        this.reglas = new RespuestasDeReglas(libro, idioma, preparado.temas());
        this.indice = new Indice(preparado.indice());
        Indice indiceTexto = a.dosPasos() ? new Indice(preparado.texto()) : null;
        this.buscador = new BuscadorDePasajes(indice, indiceTexto, unidades, UMBRAL, PASAJES_PARA_CAPITULO,
            a.proximidad() ? BuscadorDePasajes.PESO_PROXIMIDAD : 0.0,
                idioma.esCjk() ? BuscadorDePasajes.PESO_COBERTURA_CJK : BuscadorDePasajes.PESO_COBERTURA);
    }

    public Libro libro() {
        return libro;
    }

    public String responder(String pregunta) {
        return responder(pregunta, "");
    }

    /** @param anterior la pregunta de antes, o vacío: si esta la sigue («¿Y la hermana?»), se buscan juntas (ver Seguimiento) */
    public String responder(String pregunta, String anterior) {
        String respuesta = intencion(pregunta);
        return respuesta != null ? respuesta : citar(pregunta, anterior);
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
        if (ignoraLoQueSePregunta(pregunta)) {
            return List.of();
        }
        return buscador.buscar(ideasParaBuscar(pregunta), max, terminosParaBuscar(pregunta));
    }

    /**
     * Si el libro no conoce casi ninguna de las palabras de la pregunta, que parece estar en su idioma, o conoce la
     * mitad y solo las dice de paso. Cada palabra cuenta
     * como conocida si el libro tiene ella o algún sinónimo suyo.
     */
    private boolean ignoraLoQueSePregunta(String pregunta) {
        if (terminos.hayQueTraducir(pregunta)) {
            return false;
        }
        List<List<String>> palabras = terminos.palabras(pregunta);
        double conocidas = indice.fraccionConocida(palabras);
        return conocidas < MIN_CONOCIDOS || (conocidas <= 0.5 && indice.presenciaMaxima(palabras) < MIN_PRESENCIA);
    }

    /** Los términos con que se busca una pregunta (ver TerminosDeLaPregunta.todos). */
    public List<String> terminosParaBuscar(String pregunta) {
        return terminos.todos(pregunta);
    }

    /** Los mismos términos, agrupados por idea (ver TerminosDeLaPregunta.ideas). */
    public List<List<String>> ideasParaBuscar(String pregunta) {
        return terminos.ideas(pregunta);
    }

    /** Cuántos términos de búsqueda tiene una pregunta. */
    public int cantidadDeTerminos(String pregunta) {
        return terminos.cuantos(pregunta);
    }

    /** Si una pregunta habla de algo del libro: no lo hacen «hola», «¿quién lo escribió?» ni «¿por qué?». Es la que completa a la que la sigue. */
    public boolean tieneTema(String pregunta) {
        return cantidadDeTerminos(pregunta) > 0 && intencion(pregunta) == null;
    }

    /** El mensaje de «no encuentro eso», en el idioma de la pregunta (o del libro, si no se dice la pregunta). */
    public String noEncuentro(String pregunta) {
        Idioma i = pregunta.isEmpty() ? idioma : reglas.idiomaDeLaPregunta(pregunta);
        return i.mensaje("no-encuentro", "titulo", libro.titulo());
    }

    private String citar(String pregunta, String anterior) {
        List<Cita> citas = anterior.isEmpty() ? List.of() : new Seguimiento(this).pasajes(pregunta, anterior);
        if (citas.isEmpty()) {
            citas = pasajesPara(pregunta, MAX_CITAS);
        }
        if (citas.isEmpty()) {
            return noEncuentro(pregunta);
        }
        List<String> lineas = new ArrayList<>();
        lineas.add(reglas.idiomaDeLaPregunta(pregunta).mensaje("cita.cabecera"));
        for (Cita cita : citas) {
            lineas.add("— [" + cita.capitulo() + "] " + idioma.citarPasaje(extracto(cita.texto(), 350)));
        }
        return String.join("\n\n", lineas);
    }

    /** Corta un texto en el último espacio antes de max caracteres y agrega «…». */
    public static String extracto(String texto, int max) {
        // Se cuenta por caracteres, como PHP: length() cuenta doble un emoji o un ideograma raro, y podría partirlo.
        if (Idioma.largo(texto) <= max) {
            return texto;
        }
        String corte = texto.substring(0, texto.offsetByCodePoints(0, max));
        int espacio = corte.lastIndexOf(' ');
        if (espacio >= 0 && corte.codePointCount(0, espacio) > max * 0.6) {
            corte = corte.substring(0, espacio);
        }
        return Lineas.sinPausaFinal(corte) + "…";
    }
}
