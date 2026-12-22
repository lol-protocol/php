package chatlibros;

/**
 * Port de src/Busqueda/AjustesDeBusqueda.php: cómo se busca en un libro. Por párrafos (lo de siempre) o, en un libro
 * largo, por ventanas de oraciones, con el título del capítulo sumado a cada ventana y la búsqueda en dos pasos.
 *
 * @param ventana oraciones por ventana; 0 = cada párrafo es un pasaje
 * @param solape oraciones que se repiten entre una ventana y la siguiente
 * @param corto un párrafo de menos de tantos caracteres se une con el siguiente; 0 = no se une
 * @param titulo si se suman las palabras del título del capítulo a cada pasaje
 * @param dosPasos si se busca primero el capítulo y después el pasaje dentro de él
 * @param proximidad si se premia que las palabras de la pregunta estén juntas en el pasaje (no en chino ni japonés)
 * @param bm25 si los candidatos se ordenan por BM25 en vez de por coseno (el umbral para callar sigue mirando el coseno)
 */
public record AjustesDeBusqueda(int ventana, int solape, int corto, boolean titulo, boolean dosPasos, boolean proximidad, boolean bm25) {
    /** Desde cuántos pasajes se considera largo un libro. */
    public static final int PASAJES_LIBRO_LARGO = 1000;
    /** Desde cuántos caracteres se considera largo, aunque tenga pocos pasajes. */
    public static final int CARACTERES_LIBRO_LARGO = 200000;

    public static AjustesDeBusqueda parrafos() {
        return new AjustesDeBusqueda(0, 1, 0, false, false, false, false);
    }

    /** @param cjk en chino y japonés un párrafo «corto» tiene menos caracteres que en una lengua con espacios */
    public static AjustesDeBusqueda largo(boolean cjk) {
        return new AjustesDeBusqueda(3, 1, cjk ? 50 : 150, true, true, !cjk, true);
    }

    public static AjustesDeBusqueda paraLibro(Libro libro) {
        return esLargo(libro) ? largo(Idioma.cargar(libro.idioma()).escritura().equals("cjk")) : parrafos();
    }

    /** Largo por número de pasajes o por tamaño. */
    public static boolean esLargo(Libro libro) {
        if (libro.pasajes().size() >= PASAJES_LIBRO_LARGO) {
            return true;
        }
        long total = 0;
        for (Pasaje pasaje : libro.pasajes()) {
            total += pasaje.texto().codePointCount(0, pasaje.texto().length());
            if (total >= CARACTERES_LIBRO_LARGO) {
                return true;
            }
        }
        return false;
    }
}
