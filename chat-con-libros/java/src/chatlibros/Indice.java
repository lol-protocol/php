package chatlibros;

import java.util.ArrayList;
import java.util.HashMap;
import java.util.LinkedHashMap;
import java.util.List;
import java.util.Map;

/**
 * Port de src/Busqueda/Indice.php: TF-IDF con similitud coseno. Suma en el mismo orden que la versión
 * PHP (orden de aparición de los términos) para que los puntajes coincidan. Es un índice invertido: una pregunta solo mira
 * los pasajes que tienen alguna de sus palabras.
 */
public final class Indice {
    /** Un resultado: número de pasaje y puntaje coseno. */
    public record Resultado(int pasaje, double puntaje) {
    }

    private final Map<String, Double> idf = new HashMap<>();
    private final List<List<String>> terminosDe;
    /** término → [pasaje, veces] de cada pasaje que lo tiene, por orden de pasaje */
    private final Map<String, List<int[]>> posteo = new HashMap<>();
    /** La longitud del vector de cada pasaje (por la que se divide para que mida 1). */
    private final double[] normas;
    /** Cuántos términos tiene un pasaje en promedio. */
    private final double largoMedio;

    /** Parámetros de BM25: saturación de la frecuencia del término y peso de la longitud del pasaje. */
    public static final double BM25_K1 = 1.2;
    public static final double BM25_B = 0.75;

    /** @param pasajes términos normalizados de cada pasaje */
    public Indice(List<List<String>> pasajes) {
        int n = pasajes.size();
        terminosDe = List.copyOf(pasajes);
        List<Map<String, Integer>> veces = new ArrayList<>();
        long suma = 0;
        for (int i = 0; i < n; i++) {
            Map<String, Integer> delPasaje = contar(pasajes.get(i));
            veces.add(delPasaje);
            suma += pasajes.get(i).size();
            for (Map.Entry<String, Integer> e : delPasaje.entrySet()) {
                posteo.computeIfAbsent(e.getKey(), x -> new ArrayList<>()).add(new int[] {i, e.getValue()});
            }
        }
        for (Map.Entry<String, List<int[]>> e : posteo.entrySet()) {
            idf.put(e.getKey(), Math.log((double) (n + 1) / (e.getValue().size() + 1)) + 1.0);
        }
        normas = new double[n];
        for (int i = 0; i < n; i++) {
            normas[i] = norma(veces.get(i));
        }
        largoMedio = n > 0 ? (double) suma / n : 0.0;
    }

    /** Pasajes más parecidos a la consulta, del más parecido al menos parecido. */
    public List<Resultado> buscar(List<String> terminos, int k) {
        double[] cosenos = cosenos(terminos);
        List<Resultado> resultados = new ArrayList<>();
        for (int i = 0; i < cosenos.length; i++) {
            resultados.add(new Resultado(i, cosenos[i]));
        }
        return primeros(resultados, k);
    }

    /** El coseno de la consulta con cada pasaje (0 si no comparten palabras). Suma por término, en orden de aparición. */
    double[] cosenos(List<String> terminos) {
        Map<String, Integer> veces = contar(terminos);
        veces.keySet().retainAll(idf.keySet());
        double norma = norma(veces);
        double[] cosenos = new double[terminosDe.size()];
        for (Map.Entry<String, Integer> e : veces.entrySet()) {
            double idfTermino = idf.get(e.getKey());
            double peso = e.getValue() * idfTermino / norma;
            for (int[] par : posteo.get(e.getKey())) {
                cosenos[par[0]] += peso * (par[1] * idfTermino / normas[par[0]]);
            }
        }
        return cosenos;
    }

    /**
     * La parte de las palabras de la consulta que el libro conoce (aparecen en algún pasaje). Cada palabra viene con sus
     * equivalentes (sinónimos): basta con que el libro conozca uno. 1 si no hay palabras.
     */
    public double fraccionConocida(List<List<String>> palabras) {
        if (palabras.isEmpty()) {
            return 1.0;
        }
        int conocidas = 0;
        for (List<String> terminos : palabras) {
            for (String t : terminos) {
                if (idf.containsKey(t)) {
                    conocidas++;
                    break;
                }
            }
        }
        return (double) conocidas / palabras.size();
    }

    /**
     * Pasajes más parecidos a la consulta por BM25, del mejor al peor, solo los que tienen alguna de sus palabras. Su puntaje no
     * es un coseno (no sirve para el umbral). Suma por término, en orden de aparición, como la versión en PHP.
     */
    public List<Resultado> buscarBm25(List<String> terminos, int k) {
        int n = terminosDe.size();
        Map<Integer, Double> puntajes = new HashMap<>();
        for (String t : new java.util.LinkedHashSet<>(terminos)) {
            List<int[]> lista = posteo.get(t);
            if (lista == null) {
                continue;
            }
            double idfBm = Math.log(1.0 + (n - lista.size() + 0.5) / (lista.size() + 0.5));
            for (int[] par : lista) {
                int largo = terminosDe.get(par[0]).size();
                double veces = par[1];
                puntajes.merge(par[0], idfBm * veces * (BM25_K1 + 1.0) / (veces + BM25_K1 * (1.0 - BM25_B + BM25_B * largo / largoMedio)), Double::sum);
            }
        }
        List<Resultado> resultados = new ArrayList<>();
        for (Map.Entry<Integer, Double> e : puntajes.entrySet()) {
            resultados.add(new Resultado(e.getKey(), e.getValue()));
        }
        return primeros(resultados, k);
    }

