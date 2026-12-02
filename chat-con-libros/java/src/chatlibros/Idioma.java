package chatlibros;

import java.io.IOException;
import java.io.UncheckedIOException;
import java.nio.charset.StandardCharsets;
import java.nio.file.Files;
import java.nio.file.Path;
import java.util.ArrayList;
import java.util.Arrays;
import java.util.Comparator;
import java.util.HashMap;
import java.util.HashSet;
import java.util.List;
import java.util.Locale;
import java.util.Map;
import java.util.Set;
import java.util.regex.Matcher;
import java.util.regex.Pattern;

/**
 * Port de src/Idioma.php: lo que sabe el chat de un idioma, leído de datos/idiomas/&lt;código&gt;.tsv (los mismos
 * archivos que lee PHP). Normaliza y divide en palabras un texto, saca la raíz, reconoce las preguntas, responde
 * en ese idioma y detecta el idioma de un texto. pruebas/vectores-idiomas.tsv comprueba que dé lo mismo que PHP.
 */
public final class Idioma {
    public static final String GENERICO = "und";
    /** Orden en que se prueban los idiomas al detectar; el primero gana los empates. */
    public static final List<String> CODIGOS = List.of("es", "en", "fr", "pt", "it", "de", "ru", "zh", "ja");

    private static final int TERMINOS_PARA_DETECTAR = 3000;
    private static final int MINIMO_VACIAS_POR_CIEN = 12;
    private static final Pattern LETRAS_Y_CIFRAS = Pattern.compile("[\\p{L}\\p{M}\\p{N}]+");
    private static final Pattern NO_LETRAS = Pattern.compile("[^\\p{L}\\p{M}\\p{N}]+");
    private static final Map<String, Idioma> CACHE = new HashMap<>();

    private final String codigo;
    private final String nombre;
    private final String escritura;
    private final int raizMinima;
    private final boolean cortarHiragana;
    private final boolean dobleConsonante;
    private final Map<String, String> datos;
    private final Set<String> vacias = new HashSet<>();
    private final List<String[]> plural = new ArrayList<>();
    private final List<String[]> sufijos = new ArrayList<>();

    private Idioma(Map<String, String> datos, String codigoPorDefecto) {
        this.datos = datos;
        this.codigo = datos.getOrDefault("codigo", codigoPorDefecto);
        this.nombre = datos.getOrDefault("nombre", codigoPorDefecto);
        this.escritura = datos.getOrDefault("escritura", "latina");
        this.raizMinima = Integer.parseInt(datos.getOrDefault("raiz-minima", "3"));
        this.cortarHiragana = "si".equals(datos.get("cortar-hiragana"));
        this.dobleConsonante = "si".equals(datos.get("doble-consonante"));
        vacias.addAll(lista(datos.getOrDefault("vacias", "")));
        for (String par : lista(datos.getOrDefault("plural", ""))) {
            int dos = par.indexOf(':');
            plural.add(new String[] {par.substring(0, dos), par.substring(dos + 1)});
        }
        for (String s : lista(datos.getOrDefault("sufijos", ""))) {
            int flecha = s.indexOf('>');
            sufijos.add(flecha >= 0 ? new String[] {s.substring(0, flecha), s.substring(flecha + 1)} : new String[] {s, ""});
        }
        // De la terminación más larga a la más corta (estable: a igual largo, el orden del archivo).
        sufijos.sort(Comparator.comparingInt((String[] a) -> -a[0].codePointCount(0, a[0].length())));
    }

    public String codigo() {
        return codigo;
    }

    public String nombre() {
        return nombre;
    }

    public String escritura() {
        return escritura;
    }

    /** El perfil de un código («es», «zh»…); null si no hay uno. */
    public static synchronized Idioma porCodigo(String codigo) {
        if (CACHE.containsKey(codigo)) {
            return CACHE.get(codigo);
        }
        if (!codigo.matches("[a-z]{2,3}")) {
            return null;
        }
        Path ruta = Datos.carpeta().resolve("idiomas").resolve(codigo + ".tsv");
        if (!Files.isRegularFile(ruta)) {
            return null;
        }
        Map<String, String> datos = new HashMap<>();
        try {
            for (String linea : Files.readAllLines(ruta, StandardCharsets.UTF_8)) {
                if (linea.isEmpty() || linea.charAt(0) == '#') {
                    continue;
                }
                int tab = linea.indexOf('\t');
                datos.put(tab < 0 ? linea : linea.substring(0, tab), tab < 0 ? "" : linea.substring(tab + 1));
            }
        } catch (IOException e) {
            throw new UncheckedIOException(e);
        }
        Idioma idioma = new Idioma(datos, codigo);
        CACHE.put(codigo, idioma);
        return idioma;
    }

