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

    /** Los idiomas que dice la escritura por sí sola; ninguno sin letras, y null en alfabeto latino (ver DetectorDeIdioma.php). */
    private static List<String> porEscritura(Analisis analisis) {
        if (analisis.letras == 0) {
            return List.of();
        }
        if (analisis.kana * 20 >= analisis.letras) {
            return List.of("ja");
        }
        if (analisis.han * 5 >= analisis.letras) {
            return List.of("zh", "ja");
        }
        return analisis.cirilico * 5 >= analisis.letras * 2 ? List.of("ru") : null;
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

    /** El idioma de un texto: por la escritura y, en alfabeto latino, por cuál tiene más palabras vacías (mín. 12 %). */
    public static Idioma detectar(String texto) {
        return detectar(texto, null);
    }

    /** Con un idioma preferido (el del libro), un empate lo gana ese; unos ideogramas solos, si es chino o japonés, también. */
    public static Idioma detectar(String texto, Idioma preferido) {
        Analisis analisis = analizar(texto);
        List<String> codigos = porEscritura(analisis);
        if (codigos != null) {
            // Un texto de solo ideogramas es igual de chino que de japonés: gana el idioma preferido si es uno de los dos.
            return preferido != null && codigos.contains(preferido.codigo())
                    ? preferido
                    : Idioma.cargar(codigos.isEmpty() ? Idioma.GENERICO : codigos.get(0));
        }

        Puntajes puntajes = puntajesLatinos(analisis.muestra);
        Idioma mejor = null;
        int mejorAciertos = 0;
        for (Map.Entry<String, Integer> e : puntajes.aciertos.entrySet()) {
            if (e.getValue() > mejorAciertos) {
                mejor = Idioma.cargar(e.getKey());
                mejorAciertos = e.getValue();
            }
        }
        if (preferido != null && mejorAciertos > 0 && puntajes.aciertos.getOrDefault(preferido.codigo(), -1) == mejorAciertos) {
            mejor = preferido;
        }
        if (mejor == null || puntajes.terminos == 0 || (long) mejorAciertos * 100 < (long) puntajes.terminos * MINIMO_VACIAS_POR_CIEN) {
            return Idioma.generico();
        }
        return mejor;
    }

    /** El idioma en que se le contesta a una pregunta: el suyo y, si no se distingue o empata, el que se da (el del libro). */
    static Idioma deLaPregunta(String pregunta, Idioma porDefecto) {
        Idioma detectado = detectar(pregunta, porDefecto);
        return detectado.codigo().equals(Idioma.GENERICO) ? porDefecto : detectado;
    }

    /**
     * Los idiomas, distintos del del libro, en que podría estar escrita una pregunta, para traducirla con el diccionario
     * de equivalencias desde cada uno (ver Idioma.php): vacía si parece estar en el idioma del libro.
     */
    public static List<Idioma> candidatas(String texto, Idioma libro) {
        Analisis analisis = analizar(texto);
        List<String> codigos = porEscritura(analisis);
        if (codigos != null) {
            return codigos.stream().filter(c -> !c.equals(libro.codigo())).map(Idioma::cargar).toList();
        }

        Puntajes puntajes = puntajesLatinos(analisis.muestra);
        int delLibro = puntajes.aciertos.getOrDefault(libro.codigo(), 0);
        List<Map.Entry<String, Integer>> candidatas = new ArrayList<>();
        for (Map.Entry<String, Integer> e : puntajes.aciertos.entrySet()) {
            if (!e.getKey().equals(libro.codigo()) && e.getValue() > 0 && e.getValue() >= delLibro
                    && (long) e.getValue() * 100 >= (long) puntajes.terminos * MINIMO_VACIAS_POR_CIEN) {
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
