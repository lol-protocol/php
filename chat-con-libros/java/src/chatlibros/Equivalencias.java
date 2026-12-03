package chatlibros;

import java.io.IOException;
import java.io.UncheckedIOException;
import java.nio.file.Files;
import java.nio.file.Path;
import java.util.ArrayList;
import java.util.HashMap;
import java.util.List;
import java.util.Map;

/**
 * Port de src/Equivalencias.php: un diccionario pequeño de términos comunes entre idiomas (datos/equivalencias.tsv), para
 * preguntar en un idioma distinto al del libro. No traduce: junta lo más común. pruebas/vectores-cruzados.tsv comprueba que
 * dé lo mismo que PHP.
 */
public final class Equivalencias {
    /** Por concepto, por idioma: los términos de sus palabras. */
    private final List<Map<String, List<String>>> destinos = new ArrayList<>();
    /** Idioma → término → los conceptos que lo tienen. */
    private final Map<String, Map<String, List<Integer>>> origenes = new HashMap<>();

    private static Equivalencias estandar;

    /** El diccionario de datos/equivalencias.tsv. */
    public static synchronized Equivalencias estandar() {
        if (estandar == null) {
            estandar = desdeArchivo(Datos.carpeta().resolve("equivalencias.tsv"));
        }
        return estandar;
    }

    public static Equivalencias desdeArchivo(Path ruta) {
        try {
            return desdeTexto(Files.isRegularFile(ruta) ? Normaliza.aUtf8(Files.readAllBytes(ruta)) : "");
        } catch (IOException e) {
            throw new UncheckedIOException(e);
        }
    }

    public static Equivalencias desdeTexto(String texto) {
        Equivalencias e = new Equivalencias();
        for (String linea : texto.split("\r\n|\n|\r", -1)) {
            if (linea.isBlank() || linea.charAt(0) == '#') {
                continue;
            }
            int concepto = e.destinos.size();
            e.destinos.add(new HashMap<>());
            for (String campo : linea.split("\t", -1)) {
                int dos = campo.indexOf(':');
                if (dos < 0) {
                    continue;
                }
                String codigo = campo.substring(0, dos).trim();
                if (Idioma.porCodigo(codigo) == null) {
                    continue;
                }
                Idioma idioma = Idioma.cargar(codigo);
                for (String palabra : campo.substring(dos + 1).split("\\|", -1)) {
                    List<String> terminos = terminosDe(idioma, palabra);
                    List<String> propios = e.destinos.get(concepto).computeIfAbsent(codigo, k -> new ArrayList<>());
                    for (String t : terminos) {
                        if (!propios.contains(t)) {
                            propios.add(t);
                        }
                    }
                    if (terminos.size() == 1) {
                        List<Integer> conceptos = e.origenes.computeIfAbsent(codigo, k -> new HashMap<>())
                                .computeIfAbsent(terminos.get(0), k -> new ArrayList<>());
                        if (!conceptos.contains(concepto)) {
                            conceptos.add(concepto);
                        }
                    }
                }
            }
        }
        return e;
    }

    /** Los términos de una palabra del diccionario; en chino y japonés, si tiene dos o más caracteres, solo sus pares. */
    private static List<String> terminosDe(Idioma idioma, String palabra) {
        List<String> terminos = idioma.terminos(palabra);
        if (idioma.escritura().equals("cjk")) {
            List<String> largos = new ArrayList<>();
            for (String t : terminos) {
                if (t.codePointCount(0, t.length()) >= 2) {
                    largos.add(t);
                }
            }
            return largos.isEmpty() ? terminos : largos;
        }
        return terminos;
    }

    /** Cuántos conceptos tiene. */
    public int cantidad() {
        return destinos.size();
    }

    /** Los términos, en el idioma {@code a}, de los conceptos que nombran los términos de una pregunta en el idioma {@code de}. */
    public List<String> traducir(List<String> terminos, String de, String a) {
        List<String> salida = new ArrayList<>();
        for (String t : terminos) {
            for (int concepto : origenes.getOrDefault(de, Map.of()).getOrDefault(t, List.of())) {
                for (String x : destinos.get(concepto).getOrDefault(a, List.of())) {
                    if (!salida.contains(x)) {
                        salida.add(x);
                    }
                }
            }
        }
        return salida;
    }
}