    /** Lo mismo, pero con «und» cuando no hay perfil. */
    public static Idioma cargar(String codigo) {
        Idioma idioma = porCodigo(codigo);
        return idioma != null ? idioma : generico();
    }

    public static Idioma generico() {
        Idioma idioma = porCodigo(GENERICO);
        if (idioma == null) {
            throw new IllegalStateException("Falta datos/idiomas/und.tsv");
        }
        return idioma;
    }

    /** Los idiomas con perfil, en el orden de CODIGOS. */
    public static List<Idioma> todos() {
        List<Idioma> idiomas = new ArrayList<>();
        for (String codigo : CODIGOS) {
            Idioma idioma = porCodigo(codigo);
            if (idioma != null) {
                idiomas.add(idioma);
            }
        }
        return idiomas;
    }

    private static List<String> lista(String valor) {
        return valor.isEmpty() ? List.of() : Arrays.asList(valor.split("\\|", -1));
    }

    private static int largo(String s) {
        return s.codePointCount(0, s.length());
    }

    // ---- texto ----------------------------------------------------------------------------------

    /** Minúsculas y sin marcas (ver Plegado). */
    public String normalizar(String s) {
        return Plegado.plegar(s);
    }

    /** Las palabras de un texto, ya normalizadas, en orden y sin las vacías (en chino y japonés, caracteres y pares). */
    public List<String> palabras(String s) {
        List<String> palabras = new ArrayList<>();
        for (String[] forma : formas(s)) {
            palabras.add(forma[0]);
        }
        return palabras;
    }

    /** Lo mismo, pero cada palabra con la forma en que está escrita en el texto (minúsculas, con acentos). */
    public List<String[]> formas(String s) {
        List<String[]> formas = new ArrayList<>();
        Matcher m = LETRAS_Y_CIFRAS.matcher(s.toLowerCase(Locale.ROOT));
        while (m.find()) {
            String escrita = m.group();
            String corrida = normalizar(escrita);
            if (escritura.equals("cjk")) {
                for (Trozo trozo : partirPorEscritura(corrida)) {
                    if (trozo.esCjk) {
                        for (String t : terminosCjk(trozo.texto)) {
                            formas.add(new String[] {t, t});
                        }
                    } else if (largo(trozo.texto) >= 2 && !vacias.contains(trozo.texto)) {
                        formas.add(new String[] {trozo.texto, trozo.texto});
                    }
                }
            } else if (largo(corrida) >= 2 && !vacias.contains(corrida)) {
                formas.add(new String[] {corrida, escrita});
            }
        }
        return formas;
    }

    /** Los términos de búsqueda: las palabras con la raíz aplicada. */
    public List<String> terminos(String s) {
        List<String> terminos = new ArrayList<>();
        for (String palabra : palabras(s)) {
            terminos.add(raiz(palabra));
        }
        return terminos;
    }

    /** Raíz muy simple: el plural y una terminación de la lista, si queda una raíz de raiz-minima letras o más. */
    public String raiz(String palabra) {
        if (escritura.equals("cjk")) {
            return palabra;
        }
        String p = palabra;
        for (String[] par : plural) {
            if (largo(p) > Integer.parseInt(par[1]) && p.endsWith(par[0])) {
                p = p.substring(0, p.length() - par[0].length());
                break;
            }
        }
        for (String[] par : sufijos) {
            if (p.endsWith(par[0]) && largo(p) - largo(par[0]) >= raizMinima) {
                String raiz = p.substring(0, p.length() - par[0].length()) + par[1];
                return dobleConsonante ? sinConsonanteDoble(raiz) : raiz;
            }
        }
        return p;
    }

    /** «stopp» → «stop», pero «ball» y «pass» se quedan como están (ll, ss y zz son normales). */
    private static String sinConsonanteDoble(String raiz) {
        int n = raiz.length();
        if (n >= 2 && raiz.charAt(n - 1) == raiz.charAt(n - 2) && "bcdfghjkmnpqrtvwxy".indexOf(raiz.charAt(n - 1)) >= 0) {
            return raiz.substring(0, n - 1);
        }
        return raiz;
    }

    // ---- chino y japonés ------------------------------------------------------------------------

    static boolean esCjk(int cp) {
        return (cp >= 0x3400 && cp <= 0x4DBF) || (cp >= 0x4E00 && cp <= 0x9FFF) || (cp >= 0xF900 && cp <= 0xFAFF)
                || (cp >= 0x20000 && cp <= 0x2FA1F) || (cp >= 0x3040 && cp <= 0x30FF) || (cp >= 0x31F0 && cp <= 0x31FF);
    }

