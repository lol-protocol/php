package chatlibros;

import java.io.IOException;
import java.io.UncheckedIOException;
import java.nio.file.Files;
import java.nio.file.Path;
import java.util.ArrayList;
import java.util.Arrays;
import java.util.HashMap;
import java.util.HashSet;
import java.util.List;
import java.util.Locale;
import java.util.Map;
import java.util.Set;
import java.util.regex.Matcher;
import java.util.regex.Pattern;

/**
 * Port de src/Texto/Idioma.php: lo que sabe el chat de un idioma, leído de datos/estaticos/idiomas/&lt;código&gt;.tsv (los mismos
 * archivos que lee PHP). Normalizador y divide en palabras un texto, saca la raíz, reconoce las preguntas, responde
 * en ese idioma y detecta el idioma de un texto. pruebas/datos/vectores-idiomas.tsv comprueba que dé lo mismo que PHP.
 */
public final class Idioma {
    public static final String GENERICO = "und";
    /** Orden en que se prueban los idiomas al detectar; el primero gana los empates. */
    public static final List<String> CODIGOS = List.of("es", "en", "fr", "pt", "it", "de", "ru", "zh", "ja");

    static final Pattern LETRAS_Y_CIFRAS = Pattern.compile("[\\p{L}\\p{M}\\p{N}]+");
    static final Pattern NO_LETRAS = Pattern.compile("[^\\p{L}\\p{M}\\p{N}]+");
    private static final Map<String, Idioma> CACHE = new HashMap<>();

    private final String codigo;
    private final String nombre;
    private final String escritura;
    private final boolean cortarHiragana;
    private final Map<String, String> datos;
    private final Set<String> vacias = new HashSet<>();
    private final Raiz raiz;

