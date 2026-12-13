package chatlibros;

import java.util.ArrayList;
import java.util.List;

/**
 * Port de src/Busqueda/BuscadorDePasajes.php (la parte simple): qué pasajes del libro se parecen a una pregunta,
 * con sus sinónimos y las equivalencias entre idiomas.
 */
final class BuscadorDePasajes {
    private final Libro libro;
    private final Idioma idioma;
    private final Indice indice;
    private final Sinonimos sinonimos;

    BuscadorDePasajes(Libro libro, Idioma idioma, Indice indice, Sinonimos sinonimos) {
        this.libro = libro;
        this.idioma = idioma;
        this.indice = indice;
        this.sinonimos = sinonimos;
    }

    /**
     * Los pasajes del libro que más se parecen a la pregunta (con sus sinónimos), del más
     * parecido al menos, y solo los que pasan el umbral.
     */
    List<Conversador.Cita> pasajesPara(String pregunta, int max) {
        List<String> terminos = terminosParaBuscar(pregunta);
        List<Conversador.Cita> citas = new ArrayList<>();
        for (Indice.Resultado r : indice.buscar(terminos, max)) {
            if (r.puntaje() < Conversador.UMBRAL) {
                continue;
            }
            Pasaje pasaje = libro.pasajes().get(r.pasaje());
            citas.add(new Conversador.Cita(pasaje.capitulo(), pasaje.texto(), r.puntaje()));
        }
        return citas;
    }

    /**
     * Los términos con que se busca una pregunta: los suyos en el idioma del libro, los que el diccionario de equivalencias
     * da si está en otro idioma, y los sinónimos de unos y otros.
     */
    List<String> terminosParaBuscar(String pregunta) {
        List<String> terminos = new ArrayList<>(idioma.terminos(pregunta));
        for (Idioma de : DetectorDeIdioma.candidatas(pregunta, idioma)) {
            for (String t : Equivalencias.estandar().traducir(de.terminos(pregunta), de.codigo(), idioma.codigo())) {
                if (!terminos.contains(t)) {
                    terminos.add(t);
                }
            }
        }
        return sinonimos != null ? sinonimos.expandir(terminos) : terminos;
    }

    /** Cuántos términos de búsqueda tiene una pregunta. */
    int cantidadDeTerminos(String pregunta) {
        return idioma.terminos(pregunta).size();
    }
}