    static boolean esHiragana(int cp) {
        return cp >= 0x3040 && cp <= 0x309F;
    }

    private record Trozo(boolean esCjk, String texto) {
    }

    private static List<Trozo> partirPorEscritura(String corrida) {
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

    private List<String> terminosCjk(String trozo) {
        List<String> terminos = new ArrayList<>();
        List<String> segmento = new ArrayList<>();
        for (int cp : trozo.codePoints().toArray()) {
            String c = new String(Character.toChars(cp));
            if (vacias.contains(c) || (cortarHiragana && esHiragana(cp))) {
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

    // ---- preguntas y respuestas -----------------------------------------------------------------

    /** «saludo», «ayuda», «autor», «titulo» o «resumen» si la pregunta es de las que se contestan con reglas; si no, null. */
    public String intencion(String pregunta) {
        String q = NO_LETRAS.matcher(normalizar(pregunta)).replaceAll(" ").trim();
        if (q.isEmpty()) {
            return null;
        }
        boolean cjk = escritura.equals("cjk");
        String texto = cjk ? q.replace(" ", "") : " " + q + " ";
        if (coincide("intencion.saludo.inicio", true, texto, cjk)) {
            return "saludo";
        }
        if (coincide("intencion.ayuda.contiene", false, texto, cjk)) {
            return "ayuda";
        }
        if (coincide("intencion.autor.contiene", false, texto, cjk)) {
            return "autor";
        }
        if (coincide("intencion.titulo.contiene", false, texto, cjk)) {
            return "titulo";
        }
        if (coincide("intencion.resumen.inicio", true, texto, cjk) || coincide("intencion.resumen.contiene", false, texto, cjk)) {
            return "resumen";
        }
        return null;
    }

    private boolean coincide(String clave, boolean alInicio, String texto, boolean cjk) {
        for (String frase : lista(datos.getOrDefault(clave, ""))) {
            String f = cjk ? frase.replace(" ", "") : " " + frase + " ";
            if (alInicio ? texto.startsWith(f) : texto.contains(f)) {
                return true;
            }
        }
        return false;
    }

    /** Un mensaje del perfil con {titulo}, {autor}, {temas}… reemplazados, en el orden en que se dan. */
    public String mensaje(String clave, String... clavesYValores) {
        String texto = datos.getOrDefault("mensaje." + clave, "");
        for (int i = 0; i + 1 < clavesYValores.length; i += 2) {
            texto = texto.replace("{" + clavesYValores[i] + "}", clavesYValores[i + 1]);
        }
        return texto;
    }

    /** Las etiquetas de «Título:», «Autor:», «Idioma:» y «Capítulo» de este idioma. */
    public List<String> etiquetas(String nombre) {
        return lista(datos.getOrDefault("etiqueta." + nombre, ""));
    }

    public String capituloRegex() {
        String r = datos.getOrDefault("capitulo-regex", "");
        return r.isEmpty() ? null : r;
    }

    // ---- detección ------------------------------------------------------------------------------

    /** El idioma de un texto: por la escritura y, en alfabeto latino, por cuál tiene más palabras vacías (mín. 12 %). */
    public static Idioma detectar(String texto) {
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
            } else if (esCjk(cp)) {
                han++;
            } else if (cp >= 0x0400 && cp <= 0x052F) {
                cirilico++;
            }
        }
        if (letras == 0) {
            return generico();
        }
        if (kana * 20 >= letras) {
            return cargar("ja");
        }
        if (han * 5 >= letras) {
            return cargar("zh");
        }
        if (cirilico * 5 >= letras * 2) {
            return cargar("ru");
        }

        String muestra = new String(cps, 0, cps.length);
        Matcher m = LETRAS_Y_CIFRAS.matcher(generico().normalizar(muestra));
        List<String> terminos = new ArrayList<>();
        while (m.find() && terminos.size() < TERMINOS_PARA_DETECTAR) {
            terminos.add(m.group());
        }
        Idioma mejor = null;
        int mejorAciertos = 0;
        for (Idioma idioma : todos()) {
            if (!idioma.escritura.equals("latina")) {
                continue;
            }
            int aciertos = 0;
            for (String t : terminos) {
                if (idioma.vacias.contains(t)) {
                    aciertos++;
                }
            }
            if (aciertos > mejorAciertos) {
                mejor = idioma;
                mejorAciertos = aciertos;
            }
        }
        if (mejor == null || terminos.isEmpty() || (long) mejorAciertos * 100 < (long) terminos.size() * MINIMO_VACIAS_POR_CIEN) {
            return generico();
        }
        return mejor;
    }
}