    private Idioma(Map<String, String> datos, String codigoPorDefecto) {
        this.datos = datos;
        this.codigo = datos.getOrDefault("codigo", codigoPorDefecto);
        this.nombre = datos.getOrDefault("nombre", codigoPorDefecto);
        this.escritura = datos.getOrDefault("escritura", "latina");
        this.cortarHiragana = "si".equals(datos.get("cortar-hiragana"));
        vacias.addAll(lista(datos.getOrDefault("vacias", "")));
        this.raiz = Raiz.desdePerfil(datos, Integer.parseInt(datos.getOrDefault("raiz-minima", "3")), "si".equals(datos.get("doble-consonante")));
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

    /** Si se escribe sin espacios (chino y japonés). */
    public boolean esCjk() {
        return escritura.equals("cjk");
    }

    /** Lo que separa dos palabras u oraciones: un espacio, o nada en chino y japonés. */
    public String espacio() {
        return esCjk() ? "" : " ";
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
            for (String[] fila : Lineas.filasDelArchivo(ruta, 2)) {
                datos.put(fila[0], fila.length > 1 ? fila[1] : "");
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

    /** El idioma con que se lee lo que no dice el suyo: español. */
    public static Idioma predeterminado() {
        return cargar("es");
    }

    public static Idioma generico() {
        Idioma idioma = porCodigo(GENERICO);
        if (idioma == null) {
            throw new IllegalStateException("Falta datos/estaticos/idiomas/und.tsv");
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

    static List<String> lista(String valor) {
        return valor.isEmpty() ? List.of() : Arrays.asList(valor.split("\\|", -1));
    }

    static int largo(String texto) {
        return texto.codePointCount(0, texto.length());
    }

    // ---- texto ----------------------------------------------------------------------------------

    /** Minúsculas y sin marcas (ver Plegado). */
    public String normalizar(String texto) {
        return Plegado.plegar(texto);
    }

    /** Las palabras de un texto, ya normalizadas, en orden y sin las vacías (en chino y japonés, caracteres y pares). */
    public List<String> palabras(String texto) {
        List<String> palabras = new ArrayList<>();
        for (String[] forma : formas(texto)) {
            palabras.add(forma[0]);
        }
        return palabras;
    }

    /** Lo mismo, pero cada palabra con la forma en que está escrita en el texto (minúsculas, con acentos). */
    public List<String[]> formas(String texto) {
        List<String[]> formas = new ArrayList<>();
        Matcher m = LETRAS_Y_CIFRAS.matcher(texto.toLowerCase(Locale.ROOT));
        while (m.find()) {
            String escrita = m.group();
            String corrida = normalizar(escrita);
            if (esCjk()) {
                for (Cjk.Trozo trozo : Cjk.partirPorEscritura(corrida)) {
                    if (trozo.esCjk()) {
                        for (String t : Cjk.terminos(trozo.texto(), this::corta)) {
                            formas.add(new String[] {t, t});
                        }
                    } else if (largo(trozo.texto()) >= 2 && !vacias.contains(trozo.texto())) {
                        formas.add(new String[] {trozo.texto(), trozo.texto()});
                    }
                }
            } else if (largo(corrida) >= 2 && !vacias.contains(corrida)) {
                formas.add(new String[] {corrida, escrita});
            }
        }
        return formas;
    }

    /** Los términos de búsqueda: las palabras con la raíz aplicada. */
    public List<String> terminos(String texto) {
        List<String> terminos = new ArrayList<>();
        for (String palabra : palabras(texto)) {
            terminos.add(raiz(palabra));
        }
        return terminos;
    }

    // ---- preguntas y respuestas -----------------------------------------------------------------

    private static final Pattern MARCA = Pattern.compile("\\{(\\w+)\\}");

    /** Un mensaje del perfil con {titulo}, {autor}, {temas}… reemplazados de una vez: un título que diga «{autor}» se queda como está. */
    public String mensaje(String clave, String... clavesYValores) {
        Map<String, String> valores = new HashMap<>();
        for (int i = 0; i + 1 < clavesYValores.length; i += 2) {
            valores.put(clavesYValores[i], clavesYValores[i + 1]);
        }
        return MARCA.matcher(datos.getOrDefault("mensaje." + clave, ""))
                .replaceAll(m -> Matcher.quoteReplacement(valores.getOrDefault(m.group(1), m.group())));
    }

    /** Lo que dice el libro, entre comillas: en chino y japonés no son las de los títulos (ver Idioma.php). */
    public String citarPasaje(String texto) {
        return mensaje(datos.containsKey("mensaje.comillas-de-cita") ? "comillas-de-cita" : "comillas", "texto", texto);
    }

    /** Las etiquetas de «Título:», «Autor:», «Idioma:» y «Capítulo» de este idioma. */
    public List<String> etiquetas(String nombre) {
        return lista(datos.getOrDefault("etiqueta." + nombre, ""));
    }

    public String capituloRegex() {
        String r = datos.getOrDefault("capitulo-regex", "");
        return r.isEmpty() ? null : r;
    }

    /** Raíz muy simple de una palabra (ver Raiz). En chino y japonés no hay raíz. */
    public String raiz(String palabra) {
        return esCjk() ? palabra : raiz.de(palabra);
    }

    /** «saludo», «ayuda», «autor», «titulo» o «resumen» si la pregunta se contesta con reglas; si no, null (ver Intenciones). */
    public String intencion(String pregunta) {
        return Intenciones.de(this, pregunta);
    }

    /** La misma, con el título y el autor del libro (ver Intenciones.de). */
    String intencion(String pregunta, String nombres) {
        return Intenciones.de(this, pregunta, nombres);
    }

    /** Las frases de una clave del perfil («intencion.saludo.inicio»…). */
    public List<String> frases(String clave) {
        return lista(datos.getOrDefault(clave, ""));
    }

    public boolean esVacia(String palabra) {
        return vacias.contains(palabra);
    }

    /** Si el carácter (de chino o japonés) corta el texto en vez de ser un término: las vacías y, en japonés, el hiragana. */
    private boolean corta(String caracter) {
        return vacias.contains(caracter) || (cortarHiragana && Cjk.esHiragana(caracter.codePointAt(0)));
    }
}
