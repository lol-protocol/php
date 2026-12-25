package chatlibros;

import chatlibros.Indice.Resultado;
import java.util.ArrayList;
import java.util.HashMap;
import java.util.HashSet;
import java.util.LinkedHashSet;
import java.util.List;
import java.util.Map;
import java.util.Set;

/**
 * Port de src/Busqueda/Reordenador.php: afina el orden que da BM25 en un libro largo por cobertura (el pasaje trae todas las
 * ideas de la pregunta) y por proximidad (las trae juntas).
 */
record Reordenador(Indice indice) {
    /**
     * Reordena resultados por cobertura: el puntaje de cada pasaje se multiplica por 1 + peso × (la parte del idf de las
     * ideas de la consulta que el pasaje contiene, con la palabra o con un sinónimo). Solo lo usa la búsqueda de libro largo.
     */
    List<Resultado> porCobertura(List<Resultado> resultados, List<List<String>> ideas, double peso) {
        List<Set<Integer>> donde = new ArrayList<>();
        List<Double> idfConsulta = new ArrayList<>();
        double total = 0.0;
        for (List<String> idea : new LinkedHashSet<>(ideas)) {
            Set<Integer> pasajes = new HashSet<>();
            for (int[] par : indice.posteoDeIdea(idea)) {
                pasajes.add(par[0]);
            }
            if (!pasajes.isEmpty()) {
                double valor = Indice.idf(indice.pasajes(), pasajes.size());
                donde.add(pasajes);
                idfConsulta.add(valor);
                total += valor;
            }
        }
        if (total <= 0.0 || peso <= 0.0) {
            return resultados;
        }
        List<Resultado> salida = new ArrayList<>();
        for (Resultado r : resultados) {
            double dentro = 0.0;
            for (int n = 0; n < donde.size(); n++) {
                if (donde.get(n).contains(r.pasaje())) {
                    dentro += idfConsulta.get(n);
                }
            }
            salida.add(new Resultado(r.pasaje(), r.puntaje() * (1.0 + peso * dentro / total)));
        }
        salida.sort(Indice::compararPorPuntaje);
        return salida;
    }

    /**
     * Reordena por proximidad: multiplica el puntaje por 1 + peso × k / tramo, con k las ideas distintas de la consulta que el
     * pasaje tiene (al menos 2) y tramo la menor cantidad de términos seguidos que los contiene a todos. Solo la usa el libro largo.
     */
    List<Resultado> porProximidad(List<Resultado> resultados, List<List<String>> ideas, double peso) {
        if (peso <= 0.0) {
            return resultados;
        }
        Map<String, Integer> buscados = new HashMap<>(); // término → su idea
        for (int n = 0; n < ideas.size(); n++) {
            for (String t : ideas.get(n)) {
                buscados.putIfAbsent(t, n);
            }
        }
        List<Resultado> salida = new ArrayList<>();
        for (Resultado r : resultados) {
            List<Integer> posiciones = new ArrayList<>();
            List<Integer> deIdea = new ArrayList<>();
            List<String> delPasaje = indice.terminosDe(r.pasaje());
            for (int pos = 0; pos < delPasaje.size(); pos++) {
                Integer idea = buscados.get(delPasaje.get(pos));
                if (idea != null) {
                    posiciones.add(pos);
                    deIdea.add(idea);
                }
            }
            int k = new HashSet<>(deIdea).size();
            if (k < 2) {
                salida.add(r);
                continue;
            }
            salida.add(new Resultado(r.pasaje(), r.puntaje() * (1.0 + peso * k / tramoMinimo(posiciones, deIdea, k))));
        }
        salida.sort(Indice::compararPorPuntaje);
        return salida;
    }

    /** La menor cantidad de términos seguidos que contiene las k ideas distintas (ver Reordenador.php). */
    private static int tramoMinimo(List<Integer> posiciones, List<Integer> deIdea, int k) {
        Map<Integer, Integer> cuenta = new HashMap<>();
        int distintas = 0;
        int minimo = Integer.MAX_VALUE;
        int izquierda = 0;
        for (int derecha = 0; derecha < posiciones.size(); derecha++) {
            if (cuenta.merge(deIdea.get(derecha), 1, Integer::sum) == 1) {
                distintas++;
            }
            while (distintas == k) {
                minimo = Math.min(minimo, posiciones.get(derecha) - posiciones.get(izquierda) + 1);
                if (cuenta.merge(deIdea.get(izquierda), -1, Integer::sum) == 0) {
                    distintas--;
                }
                izquierda++;
            }
        }
        return minimo;
    }
}