    /**
     * Reordena resultados por cobertura: el puntaje de cada pasaje se multiplica por 1 + peso × (la parte del idf de los
     * términos de la consulta que el pasaje contiene). Solo lo usa la búsqueda de libro largo.
     */
    public List<Resultado> reordenarPorCobertura(List<Resultado> resultados, List<String> terminos, double peso) {
        Map<String, Double> idfConsulta = new LinkedHashMap<>();
        for (String t : terminos) {
            if (idf.containsKey(t)) {
                idfConsulta.putIfAbsent(t, idf.get(t));
            }
        }
        double total = 0.0;
        for (double valor : idfConsulta.values()) {
            total += valor;
        }
        if (total <= 0.0 || peso <= 0.0) {
            return resultados;
        }
        List<Resultado> salida = new ArrayList<>();
        for (Resultado r : resultados) {
            double dentro = 0.0;
            for (Map.Entry<String, Double> e : idfConsulta.entrySet()) {
                if (estaEn(e.getKey(), r.pasaje())) {
                    dentro += e.getValue();
                }
            }
            salida.add(new Resultado(r.pasaje(), r.puntaje() * (1.0 + peso * dentro / total)));
        }
        salida.sort(Indice::compararPorPuntaje);
        return salida;
    }

    /**
     * Reordena por proximidad: multiplica el puntaje por 1 + peso × k / tramo, con k los términos distintos de la consulta que el
     * pasaje tiene (al menos 2) y tramo la menor cantidad de términos seguidos que los contiene a todos. Solo la usa el libro largo.
     */
    public List<Resultado> reordenarPorProximidad(List<Resultado> resultados, List<String> terminos, double peso) {
        if (peso <= 0.0) {
            return resultados;
        }
        java.util.Set<String> buscados = new java.util.HashSet<>(terminos);
        List<Resultado> salida = new ArrayList<>();
        for (Resultado r : resultados) {
            List<Integer> posiciones = new ArrayList<>();
            List<String> palabras = new ArrayList<>();
            List<String> delPasaje = terminosDe.get(r.pasaje());
            for (int pos = 0; pos < delPasaje.size(); pos++) {
                if (buscados.contains(delPasaje.get(pos))) {
                    posiciones.add(pos);
                    palabras.add(delPasaje.get(pos));
                }
            }
            int k = new java.util.HashSet<>(palabras).size();
            if (k < 2) {
                salida.add(r);
                continue;
            }
            salida.add(new Resultado(r.pasaje(), r.puntaje() * (1.0 + peso * k / tramoMinimo(posiciones, palabras, k))));
        }
        salida.sort(Indice::compararPorPuntaje);
        return salida;
    }

    /** La menor cantidad de términos seguidos que contiene las k palabras distintas (ver Indice.php). */
    private static int tramoMinimo(List<Integer> posiciones, List<String> palabras, int k) {
        Map<String, Integer> cuenta = new HashMap<>();
        int distintas = 0;
        int minimo = Integer.MAX_VALUE;
        int izquierda = 0;
        for (int derecha = 0; derecha < posiciones.size(); derecha++) {
            if (cuenta.merge(palabras.get(derecha), 1, Integer::sum) == 1) {
                distintas++;
            }
            while (distintas == k) {
                minimo = Math.min(minimo, posiciones.get(derecha) - posiciones.get(izquierda) + 1);
                if (cuenta.merge(palabras.get(izquierda), -1, Integer::sum) == 0) {
                    distintas--;
                }
                izquierda++;
            }
        }
        return minimo;
    }

    /** Si el pasaje tiene el término: el posteo está por orden de pasaje, así que se busca por mitades. */
    private boolean estaEn(String termino, int pasaje) {
        List<int[]> lista = posteo.get(termino);
        return java.util.Collections.binarySearch(lista, new int[] {pasaje, 0}, (a, b) -> Integer.compare(a[0], b[0])) >= 0;
    }

    /** Los k mejores, ya ordenados. */
    private static List<Resultado> primeros(List<Resultado> resultados, int k) {
        resultados.sort(Indice::compararPorPuntaje);
        return List.copyOf(resultados.subList(0, Math.min(Math.max(0, k), resultados.size())));
    }

    /** Del puntaje más alto al más bajo; a igual puntaje, el pasaje de número menor (el primero gana). */
    private static int compararPorPuntaje(Resultado a, Resultado b) {
        int porPuntaje = Double.compare(b.puntaje(), a.puntaje());
        return porPuntaje != 0 ? porPuntaje : Integer.compare(a.pasaje(), b.pasaje());
    }

    /** Cuántas veces está cada término, en orden de aparición. */
    private static Map<String, Integer> contar(List<String> terminos) {
        Map<String, Integer> veces = new LinkedHashMap<>();
        for (String t : terminos) {
            veces.merge(t, 1, Integer::sum);
        }
        return veces;
    }

    /** La longitud del vector TF-IDF de unos términos (el orden de la suma importa). */
    private double norma(Map<String, Integer> veces) {
        double suma = 0.0;
        for (Map.Entry<String, Integer> e : veces.entrySet()) {
            double peso = e.getValue() * idf.get(e.getKey());
            suma += peso * peso;
        }
        return Math.sqrt(suma);
    }
}
