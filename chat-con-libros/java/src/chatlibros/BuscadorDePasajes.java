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
    private static final double PESO_COBERTURA = 4.0;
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

    /**
     * @param unidades lo que se busca: párrafos o ventanas de oraciones
     * @param indiceTexto solo en la búsqueda en dos pasos: el texto de los pasajes, sin el título (si no, null)
     * @param umbral puntaje coseno mínimo para citar un pasaje
     * @param pasajesParaCapitulo en dos pasos: cuántos de los mejores votan por su capítulo
     * @param pesoProximidad en dos pasos: cuánto premia que las palabras de la pregunta estén juntas; 0 = no
     * @param bm25 en dos pasos: los candidatos salen de BM25 (Indice.buscarBm25) y no del coseno
     */
    BuscadorDePasajes(Indice indice, Indice indiceTexto, List<Pasaje> unidades, double umbral, int pasajesParaCapitulo, double pesoProximidad, boolean bm25) {
        this.indice = indice;
        this.indiceTexto = indiceTexto;
        this.unidades = unidades;
        this.umbral = umbral;
        this.pasajesParaCapitulo = pasajesParaCapitulo;
        this.pesoProximidad = pesoProximidad;
        this.bm25 = bm25;
    }

    /** Los pasajes que más se parecen a los términos, del más parecido al menos, y solo los que pasan el umbral. */
    List<Conversador.Cita> buscar(List<String> terminos, int max) {
        if (indiceTexto != null) {
            return enDosPasos(terminos, max);
        }
        if (bm25) {
            return porBm25(terminos, max);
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
    private List<Conversador.Cita> porBm25(List<String> terminos, int max) {
        Map<Integer, Double> coseno = new java.util.HashMap<>();
        for (Indice.Resultado r : indice.buscar(terminos, unidades.size())) {
            coseno.put(r.pasaje(), r.puntaje());
        }
        List<Conversador.Cita> citas = new ArrayList<>();
        for (Indice.Resultado r : indice.buscarBm25(terminos, unidades.size())) {
            if (citas.size() >= max) {
                break;
            }
            double c = coseno.getOrDefault(r.pasaje(), 0.0);
            if (c >= umbral) {
                citas.add(resultado(r.pasaje(), c));
            }
        }
        return citas;
    }

    /** Búsqueda en dos pasos para un libro largo (ver BuscadorDePasajes.php). */
    private List<Conversador.Cita> enDosPasos(List<String> terminos, int max) {
        List<Indice.Resultado> mejores = indice.buscar(terminos, Math.max(pasajesParaCapitulo, CANDIDATOS));
        // El umbral para callar mira el coseno puro, antes de reordenar.
        if (mejores.isEmpty() || mejores.get(0).puntaje() < umbral) {
            return List.of();
        }
        if (bm25) {
            mejores = indice.buscarBm25(terminos, Math.max(pasajesParaCapitulo, CANDIDATOS));
        }
        List<Indice.Resultado> reordenados = indice.reordenarPorProximidad(indice.reordenarPorCobertura(mejores, terminos, PESO_COBERTURA), terminos, pesoProximidad);
        mejores = reordenados.subList(0, Math.min(pasajesParaCapitulo, reordenados.size()));
        Map<String, Double> porCapitulo = new LinkedHashMap<>();
        for (Indice.Resultado r : mejores) {
            porCapitulo.merge(unidades.get(r.pasaje()).capitulo(), r.puntaje(), Math::max);
        }
        List<Map.Entry<String, Double>> capitulos = new ArrayList<>(porCapitulo.entrySet());
        capitulos.sort((a, b) -> Double.compare(b.getValue(), a.getValue())); // estable: a igual puntaje, el primero que apareció

        List<Indice.Resultado> porTexto = bm25 ? indiceTexto.buscarBm25(terminos, unidades.size()) : indiceTexto.buscar(terminos, unidades.size());
        int corte = Math.min(CANDIDATOS * 3, porTexto.size());
        List<Indice.Resultado> unidos = new ArrayList<>(indiceTexto.reordenarPorProximidad(
            indiceTexto.reordenarPorCobertura(porTexto.subList(0, corte), terminos, PESO_COBERTURA), terminos, pesoProximidad));
        unidos.addAll(porTexto.subList(corte, porTexto.size()));
        porTexto = unidos;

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
}
