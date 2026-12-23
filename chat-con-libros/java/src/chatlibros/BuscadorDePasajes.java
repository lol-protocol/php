package chatlibros;

import java.util.ArrayList;
import java.util.LinkedHashMap;
import java.util.List;
import java.util.Map;

/**
 * Port de src/Busqueda/BuscadorDePasajes.php: busca en los índices los pasajes que se parecen a una pregunta, en un
 * solo paso o, en un libro largo, en dos (primero el capítulo y después el pasaje dentro de él).
 */
final class BuscadorDePasajes {
    /** En la búsqueda de libro largo, cuánto pesa que el pasaje traiga todas las palabras de la pregunta. */
    static final double PESO_COBERTURA = 12.0;
    /** El de chino y japonés (ver BuscadorDePasajes.php). */
    static final double PESO_COBERTURA_CJK = 4.0;
    /** Peso de la proximidad entre las palabras de la pregunta (ver Indice.reordenarPorProximidad); se apaga en chino y japonés. */
    static final double PESO_PROXIMIDAD = 3.0;
    /** Cuántos de los mejores resultados se reordenan por cobertura. */
    private static final int CANDIDATOS = 30;

    private final Indice indice;
    private final Indice indiceTexto;
    private final List<Pasaje> unidades;
    private final double umbral;
    private final int pasajesParaCapitulo;
    private final double pesoProximidad;
    private final boolean bm25;
    private final double pesoCobertura;

    /**
     * @param unidades lo que se busca: párrafos o ventanas de oraciones
     * @param indiceTexto solo en la búsqueda en dos pasos: el texto de los pasajes, sin el título (si no, null)
     * @param umbral puntaje coseno mínimo para citar un pasaje
     * @param pasajesParaCapitulo en dos pasos: cuántos de los mejores votan por su capítulo
     * @param pesoProximidad en dos pasos: cuánto premia que las palabras de la pregunta estén juntas; 0 = no
     * @param bm25 en dos pasos: los candidatos salen de BM25 (Indice.buscarBm25) y no del coseno
     */
    BuscadorDePasajes(Indice indice, Indice indiceTexto, List<Pasaje> unidades, double umbral, int pasajesParaCapitulo, double pesoProximidad, boolean bm25, double pesoCobertura) {
        this.indice = indice;
        this.indiceTexto = indiceTexto;
        this.unidades = unidades;
        this.umbral = umbral;
        this.pasajesParaCapitulo = pasajesParaCapitulo;
        this.pesoProximidad = pesoProximidad;
        this.bm25 = bm25;
        this.pesoCobertura = pesoCobertura;
    }

    /** Los pasajes que más se parecen a la pregunta (cada idea, un término con sus sinónimos), del más parecido al menos, y solo los que pasan el umbral. */
    List<Conversador.Cita> buscar(List<List<String>> ideas, int max) {
        return buscar(ideas, max, terminosDe(ideas));
    }

    /** @param terminos los de la pregunta con sus repeticiones, para el coseno */
    List<Conversador.Cita> buscar(List<List<String>> ideas, int max, List<String> terminos) {
        if (indiceTexto != null) {
            return enDosPasos(ideas, terminos, max);
        }
        if (bm25) {
            return porBm25(ideas, terminos, max);
        }
        List<Conversador.Cita> citas = new ArrayList<>();
        for (Indice.Resultado r : indice.buscar(terminos, max)) {
            if (r.puntaje() < umbral) {
                continue;
            }
            citas.add(resultado(r.pasaje(), r.puntaje()));
        }
        return citas;
    }

    /** Búsqueda por párrafos con BM25: ordena BM25 y cada pasaje tiene que pasar el umbral con su coseno (ver BuscadorDePasajes.php). */
    private List<Conversador.Cita> porBm25(List<List<String>> ideas, List<String> terminos, int max) {
        double[] coseno = indice.cosenos(terminos);
        List<Conversador.Cita> citas = new ArrayList<>();
        for (Indice.Resultado r : indice.buscarBm25(ideas, unidades.size())) {
            if (citas.size() >= max) {
                break;
            }
            double c = coseno[r.pasaje()];
            if (c >= umbral) {
                citas.add(resultado(r.pasaje(), c));
            }
        }
        return citas;
    }

