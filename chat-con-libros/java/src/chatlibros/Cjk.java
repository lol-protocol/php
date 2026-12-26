package chatlibros;

import java.util.ArrayList;
import java.util.List;
import java.util.function.Predicate;

/** Port de src/Texto/Cjk.php: chino y japonés no tienen espacios, así que cada carácter y cada par seguido es un término. */
final class Cjk {
    private Cjk() {
    }

    static boolean esCjk(int cp) {
        return (cp >= 0x3005 && cp <= 0x3007) || (cp >= 0x3400 && cp <= 0x4DBF) || (cp >= 0x4E00 && cp <= 0x9FFF) || (cp >= 0xF900 && cp <= 0xFAFF)
                || (cp >= 0x20000 && cp <= 0x2FA1F) || (cp >= 0x3040 && cp <= 0x30FF) || (cp >= 0x31F0 && cp <= 0x31FF);
    }

    static boolean esHiragana(int cp) {
        return cp >= 0x3040 && cp <= 0x309F;
    }

    record Trozo(boolean esCjk, String texto) {
    }

    static List<Trozo> partirPorEscritura(String corrida) {
        List<Trozo> trozos = new ArrayList<>();
        StringBuilder actual = new StringBuilder();
        Boolean tipo = null;
        int[] cps = corrida.codePoints().toArray();
        for (int cp : cps) {
            boolean cjk = esCjk(cp);
            if (tipo != null && cjk != tipo) {
                trozos.add(new Trozo(tipo, actual.toString()));
                actual.setLength(0);
            }
            tipo = cjk;
            actual.appendCodePoint(cp);
        }
        if (tipo != null) {
            trozos.add(new Trozo(tipo, actual.toString()));
        }
        return trozos;
    }

    /** De unos términos en chino o japonés, solo los pares, porque los caracteres sueltos se cuelan en todas partes; si no hay ninguno, todos. */
    static List<String> preferirPares(List<String> terminos) {
        List<String> pares = terminos.stream().filter(termino -> Idioma.largo(termino) >= 2).toList();
        return pares.isEmpty() ? terminos : pares;
    }

    static List<String> terminos(String trozo, Predicate<String> corta) {
        List<String> terminos = new ArrayList<>();
        List<String> segmento = new ArrayList<>();
        for (int cp : trozo.codePoints().toArray()) {
            String c = new String(Character.toChars(cp));
            if (corta.test(c)) {
                cerrarSegmento(segmento, terminos);
            } else {
                segmento.add(c);
            }
        }
        cerrarSegmento(segmento, terminos);
        return terminos;
    }

    private static void cerrarSegmento(List<String> segmento, List<String> terminos) {
        int n = segmento.size();
        for (int i = 0; i < n; i++) {
            terminos.add(segmento.get(i));
            if (i + 1 < n) {
                terminos.add(segmento.get(i) + segmento.get(i + 1));
            }
        }
        segmento.clear();
    }
}
