package chatlibros;

import java.util.ArrayList;
import java.util.HashMap;
import java.util.LinkedHashMap;
import java.util.List;
import java.util.Map;

/**
 * Port de src/Busqueda/Indice.php: TF-IDF con similitud coseno. Suma en el mismo orden que la versión
 * PHP (orden de aparición de los términos) para que los puntajes coincidan.
 */
public final class Indice {
    /** Un resultado: número de pasaje y puntaje coseno. */
    public record Resultado(int pasaje, double puntaje) {
    }

    private final Map<String, Double> idf = new HashMap<>();
    private final List<Map<String, Double>> vectores = new ArrayList<>();
    private final List<List<String>> terminosDe = new ArrayList<>();
    /** término → [pasaje, veces] de cada pasaje que lo tiene; se arma al primer uso de buscarBm25 */
    private Map<String, List<int[]>> posteo;

    /** Parámetros de BM25: saturación de la frecuencia del término y peso de la longitud del pasaje. */
    public static final double BM25_K1 = 1.2;
    public static final double BM25_B = 0.75;

    /** @param pasajes términos normalizados de cada pasaje */
    public Indice(List<List<String>> pasajes) {
        int n = pasajes.size();
        Map<String, Integer> df = new HashMap<>();
        for (List<String> terminos : pasajes) {
            for (String t : new java.util.LinkedHashSet<>(terminos)) {
                df.merge(t, 1, Integer::sum);
            }
        }
        for (Map.Entry<String, Integer> e : df.entrySet()) {
            idf.put(e.getKey(), Math.log((double) (n + 1) / (e.getValue() + 1)) + 1.0);
        }
        for (List<String> terminos : pasajes) {
            terminosDe.add(terminos);
            vectores.add(vector(terminos));
        }
    }

    /** Pasajes más parecidos a la consulta, del más parecido al menos parecido. */
    public List<Resultado> buscar(List<String> terminos, int k) {
        Map<String, Double> consulta = vector(terminos);
        List<Resultado> resultados = new ArrayList<>();
        for (int i = 0; i < vectores.size(); i++) {
            Map<String, Double> vector = vectores.get(i);
            double puntaje = 0.0;
            for (Map.Entry<String, Double> e : consulta.entrySet()) {
                Double peso = vector.get(e.getKey());
                if (peso != null) {
                    puntaje += e.getValue() * peso;
                }
            }
            resultados.add(new Resultado(i, puntaje));
        }
        resultados.sort((a, b) -> {
            int porPuntaje = Double.compare(b.puntaje(), a.puntaje());
            return porPuntaje != 0 ? porPuntaje : Integer.compare(a.pasaje(), b.pasaje());
        });
        return List.copyOf(resultados.subList(0, Math.min(Math.max(0, k), resultados.size())));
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
        if (posteo == null) {
            posteo = new HashMap<>();
            for (int i = 0; i < n; i++) {
                Map<String, Integer> veces = new LinkedHashMap<>();
                for (String t : terminosDe.get(i)) {
                    veces.merge(t, 1, Integer::sum);
                }
                for (Map.Entry<String, Integer> e : veces.entrySet()) {
                    posteo.computeIfAbsent(e.getKey(), x -> new ArrayList<>()).add(new int[] {i, e.getValue()});
                }
            }
        }
        long suma = 0;
        for (List<String> ts : terminosDe) {
            suma += ts.size();
        }
        double media = n > 0 ? (double) suma / n : 0.0;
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
                puntajes.merge(par[0], idfBm * veces * (BM25_K1 + 1.0) / (veces + BM25_K1 * (1.0 - BM25_B + BM25_B * largo / media)), Double::sum);
            }
        }
        List<Resultado> resultados = new ArrayList<>();
        for (Map.Entry<Integer, Double> e : puntajes.entrySet()) {
            resultados.add(new Resultado(e.getKey(), e.getValue()));
        }
        resultados.sort((a, b) -> {
            int c = Double.compare(b.puntaje(), a.puntaje());
            return c != 0 ? c : Integer.compare(a.pasaje(), b.pasaje());
        });
        return List.copyOf(resultados.subList(0, Math.min(Math.max(0, k), resultados.size())));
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
                if (vectores.get(r.pasaje()).containsKey(e.getKey())) {
                    dentro += e.getValue();
                }
            }
            salida.add(new Resultado(r.pasaje(), r.puntaje() * (1.0 + peso * dentro / total)));
        }
        salida.sort((a, b) -> {
            int porPuntaje = Double.compare(b.puntaje(), a.puntaje());
            return porPuntaje != 0 ? porPuntaje : Integer.compare(a.pasaje(), b.pasaje());
        });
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
            Map<String, Integer> cuenta = new java.util.HashMap<>();
            int dentro = 0;
            int mejor = Integer.MAX_VALUE;
            int ini = 0;
            for (int fin = 0; fin < posiciones.size(); fin++) {
                if (cuenta.merge(palabras.get(fin), 1, Integer::sum) == 1) {
                    dentro++;
                }
                while (dentro == k) {
                    mejor = Math.min(mejor, posiciones.get(fin) - posiciones.get(ini) + 1);
                    if (cuenta.merge(palabras.get(ini), -1, Integer::sum) == 0) {
                        dentro--;
                    }
                    ini++;
                }
            }
            salida.add(new Resultado(r.pasaje(), r.puntaje() * (1.0 + peso * k / mejor)));
        }
        salida.sort((a, b) -> {
            int porPuntaje = Double.compare(b.puntaje(), a.puntaje());
            return porPuntaje != 0 ? porPuntaje : Integer.compare(a.pasaje(), b.pasaje());
        });
        return salida;
    }

    private Map<String, Double> vector(List<String> terminos) {
        Map<String, Double> v = new LinkedHashMap<>();
        for (String t : terminos) {
            if (!idf.containsKey(t)) {
                continue;
            }
            v.merge(t, 1.0, Double::sum);
        }
        double norma = 0.0;
        for (Map.Entry<String, Double> e : v.entrySet()) {
            e.setValue(e.getValue() * idf.get(e.getKey()));
            norma += e.getValue() * e.getValue();
        }
        norma = Math.sqrt(norma);
        if (norma > 0.0) {
            for (Map.Entry<String, Double> e : v.entrySet()) {
                e.setValue(e.getValue() / norma);
            }
        }
        return v;
    }
}