    /** Búsqueda en dos pasos para un libro largo (ver BuscadorDePasajes.php). */
    private List<Conversador.Cita> enDosPasos(List<List<String>> ideas, List<String> terminos, int max) {
        // El umbral para callar mira el coseno puro, antes de reordenar.
        if (java.util.Arrays.stream(indice.cosenos(terminos)).max().orElse(0.0) < umbral) {
            return List.of();
        }
        List<Indice.Resultado> reordenados = reordenar(indice, candidatos(indice, ideas, Math.max(pasajesParaCapitulo, CANDIDATOS)), ideas);
        List<Indice.Resultado> mejores = reordenados.subList(0, Math.min(pasajesParaCapitulo, reordenados.size()));
        List<Map.Entry<String, Double>> capitulos = capitulosDe(mejores);

        List<Indice.Resultado> todos = candidatos(indiceTexto, ideas, unidades.size());
        int corte = Math.min(CANDIDATOS * 3, todos.size());
        List<Indice.Resultado> porTexto = new ArrayList<>(reordenar(indiceTexto, todos.subList(0, corte), ideas));
        porTexto.addAll(todos.subList(corte, todos.size()));

        List<Conversador.Cita> citas = new ArrayList<>();
        for (Map.Entry<String, Double> c : capitulos.subList(0, Math.min(Math.max(0, max), capitulos.size()))) {
            // Ninguna palabra de la pregunta puede estar en el texto del capítulo y sí en su título: se cae a los mejores.
            Integer elegido = primeroDelCapitulo(porTexto, c.getKey(), true);
            if (elegido == null) {
                elegido = primeroDelCapitulo(mejores, c.getKey(), false);
            }
            if (elegido != null) {
                citas.add(resultado(elegido, c.getValue()));
            }
        }
        return citas;
    }

    /** Los k pasajes que más se parecen a los términos en un índice, por BM25 o por coseno. */
    private List<Indice.Resultado> candidatos(Indice en, List<List<String>> ideas, int k) {
        return bm25 ? en.buscarBm25(ideas, k) : en.buscar(terminosDe(ideas), k);
    }

    /** Los candidatos reordenados por cobertura y después por proximidad. */
    private List<Indice.Resultado> reordenar(Indice en, List<Indice.Resultado> candidatos, List<List<String>> ideas) {
        return en.reordenarPorProximidad(en.reordenarPorCobertura(candidatos, ideas, pesoCobertura), ideas, pesoProximidad);
    }

    /** Los capítulos de unos pasajes, del mejor al peor, cada uno con el puntaje de su mejor pasaje. */
    private List<Map.Entry<String, Double>> capitulosDe(List<Indice.Resultado> mejores) {
        Map<String, Double> porCapitulo = new LinkedHashMap<>();
        for (Indice.Resultado r : mejores) {
            porCapitulo.merge(unidades.get(r.pasaje()).capitulo(), r.puntaje(), Math::max);
        }
        List<Map.Entry<String, Double>> capitulos = new ArrayList<>(porCapitulo.entrySet());
        capitulos.sort((a, b) -> Double.compare(b.getValue(), a.getValue())); // estable: a igual puntaje, el primero que apareció
        return capitulos;
    }

    /** El primero de los resultados (ya ordenados) que es del capítulo dado; con conPuntaje, solo los que tienen alguna palabra en común. */
    private Integer primeroDelCapitulo(List<Indice.Resultado> resultados, String capitulo, boolean conPuntaje) {
        for (Indice.Resultado r : resultados) {
            if ((r.puntaje() > 0.0 || !conPuntaje) && unidades.get(r.pasaje()).capitulo().equals(capitulo)) {
                return r.pasaje();
            }
        }
        return null;
    }

    private Conversador.Cita resultado(int i, double puntaje) {
        return new Conversador.Cita(unidades.get(i).capitulo(), unidades.get(i).texto(), puntaje);
    }

    /** Los términos de todas las ideas, seguidos (para el coseno). */
    private static List<String> terminosDe(List<List<String>> ideas) {
        List<String> terminos = new ArrayList<>();
        ideas.forEach(terminos::addAll);
        return terminos;
    }
}
