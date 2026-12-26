package chatlibros;

import java.util.HashSet;
import java.util.List;
import java.util.Set;

/** Port de src/Chat/Seguimiento.php: las preguntas que siguen a otra («¿Y la hermana?», «¿Por qué?»). */
final class Seguimiento {
    private static final int TERMINOS = 3;
    private static final int TERMINOS_CJK = 9;
    private static final int CANDIDATOS = 10;

    private final Conversador conversador;
    private final Idioma delLibro;

    Seguimiento(Conversador conversador) {
        this.conversador = conversador;
        this.delLibro = conversador.libro().perfil();
    }

    /** Si una pregunta corta sigue a la anterior: empieza como tal, en cualquier idioma, o no dice nada por sí sola. */
    boolean sigue(String pregunta) {
        int cuantos = cuantos(pregunta);
        if (cuantos >= (idiomaDe(pregunta).esCjk() ? TERMINOS_CJK : TERMINOS)) {
            return false;
        }
        for (Idioma i : Idioma.todos()) {
            if (Intenciones.sigueLaAnterior(i, Intenciones.sinSaludo(i, pregunta))) {
                return true;
            }
        }
        return cuantos == 0 && (pregunta.contains("?") || pregunta.contains("？"));
    }

    /** Los pasajes de las dos preguntas juntas que hablan de lo nuevo; ninguno si no sigue a la anterior o no hay nada. */
    List<Conversador.Cita> pasajes(String pregunta, String anterior) {
        if (!sigue(pregunta)) {
            return List.of();
        }
        List<Conversador.Cita> citas = conversador.pasajesPara(anterior + " " + pregunta, CANDIDATOS);
        Set<String> nuevos = loNuevo(pregunta);
        return citas.stream()
                .filter(c -> nuevos.isEmpty() || delLibro.terminos(c.texto()).stream().anyMatch(nuevos::contains))
                .limit(Conversador.MAX_CITAS)
                .toList();
    }

    /** Los términos de la pregunta, sin el «allora» o el «entonces» con que empieza; en chino y japonés, si hay pares, sin los caracteres sueltos. */
    private Set<String> loNuevo(String pregunta) {
        Idioma i = idiomaDe(pregunta);
        List<String> terminos = conversador.terminosParaBuscar(Intenciones.sinSeguimiento(i, Intenciones.sinSaludo(i, pregunta)));
        List<String> pares = delLibro.esCjk() ? terminos.stream().filter(t -> Idioma.largo(t) >= 2).toList() : List.of();
        return new HashSet<>(pares.isEmpty() ? terminos : pares);
    }

    private int cuantos(String pregunta) {
        Idioma i = idiomaDe(pregunta);
        return i.terminos(Intenciones.loQueSeBusca(i, pregunta)).size();
    }

    private Idioma idiomaDe(String pregunta) {
        return DetectorDeIdioma.deLaPregunta(pregunta, delLibro);
    }
}
