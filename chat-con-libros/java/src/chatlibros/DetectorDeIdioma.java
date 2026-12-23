package chatlibros;

import java.util.ArrayList;
import java.util.List;
import java.util.Map;
import java.util.regex.Matcher;

/** Port de src/Texto/DetectorDeIdioma.php: qué idioma tiene un texto, por su escritura y, en alfabeto latino, por sus palabras vacías. */
public final class DetectorDeIdioma {
    private static final int TERMINOS_PARA_DETECTAR = 3000;
    private static final int MINIMO_VACIAS_POR_CIEN = 12;

    private DetectorDeIdioma() {
    }

    /** Desde cuántos idiomas se traduce una pregunta: los de alfabeto latino se parecen (es, pt, it empatan a menudo). */
    private static final int CANDIDATAS = 3;

    private record Analisis(long letras, long kana, long han, long cirilico, String muestra) {
    }

    private static Analisis analizar(String texto) {
        int[] cps = texto.codePoints().limit(30000).toArray();
        long letras = 0;
        long kana = 0;
        long han = 0;
        long cirilico = 0;
        for (int cp : cps) {
            if (!Character.isLetter(cp)) {
                continue;
            }
            letras++;
            if (cp >= 0x3040 && cp <= 0x30FF) {
                kana++;
            } else if (Cjk.esCjk(cp)) {
                han++;
            } else if (cp >= 0x0400 && cp <= 0x052F) {
                cirilico++;
            }
        }
        return new Analisis(letras, kana, han, cirilico, new String(cps, 0, cps.length));
    }

    private record Puntajes(Map<String, Integer> aciertos, int terminos) {
    }

    /** De cada idioma de alfabeto latino, cuántas de las primeras palabras del texto son palabras vacías suyas. */
    private static Puntajes puntajesLatinos(String muestra) {
        Matcher m = Idioma.LETRAS_Y_CIFRAS.matcher(Idioma.generico().normalizar(muestra));
        List<String> terminos = new ArrayList<>();
        while (m.find() && terminos.size() < TERMINOS_PARA_DETECTAR) {
            terminos.add(m.group());
        }
        Map<String, Integer> aciertos = new java.util.LinkedHashMap<>();
        for (Idioma idioma : Idioma.todos()) {
            if (!idioma.escritura().equals("latina")) {
                continue;
            }
            int n = 0;
            for (String t : terminos) {
                if (idioma.esVacia(t)) {
                    n++;
                }
            }
            aciertos.put(idioma.codigo(), n);
        }
        return new Puntajes(aciertos, terminos.size());
    }

    /** El idioma que delata la escritura (ja, zh o ru), o null si es alfabeto latino u otro. Solo ideogramas: zh, aunque puede ser ja. */
    private static String porEscritura(Analisis a) {
        if (a.kana * 20 >= a.letras) {
            return "ja";
        }
        if (a.han * 5 >= a.letras) {
            return "zh";
        }
        return a.cirilico * 5 >= a.letras * 2 ? "ru" : null;
    }

    /** El idioma de un texto: por la escritura y, en alfabeto latino, por cuál tiene más palabras vacías (mín. 12 %). */
    public static Idioma detectar(String texto) {
        return detectar(texto, null);
    }

    /** Con un idioma preferido (el del libro), un empate lo gana ese; unos ideogramas solos, si es chino o japonés, también. */
    public static Idioma detectar(String texto, Idioma preferido) {
        Analisis a = analizar(texto);
        if (a.letras == 0) {
            return Idioma.generico();
        }
        String porEscritura = porEscritura(a);
        if ("zh".equals(porEscritura) && preferido != null && preferido.esCjk()) {
            return preferido;
        }
        if (porEscritura != null) {
            return Idioma.cargar(porEscritura);
        }
        Puntajes p = puntajesLatinos(a.muestra);
        Idioma mejor = null;
        int mejorAciertos = 0;
        for (Map.Entry<String, Integer> e : p.aciertos.entrySet()) {
            if (e.getValue() > mejorAciertos) {
                mejor = Idioma.cargar(e.getKey());
                mejorAciertos = e.getValue();
            }
        }
        if (preferido != null && mejorAciertos > 0 && p.aciertos.getOrDefault(preferido.codigo(), -1) == mejorAciertos) {
            mejor = preferido;
        }
        if (mejor == null || p.terminos == 0 || (long) mejorAciertos * 100 < (long) p.terminos * MINIMO_VACIAS_POR_CIEN) {
            return Idioma.generico();
        }
        return mejor;
    }

    /**
     * Los idiomas, distintos del del libro, en que podría estar escrita una pregunta, para traducirla con el diccionario
     * de equivalencias desde cada uno (ver Idioma.php): vacía si parece estar en el idioma del libro.
     */
    public static List<Idioma> candidatas(String texto, Idioma libro) {
        Analisis a = analizar(texto);
        if (a.letras == 0) {
            return List.of();
        }
        String porEscritura = porEscritura(a);
        if (porEscritura != null) {
            List<String> posibles = porEscritura.equals("zh") ? List.of("zh", "ja") : List.of(porEscritura);
            return posibles.stream().filter(c -> !c.equals(libro.codigo())).map(Idioma::cargar).toList();
        }
        Puntajes p = puntajesLatinos(a.muestra);
        int delLibro = p.aciertos.getOrDefault(libro.codigo(), 0);
        List<Map.Entry<String, Integer>> candidatas = new ArrayList<>();
        for (Map.Entry<String, Integer> e : p.aciertos.entrySet()) {
            if (!e.getKey().equals(libro.codigo()) && e.getValue() > 0 && e.getValue() >= delLibro
                    && (long) e.getValue() * 100 >= (long) p.terminos * MINIMO_VACIAS_POR_CIEN) {
                candidatas.add(e);
            }
        }
        candidatas.sort((x, y) -> Integer.compare(y.getValue(), x.getValue())); // estable: a igual puntaje, el orden de CODIGOS
        List<Idioma> salida = new ArrayList<>();
        for (int i = 0; i < Math.min(CANDIDATAS, candidatas.size()); i++) {
            salida.add(Idioma.cargar(candidatas.get(i).getKey()));
        }
        return salida;
    }
}
