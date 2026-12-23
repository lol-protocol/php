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
    private final Sinonimos sinonimos;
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
        this.sinonimos = sinonimos != null ? sinonimos : new Sinonimos(idioma);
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
        if (!DetectorDeIdioma.candidatas(pregunta, idioma).isEmpty()) {
            return false;
        }
        List<List<String>> palabras = new ArrayList<>();
        for (String t : new java.util.LinkedHashSet<>(idioma.terminos(pregunta))) {
            palabras.add(sinonimos.expandir(List.of(t)));
        }
        double conocidas = indice.fraccionConocida(palabras);
        return conocidas < MIN_CONOCIDOS || (conocidas <= 0.5 && indice.presenciaMaxima(palabras) < MIN_PRESENCIA);
    }

    /**
     * Los términos con que se busca una pregunta: los suyos en el idioma del libro, los que el diccionario de equivalencias
     * da si está en otro idioma, y los sinónimos de unos y otros.
     */
    public List<String> terminosParaBuscar(String pregunta) {
        List<String> terminos = new ArrayList<>(idioma.terminos(pregunta));
        for (List<String> traducida : traducciones(pregunta)) {
            for (String t : traducida) {
                if (!terminos.contains(t)) {
                    terminos.add(t);
                }
            }
        }
        return sinonimos.expandir(terminos);
    }

    /** Los mismos términos agrupados por idea: cada palabra con sus sinónimos y traducciones (ver Conversador.php). */
    public List<List<String>> ideasParaBuscar(String pregunta) {
        List<List<String>> ideas = new ArrayList<>();
        for (String t : idioma.terminos(pregunta)) {
            ideas.add(List.of(t));
        }
        for (List<String> traducida : traducciones(pregunta)) {
            if (idioma.esCjk()) {
                traducida.forEach(x -> ideas.add(List.of(x)));
            } else {
                ideas.add(traducida);
            }
        }
        java.util.Set<String> vistos = new java.util.HashSet<>();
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
            for (String t : de.terminos(pregunta)) {
                traducciones.add(Equivalencias.estandar().traducir(List.of(t), de.codigo(), idioma.codigo()));
            }
        }
        return traducciones;
    }

    /** Cuántos términos de búsqueda tiene una pregunta. */
    public int cantidadDeTerminos(String pregunta) {
        return idioma.terminos(pregunta).size();
    }

    /** El mensaje de «no encuentro eso», en el idioma de la pregunta (o del libro, si no se dice la pregunta). */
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
        int fin = corte.length();
        while (fin > 0 && " ,;:".indexOf(corte.charAt(fin - 1)) >= 0) {
            fin--;
        }
        return corte.substring(0, fin) + "…";
    }
}
