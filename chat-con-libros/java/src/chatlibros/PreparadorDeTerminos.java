package chatlibros;

import java.nio.charset.StandardCharsets;
import java.util.ArrayList;
import java.util.Arrays;
import java.util.HashMap;
import java.util.List;
import java.util.Map;
import java.util.stream.Collectors;

/**
 * Port de src/Busqueda/PreparadorDeTerminos.php (sin la caché, que es solo de PHP): lleva a términos cada unidad de
 * búsqueda de un libro y saca sus temas (las palabras más repetidas).
 *
 * @param temas las 5 palabras más repetidas, tal como están escritas
 * @param texto términos de cada unidad
 * @param indice términos de cada unidad, con las del título del capítulo si el ajuste lo pide
 */
record PreparadorDeTerminos(List<String> temas, List<List<String>> texto, List<List<String>> indice) {
    static PreparadorDeTerminos preparar(Libro libro, List<Pasaje> unidades, Idioma idioma, AjustesDeBusqueda ajustes) {
        Map<String, Integer> cuenta = new HashMap<>();
        Map<String, Map<String, Integer>> escritas = new HashMap<>();
        for (Pasaje pasaje : libro.pasajes()) {
            // Para mostrar los temas se cuenta la palabra tal como está escrita, no su raíz.
            for (String[] forma : idioma.formas(pasaje.texto())) {
                // En chino y japonés, los pares de caracteres (los de uno solo no dicen nada).
                if (idioma.escritura().equals("cjk") && forma[0].codePointCount(0, forma[0].length()) < 2) {
                    continue;
                }
                cuenta.merge(forma[0], 1, Integer::sum);
                escritas.computeIfAbsent(forma[0], k -> new HashMap<>()).merge(forma[1], 1, Integer::sum);
            }
        }

        List<List<String>> terminosTexto = new ArrayList<>();
        List<List<String>> terminosIndice = new ArrayList<>();
        for (Pasaje unidad : unidades) {
            List<String> t = idioma.terminos(unidad.texto());
            terminosTexto.add(t);
            if (ajustes.titulo()) {
                List<String> conTitulo = new ArrayList<>(t);
                conTitulo.addAll(idioma.terminos(unidad.capitulo().replaceFirst("^[^:：]*[:：]\\s*", "")));
                terminosIndice.add(conTitulo);
            } else {
                terminosIndice.add(t);
            }
        }

        List<String> temas = cuenta.entrySet().stream()
                .sorted((a, b) -> {
                    int porVeces = Integer.compare(b.getValue(), a.getValue());
                    return porVeces != 0 ? porVeces : porBytes(a.getKey(), b.getKey());
                })
                .limit(5)
                .map(e -> escritas.get(e.getKey()).entrySet().stream()
                        // Se muestra la forma escrita más usada (a igual uso, la primera por orden alfabético).
                        .min((x, y) -> {
                            int porUso = Integer.compare(y.getValue(), x.getValue());
                            return porUso != 0 ? porUso : porBytes(x.getKey(), y.getKey());
                        })
                        .get().getKey())
                .collect(Collectors.toList());
        return new PreparadorDeTerminos(temas, terminosTexto, terminosIndice);
    }

    /** El orden de strcmp en PHP: por los bytes en UTF-8 (compareTo mira UTF-16, que ordena distinto los ideogramas raros). */
    private static int porBytes(String a, String b) {
        return Arrays.compareUnsigned(a.getBytes(StandardCharsets.UTF_8), b.getBytes(StandardCharsets.UTF_8));
    }
}
