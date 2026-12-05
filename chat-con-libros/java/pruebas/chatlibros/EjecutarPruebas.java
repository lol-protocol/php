package chatlibros;

import java.io.FileDescriptor;
import java.io.FileOutputStream;
import java.io.IOException;
import java.io.PrintStream;
import java.nio.charset.StandardCharsets;
import java.nio.file.Files;
import java.nio.file.Path;
import java.util.ArrayList;
import java.util.LinkedHashMap;
import java.util.List;
import java.util.Map;
import java.nio.charset.Charset;
import java.util.Locale;

/**
 * Pruebas del port a Java, sin dependencias. Se corren desde la carpeta del proyecto
 * (chat-con-libros/) y comprueban lo mismo que pruebas/ejecutar.php:
 *
 *   javac -encoding UTF-8 -d /tmp/out $(find java -name '*.java')
 *   java -cp /tmp/out chatlibros.EjecutarPruebas
 */
public final class EjecutarPruebas {
    private static int total = 0;
    private static int fallos = 0;

    private static byte[] unir(byte[] a, byte[] b) {
        byte[] r = new byte[a.length + b.length];
        System.arraycopy(a, 0, r, 0, a.length);
        System.arraycopy(b, 0, r, a.length, b.length);
        return r;
    }

    private EjecutarPruebas() {
    }

    private static void comprobar(String nombre, boolean ok, String detalle) {
        total++;
        if (ok) {
            System.out.println("  ok    " + nombre);
            return;
        }
        fallos++;
        System.out.println("  FALLA " + nombre + (detalle.isEmpty() ? "" : " — " + detalle));
    }

    private static void comprobar(String nombre, boolean ok) {
        comprobar(nombre, ok, "");
    }

    private static List<String> codigos(List<Idioma> idiomas) {
        return idiomas.stream().map(Idioma::codigo).toList();
    }

    private static List<String> terminos(String codigo, String texto) {
        return Idioma.cargar(codigo).terminos(texto);
    }

    /** Aciertos y total de pruebas/evaluacion.tsv: el primer o segundo resultado es un pasaje aceptable. */
    private static int[] evaluar(Path raiz, Indice indice, Sinonimos sinonimos) throws IOException {
        int aciertos = 0;
        int filas = 0;
        for (String[] campos : Lineas.filasDelArchivo(raiz.resolve("pruebas/evaluacion.tsv"))) {
            List<String> terminos = Normaliza.terminos(campos[0]);
            if (sinonimos != null) {
                terminos = sinonimos.expandir(terminos);
            }
            List<String> aceptables = List.of(campos[1].split(","));
            filas++;
            for (Indice.Resultado r : indice.buscar(terminos, Conversador.MAX_CITAS)) {
                if (r.puntaje() >= Conversador.UMBRAL && aceptables.contains(String.valueOf(r.pasaje()))) {
                    aciertos++;
                    break;
                }
            }
        }
        return new int[] {aciertos, filas};
    }

    private static Path raiz;
    private static Libro libro;
    private static Sinonimos sinonimos;
    private static Conversador conversador;
    private static Indice indiceLibro;
    private static Map<String, Libro> muestras;
    private static Map<String, Conversador> conversadores;

    /** Una sección de pruebas: si lanza una excepción cuenta como una FALLA en vez de tumbar todo el recorrido. */
    @FunctionalInterface
    private interface Seccion {
        void correr() throws Exception;
    }

    private static void seccion(String titulo, Seccion cuerpo) {
        System.out.println(titulo);
        try {
            cuerpo.correr();
        } catch (Throwable e) {
            comprobar(titulo + ": la sección terminó con una excepción", false, e.toString());
        }
    }

    private static void normaliza() throws Exception {
        comprobar("texto quita acentos y pasa a minúsculas",
                Normaliza.texto("Él dijo: ¡Mañana, en la CAÑADA!").equals("el dijo: ¡manana, en la canada!"));
        comprobar("palabras descarta vacías y cortas",
                Normaliza.palabras("Los sueños de la casa, y a").equals(List.of("suenos", "casa")));
        comprobar("raiz quita -es y -s",
                Normaliza.raiz("reyes").equals("rey") && Normaliza.raiz("relojeros").equals("relojero"));
        comprobar("raiz deja las palabras cortas",
                Normaliza.raiz("mes").equals("mes") && Normaliza.raiz("casa").equals("casa"));
        comprobar("raiz quita terminaciones verbales y -mente", Normaliza.raiz("esperaban").equals("esper")
                && Normaliza.raiz("llegando").equals("lleg") && Normaliza.raiz("claramente").equals("clara"));
        comprobar("raiz no destroza las palabras cortas", Normaliza.raiz("mar").equals("mar")
                && Normaliza.raiz("mujer").equals("mujer") && Normaliza.raiz("mente").equals("mente"));
        comprobar("«pasó», «sucedió», «hizo»… (el molde de la pregunta) no cuentan como palabras de búsqueda",
                Normaliza.palabras("¿Qué pasó, sucedió u ocurrió? ¿Qué hizo? Lo que pasa y hace.").isEmpty()
                        && Normaliza.palabras("¿Qué pasó con el naranjo?").equals(List.of("naranjo")));
        comprobar("terminos aplica raíz", Normaliza.terminos("Los sueños de los relojeros").equals(List.of("sueno", "relojero")));
    }

    private static void libro() throws Exception {
        comprobar("lee título y autor",
                libro.titulo().equals("Las horas de Tomás") && libro.autor().startsWith("Elena Varela"));
        comprobar("cuenta los 10 pasajes", libro.pasajes().size() == 10, String.valueOf(libro.pasajes().size()));
        comprobar("asigna el capítulo a cada pasaje",
                libro.pasajes().get(0).capitulo().equals("Capítulo 1: El relojero")
                        && libro.pasajes().get(5).capitulo().equals("Capítulo 2: La carta")
                        && libro.pasajes().get(9).capitulo().equals("Capítulo 3: El puerto"));
        boolean sinEncabezados = libro.pasajes().stream().noneMatch(p -> p.texto().contains("Autor:"));
        comprobar("no mete los títulos ni los encabezados como pasajes", sinEncabezados);
        Libro sin = Libro.desdeTexto("Un párrafo suelto.\n\nOtro.");
        comprobar("sin título ni autor usa valores por defecto",
                sin.titulo().equals("Libro sin título") && sin.autor().equals("autor desconocido"));
        comprobar("un párrafo de varias líneas se une",
                Libro.desdeTexto("Línea uno\nlínea dos\n\nFin").pasajes().get(0).texto().equals("Línea uno línea dos"));
        comprobar("quita el BOM de UTF-8", Libro.desdeTexto("﻿Título: X\n\nHola").titulo().equals("X"));
    }

    private static void sinonimos() throws Exception {
        Sinonimos sin2 = Sinonimos.desdeTexto("# comentario\ncarta, mensaje, misiva\n\npuerto, muelle");
        comprobar("agrega los del grupo después de los originales",
                sin2.expandir(List.of("mensaje")).equals(List.of("mensaje", "carta", "misiva")));
        comprobar("no repite lo que ya estaba",
                sin2.expandir(List.of("carta", "misiva")).equals(List.of("carta", "misiva", "mensaje")));
        comprobar("lo que no está en ningún grupo no cambia", sin2.expandir(List.of("reloj")).equals(List.of("reloj")));
        comprobar("las palabras valen con acento y plural",
                Sinonimos.desdeTexto("épocas, tiempos").expandir(List.of("epoca")).equals(List.of("epoca", "tiempo")));
        comprobar("un archivo que no existe se salta",
                Sinonimos.desdeArchivos(Path.of("/no/existe.tsv")).expandir(List.of("a1")).equals(List.of("a1")));
    }

    private static void indice() throws Exception {
        Indice indice = new Indice(List.of(List.of("gato", "perro"), List.of("perro", "perro", "casa"), List.of("mar", "sal")));
        comprobar("el pasaje con más repeticiones gana", indice.buscar(List.of("perro"), 3).get(0).pasaje() == 1);
        comprobar("un término ausente da puntaje 0", indice.buscar(List.of("dragon"), 1).get(0).puntaje() == 0.0);
        comprobar("los empates los decide el número de pasaje",
                new Indice(List.of(List.of("x"), List.of("x"))).buscar(List.of("x"), 2).get(0).pasaje() == 0);
        comprobar("puntaje coseno máximo 1 para el mismo pasaje",
                Math.abs(indice.buscar(List.of("mar", "sal"), 1).get(0).puntaje() - 1.0) < 1e-9);
    }

    private static void conversador() throws Exception {
        comprobar("saluda con el título", conversador.responder("hola").contains("Las horas de Tomás"));
        comprobar("dice quién lo escribió",
                conversador.responder("¿quién escribió esto?").contains("lo escribió Elena Varela"));
        comprobar("dice cómo se llama",
                conversador.responder("¿cómo se llama?").equals("El libro se llama «Las horas de Tomás»."));
        String resumen = conversador.responder("¿de qué trata?");
        comprobar("resume con temas y el inicio", resumen.contains("trata sobre: ") && resumen.contains("Empieza así"));
        comprobar("un tema del libro cita pasajes con su capítulo",
                conversador.responder("¿qué pasa con la carta de la hermana?").contains("[Capítulo 2: La carta]"));
        comprobar("cita el pasaje sobre la llave", conversador.responder("la llave de la torre").contains("llave de la torre"));
        comprobar("no inventa lo que no está", conversador.responder("¿hay dragones?").startsWith("No encuentro eso"));
        comprobar("pregunta vacía", conversador.responder("   ").equals("Escribe una pregunta sobre el libro."));
        comprobar("con sinónimos, «mensaje» encuentra la carta",
                conversador.responder("¿qué decía el mensaje?").contains("[Capítulo 2: La carta]"));
        comprobar("sin sinónimos, «mensaje» no está en el libro",
                new Conversador(libro).responder("¿qué decía el mensaje?").startsWith("No encuentro eso"));
        comprobar("intencion es null cuando hay que buscar en el libro",
                conversador.intencion("¿qué pasa con la carta?") == null && conversador.intencion("hola") != null);
        List<Conversador.Cita> pp = conversador.pasajesPara("el puerto y el café", 3);
        comprobar("pasajesPara devuelve capítulo, texto y puntaje, del mayor al menor",
                !pp.isEmpty() && pp.get(0).capitulo().equals("Capítulo 3: El puerto")
                        && (pp.size() < 2 || pp.get(1).puntaje() <= pp.get(0).puntaje()));
        comprobar("pasajesPara no devuelve nada bajo el umbral", conversador.pasajesPara("dragones", 2).isEmpty());
        comprobar("\"qué dice el autor sobre X\" busca, no da el autor",
                conversador.responder("qué dice el autor sobre la lluvia").contains("Esto dice el libro"));
        comprobar("extracto corta en un espacio y agrega «…»",
                Conversador.extracto("palabra ".repeat(100), 50).equals("palabra palabra palabra palabra palabra palabra…"));
        comprobar("extracto no toca un texto corto", Conversador.extracto("corto", 50).equals("corto"));
    }

    private static void vectores() throws Exception {
        indiceLibro = new Indice(libro.pasajes().stream()
                .map(p -> Normaliza.terminos(p.texto())).toList());
        int filas = 0;
        for (String[] campos : Lineas.filasDelArchivo(raiz.resolve("pruebas/vectores.tsv"))) {
            Indice.Resultado mejor = indiceLibro.buscar(sinonimos.expandir(Normaliza.terminos(campos[0])), 1).get(0);
            filas++;
            String obtenido = String.format(Locale.ROOT, "%.6f", mejor.puntaje());
            comprobar("«" + campos[0] + "» → pasaje " + campos[1] + ", puntaje " + campos[2],
                    Integer.parseInt(campos[1]) == mejor.pasaje() && obtenido.equals(campos[2]),
                    "obtuve pasaje " + mejor.pasaje() + ", puntaje " + obtenido);
    }
    comprobar("el archivo tiene consultas", filas > 0);
    }

    private static void codificacion() throws Exception {
        Path tmp = Files.createTempDirectory("chat-libros-java-");
        String original = "Título: El año del señor\nAutor: José Ñandú\n\n# Capítulo 1: La niñez\n\nLa señora cantó una canción en la montaña, bajo el cielo azul.\n";
        Map<String, byte[]> codificaciones = new LinkedHashMap<>();
        codificaciones.put("UTF-8", original.getBytes(StandardCharsets.UTF_8));
        codificaciones.put("UTF-8 con marca", unir(new byte[] {(byte) 0xEF, (byte) 0xBB, (byte) 0xBF}, original.getBytes(StandardCharsets.UTF_8)));
        codificaciones.put("Windows-1252", original.getBytes(Charset.forName("windows-1252")));
        codificaciones.put("UTF-16 LE", unir(new byte[] {(byte) 0xFF, (byte) 0xFE}, original.getBytes(StandardCharsets.UTF_16LE)));
        codificaciones.put("UTF-16 BE", unir(new byte[] {(byte) 0xFE, (byte) 0xFF}, original.getBytes(StandardCharsets.UTF_16BE)));
        Path archivo = tmp.resolve("libro.txt");
        for (Map.Entry<String, byte[]> e : codificaciones.entrySet()) {
            Files.write(archivo, e.getValue());
            Libro leido = Libro.desdeArchivo(archivo);
            comprobar("un .txt en " + e.getKey() + " se lee bien (título, autor y texto con ñ y acentos)",
                    leido.titulo().equals("El año del señor") && leido.autor().equals("José Ñandú") && leido.pasajes().size() == 1
                            && leido.pasajes().get(0).texto().contains("La señora cantó una canción en la montaña"),
                    leido.titulo() + " | " + leido.autor());
    }
    comprobar("Normaliza.aUtf8 no convierte dos veces un UTF-8 válido",
            Normaliza.aUtf8("año señor".getBytes(StandardCharsets.UTF_8)).equals("año señor") && Normaliza.aUtf8(new byte[0]).isEmpty());
    Path sinTsv = tmp.resolve("sin.tsv");
    Files.write(sinTsv, "épocas, tiempos\n".getBytes(Charset.forName("windows-1252")));
    comprobar("un archivo de sinónimos en Windows-1252 también se lee",
            Sinonimos.desdeArchivos(sinTsv).expandir(List.of("epoca")).equals(List.of("epoca", "tiempo")));
    comprobar("Lineas.filas parte cada línea útil en campos por tabulador, con un tope opcional",
            Lineas.filas("a\tb\tc\n# nota\n\nd\te").stream().map(f -> String.join("|", f)).toList().equals(List.of("a|b|c", "d|e"))
                    && String.join("|", Lineas.filas("a\tb\tc", 2).get(0)).equals("a|b\tc"));
    comprobar("Lineas.utiles salta las líneas vacías, las de solo espacios y los comentarios, con cualquier salto de línea",
            Lineas.utiles("a\tb\r\n\r\n# nota\n   # otra\n  \nc\rd").equals(List.of("a\tb", "c", "d")));
    comprobar("Lineas.de parte con CRLF, LF y CR", Lineas.de("a\r\nb\nc\rd").equals(List.of("a", "b", "c", "d")));
    Path datos = tmp.resolve("datos.tsv");
    Files.write(datos, "# comentario\nñandú\tvalor\n".getBytes(Charset.forName("windows-1252")));
    List<String[]> filasDeDatos = Lineas.filasDelArchivo(datos);
    comprobar("Lineas.filasDelArchivo lee un archivo en cualquier codificación, y no da nada si no se puede leer",
            filasDeDatos.size() == 1 && filasDeDatos.get(0)[0].equals("ñandú") && filasDeDatos.get(0)[1].equals("valor")
                    && Lineas.filasDelArchivo(tmp.resolve("no-existe.tsv")).isEmpty());
    comprobar("Normaliza.leer da el texto en UTF-8, y null si no hay archivo o es una carpeta",
            "# comentario\nñandú\tvalor\n".equals(Normaliza.leer(datos)) && Normaliza.leer(tmp.resolve("no-existe.tsv")) == null && Normaliza.leer(tmp) == null);
    Files.delete(datos);
    Files.delete(archivo);
    Files.delete(sinTsv);
    Files.delete(tmp);
    }

    private static void evaluacion() throws Exception {
        int[] conSin = evaluar(raiz, indiceLibro, sinonimos);
        int[] sinSin = evaluar(raiz, indiceLibro, null);
        System.out.println("  con sinónimos: " + conSin[0] + " de " + conSin[1] + "; sin sinónimos: " + sinSin[0] + " de " + sinSin[1]);
        comprobar("con sinónimos acierta todas las preguntas de la evaluación", conSin[1] > 0 && conSin[0] == conSin[1],
                conSin[0] + " de " + conSin[1]);
        comprobar("los sinónimos mejoran la búsqueda", conSin[0] > sinSin[0], "con " + conSin[0] + ", sin " + sinSin[0]);
    }

    private static void idiomas() throws Exception {
        comprobar("hay un perfil para cada uno de los 9 idiomas y uno genérico", Idioma.todos().size() == 9
                && Idioma.porCodigo("und") != null && Idioma.todos().stream().map(Idioma::codigo).toList().equals(Idioma.CODIGOS));
        comprobar("un código sin perfil da el genérico, y uno que no es un código, null", Idioma.cargar("fi").codigo().equals("und")
                && Idioma.porCodigo("../etc") == null && Idioma.porCodigo("") == null);
        comprobar("plegar quita las marcas de las lenguas con alfabeto latino", Normaliza.texto("Ñandú, Straße, Łódź, ångström, ø, œuvre").equals("nandu, strasse, lodz, angstrom, o, oeuvre"));
        comprobar("plegar une la forma compuesta y la descompuesta de una letra",
                Normaliza.texto("café").equals(Normaliza.texto("café")) && Normaliza.texto("café").equals("cafe"));
        comprobar("plegar pliega la ё rusa a е y deja la й", Normaliza.texto("Ёлка и ЙОГУРТ").equals("елка и йогурт"));
        comprobar("plegar no toca el chino ni el japonés", Normaliza.texto("钟表匠 トマス").equals("钟表匠 トマス"));
        comprobar("es: plural y terminaciones, como siempre", terminos("es", "los relojeros esperaban claramente").equals(List.of("relojero", "esper", "clara")));
        comprobar("en: plural, -ed, -ing, -ies y consonante doble", terminos("en", "stopped running stories walking boxes").equals(List.of("stop", "run", "story", "walk", "box")));
        comprobar("fr: la elisión y las palabras vacías", terminos("fr", "l'horloger et les horloges").equals(List.of("horlog", "horlog")));
        comprobar("de: ß, umlauts y composición", terminos("de", "Die Straße über den Häusern").equals(List.of("strass", "haus")));
        comprobar("ru: reflexivos y -л de pasado dan la misma raíz", terminos("ru", "останавливались останавливаются").equals(List.of("останавлива", "останавлива"))
                && terminos("ru", "причал причала").equals(List.of("прича", "прича")));
        comprobar("zh: caracteres y pares de caracteres, cortando en las palabras vacías", terminos("zh", "信上说了什么").equals(List.of("信", "上", "上说", "说"))
                || terminos("zh", "信上说了什么").equals(List.of("信", "信上", "上", "上说", "说")));
        comprobar("zh: las palabras latinas y las cifras dentro del texto se conservan", terminos("zh", "Tomás 在 2024 年").equals(List.of("tomas", "2024", "年")));
        comprobar("ja: el hiragana corta el texto y el katakana se indexa", terminos("ja", "手紙の内容").equals(List.of("手", "手紙", "紙", "内", "内容", "容"))
                && terminos("ja", "コンピューター").contains("コン"));
        comprobar("tokeniza el cirílico y el griego (letras Unicode), no solo a-z", Idioma.generico().palabras("Привет, мир! Γεια σου").equals(List.of("привет", "мир", "γεια", "σου")));
        Map<String, String> detectados = new LinkedHashMap<>();
        for (String c : Idioma.CODIGOS) {
            detectados.put(c, Idioma.detectar(Files.readString(raiz.resolve("ejemplos/" + (c.equals("es") ? "muestra.txt" : "muestra-" + c + ".txt")), StandardCharsets.UTF_8)).codigo());
    }
    comprobar("detecta el idioma de cada cuento de ejemplo", detectados.entrySet().stream().allMatch(e -> e.getKey().equals(e.getValue())), detectados.toString());
    comprobar("un texto en un idioma sin perfil, o vacío, es «und»",
            Idioma.detectar("Ukkoset kävelivät hiljaa satamaan, ja lapset nauroivat kelloseppä Tomásille.").codigo().equals("und")
            && Idioma.detectar("").codigo().equals("und") && Idioma.detectar("1234 5678 --- !!!").codigo().equals("und"));
    comprobar("detecta aunque el texto sea corto", Idioma.detectar("Where was the sister and what did she write in her letter?").codigo().equals("en")
            && Idioma.detectar("Où était la sœur et que disait-elle dans sa lettre ?").codigo().equals("fr"));
    }

    private static void libroPorIdioma() throws Exception {
        Libro libroEn = Libro.desdeTexto("Title: A\nAuthor: B\n\n# Chapter 1: One\n\nThe old man walked slowly to the harbour and the children laughed at him.\n\nChapter 2\n\nShe was ill and did not want to come back to the village.");
        comprobar("en: título, autor y capítulos con las palabras del idioma", libroEn.titulo().equals("A") && libroEn.autor().equals("B") && libroEn.idioma().equals("en")
                && libroEn.pasajes().stream().map(Pasaje::capitulo).toList().equals(List.of("Chapter 1: One", "Chapter 2")));
        Libro libroFr = Libro.desdeTexto("Titre : L'horloger\nAuteur : J. D.\n\nChapitre 1\n\nLe vieil horloger ouvrait sa boutique chaque matin et les enfants se moquaient de lui.");
        comprobar("fr: acepta el espacio antes de los dos puntos", libroFr.titulo().equals("L'horloger") && libroFr.autor().equals("J. D.") && libroFr.idioma().equals("fr")
                && libroFr.pasajes().get(0).capitulo().equals("Chapitre 1"));
        Libro libroZh = Libro.desdeTexto("标题：钟\n作者：李\n\n第一章：商店\n\n老钟表匠每天早上六点开门。孩子们嘲笑他，因为他会对着钟说话。\n\n第2章 信\n\n一个冬天的日子，港口寄来一封信。");
        comprobar("zh: dos puntos de ancho completo y «第一章»", libroZh.titulo().equals("钟") && libroZh.autor().equals("李") && libroZh.idioma().equals("zh")
                && libroZh.pasajes().stream().map(Pasaje::capitulo).toList().equals(List.of("第一章：商店", "第2章 信")));
        comprobar("«Idioma:» manda sobre la detección, y uno que no existe se ignora", Libro.desdeTexto("Idioma: fr\n\nThe old man walked slowly.").idioma().equals("fr")
                && Libro.desdeTexto("Language: klingon\n\nThe old man walked slowly to the harbour and the children laughed at him.").idioma().equals("en"));
        comprobar("sin título ni autor, los valores por defecto son del idioma del libro",
                Libro.desdeTexto("The old man walked slowly to the harbour and the children laughed at him.").titulo().equals("Untitled book")
                && Libro.desdeTexto("Der alte Uhrmacher öffnete seinen Laden jeden Morgen und die Kinder lachten über ihn.").autor().equals("unbekannter Autor"));
        comprobar("una frase que empieza como «Capítulo.» o «Chapters» no abre un capítulo",
                Libro.desdeTexto("Capítulo. Y así se hizo.\n\nChapters of the old book were lost in the village for years and years.").pasajes().size() == 2
                && Libro.desdeTexto("Capítulo. Y así se hizo.").pasajes().get(0).capitulo().equals("Inicio"));
    }

    private static void respuestasPorIdioma() throws Exception {
        muestras = new LinkedHashMap<>();
        conversadores = new LinkedHashMap<>();
        for (String c : Idioma.CODIGOS) {
            Path ruta = raiz.resolve("ejemplos/" + (c.equals("es") ? "muestra.txt" : "muestra-" + c + ".txt"));
            Libro l = Libro.desdeArchivo(ruta);
            muestras.put(c, l);
            conversadores.put(c, new Conversador(l, Sinonimos.paraLibro(l, ruta)));
    }
    String[][] reglas = {
        {"es", "hola", "¿Quién escribió este libro?", "¿Cómo se llama el libro?", "¿De qué trata?"},
        {"en", "Hello", "Who wrote this book?", "What is the book called?", "What is it about?"},
        {"fr", "Bonjour", "Qui a écrit ce livre ?", "Comment s'appelle le livre ?", "De quoi parle ce livre ?"},
        {"pt", "Olá", "Quem escreveu este livro?", "Como se chama o livro?", "Sobre o que fala?"},
        {"it", "Ciao", "Chi ha scritto questo libro?", "Come si chiama il libro?", "Di cosa parla?"},
        {"de", "Hallo", "Wer hat das Buch geschrieben?", "Wie heißt das Buch?", "Worum geht es?"},
        {"ru", "Привет", "Кто написал эту книгу?", "Как называется книга?", "О чем эта книга?"},
        {"zh", "你好", "谁写了这本书？", "这本书叫什么名字？", "这本书讲什么？"},
        {"ja", "こんにちは", "誰が書きましたか？", "本の名前は何ですか？", "どんな話ですか？"},
    };
    int bien = 0;
    for (String[] fila : reglas) {
        Libro l = muestras.get(fila[0]);
        Conversador cv = conversadores.get(fila[0]);
        String[] r = {cv.responder(fila[1]), cv.responder(fila[2]), cv.responder(fila[3]), cv.responder(fila[4])};
        boolean ok = r[0].contains(l.titulo()) && r[1].contains(l.autor()) && r[1].contains(l.titulo())
                && r[2].contains(l.titulo()) && !r[2].contains(l.autor())
                && r[3].contains(l.titulo()) && r[3].contains(l.autor()) && !r[3].contains("{");
        bien += ok ? 1 : 0;
    }
    comprobar("el saludo, el autor, el título y el resumen se entienden y se responden en cada uno de los 9 idiomas", bien == 9);
    String[][] sinEncontrar = {{"es", "dragones"}, {"en", "dragons"}, {"fr", "dragons"}, {"pt", "dragões"}, {"it", "draghi"}, {"de", "Drachen"}, {"ru", "драконы"}, {"zh", "龙"}, {"ja", "龍"}};
    boolean todosNoEncuentro = true;
    for (String[] f : sinEncontrar) {
        todosNoEncuentro &= conversadores.get(f[0]).responder(f[1]).equals(Idioma.cargar(f[0]).mensaje("no-encuentro", "titulo", muestras.get(f[0]).titulo()));
    }
    comprobar("lo que el libro no dice se contesta «no encuentro», en el idioma del libro", todosNoEncuentro);
    comprobar("la respuesta que cita lleva la cabecera en el idioma del libro",
            conversadores.get("de").responder("Was stand in dem Brief?").startsWith("Das sagt das Buch:")
            && conversadores.get("ja").responder("手紙には何が書いてありましたか？").startsWith("本にはこう書かれています：")
            && conversadores.get("en").responder("What did the letter say?").startsWith("This is what the book says:"));
    comprobar("un libro en otro idioma no usa la paráfrasis, y «/original» lo explica en su idioma",
            conversadores.get("en").responder("/original").equals(Idioma.cargar("en").mensaje("estilo.no-disponible")));
    comprobar("los temas del resumen de un libro en chino son pares de caracteres",
            java.util.regex.Pattern.compile("^《托马斯的时光》.*：(\\S+?、){4}\\S+?。").matcher(conversadores.get("zh").responder("这本书讲什么？")).find());
    }

    private static void evaluacionPorIdioma() throws Exception {
        Map<String, List<String[]>> porLibro = new LinkedHashMap<>();
        for (String[] campos : Lineas.filasDelArchivo(raiz.resolve("pruebas/evaluacion-idiomas.tsv"))) {
            porLibro.computeIfAbsent(campos[0], k -> new ArrayList<>()).add(new String[] {campos[1], campos[2]});
    }
    int peor = 8;
    StringBuilder resumenEval = new StringBuilder();
    for (Map.Entry<String, List<String[]>> e : porLibro.entrySet()) {
        Path ruta = raiz.resolve(e.getKey());
        Libro l = Libro.desdeArchivo(ruta);
        Conversador cv = new Conversador(l, Sinonimos.paraLibro(l, ruta));
        List<String> textos = l.pasajes().stream().map(Pasaje::texto).toList();
        int aciertos = 0;
        for (String[] q : e.getValue()) {
            List<String> aceptables = List.of(q[1].split(","));
            for (Conversador.Cita cita : cv.pasajesPara(q[0], Conversador.MAX_CITAS)) {
                if (aceptables.contains(String.valueOf(textos.indexOf(cita.texto())))) {
                    aciertos++;
                    break;
                }
            }
        }
        resumenEval.append(l.idioma()).append(' ').append(aciertos).append('/').append(e.getValue().size()).append(", ");
        peor = Math.min(peor, aciertos);
    }
    System.out.println("  " + resumenEval);
    comprobar("la evaluación acierta al menos 7 de 8 preguntas en cada uno de los 8 idiomas", porLibro.size() == 8 && peor >= 7, resumenEval.toString());
    }

    private static void vectoresEntreIdiomas() throws Exception {
        int frases = 0;
        for (String[] campos : Lineas.filasDelArchivo(raiz.resolve("pruebas/vectores-idiomas.tsv"))) {
            frases++;
            String obtenidos = String.join(" ", Idioma.cargar(campos[0]).terminos(campos[1]));
            comprobar(campos[0] + ": «" + campos[1].substring(0, Math.min(30, campos[1].length())) + "…»", obtenidos.equals(campos[2]), "obtuve «" + obtenidos + "»");
    }
    comprobar("el archivo de frases tiene 28 filas", frases == 28, String.valueOf(frases));
    int preguntasLibros = 0;
    Map<String, Libro> librosVectores = new LinkedHashMap<>();
    for (String[] c : Lineas.filasDelArchivo(raiz.resolve("pruebas/vectores-libros.tsv"))) {
        if (c[0].equals("@libro")) {
            Libro l = Libro.desdeArchivo(raiz.resolve(c[1]));
            librosVectores.put(c[1], l);
            comprobar(c[1] + ": idioma, título, autor y pasajes", l.idioma().equals(c[2]) && l.titulo().equals(c[3])
                    && l.autor().equals(c[4]) && l.pasajes().size() == Integer.parseInt(c[5]));
            continue;
        }
        Libro l = librosVectores.get(c[1]);
        Idioma idioma = Idioma.cargar(l.idioma());
        Indice indiceL = new Indice(l.pasajes().stream().map(p -> idioma.terminos(p.texto())).toList());
        Indice.Resultado mejor = indiceL.buscar(Sinonimos.paraLibro(l, raiz.resolve(c[1])).expandir(idioma.terminos(c[2])), 1).get(0);
        preguntasLibros++;
        String puntaje = String.format(Locale.ROOT, "%.6f", mejor.puntaje());
        if (Integer.parseInt(c[3]) != mejor.pasaje() || !puntaje.equals(c[4])) {
            comprobar(c[1] + " «" + c[2] + "» → pasaje " + c[3] + ", puntaje " + c[4], false, "obtuve " + mejor.pasaje() + ", " + puntaje);
        }
    }
    comprobar("las " + preguntasLibros + " preguntas de pruebas/vectores-libros.tsv dan el mismo pasaje y puntaje", preguntasLibros == 64, String.valueOf(preguntasLibros));
    }

    private static void preguntasEnOtroIdioma() throws Exception {
        Equivalencias eq = Equivalencias.estandar();
        comprobar("el diccionario tiene unos 100 conceptos", eq.cantidad() >= 90);
        comprobar("traduce una palabra común entre idiomas (letter → carta)", eq.traducir(Idioma.cargar("en").terminos("the letter"), "en", "es").contains("carta"));
        comprobar("traduce entre alfabetos distintos (письмо → 信, 手紙 → carta)", eq.traducir(Idioma.cargar("ru").terminos("письмо"), "ru", "zh").contains("信")
                && eq.traducir(Idioma.cargar("ja").terminos("手紙"), "ja", "es").contains("carta")
                && eq.traducir(Idioma.cargar("en").terminos("letter"), "en", "ja").contains("手紙")
                && !eq.traducir(Idioma.cargar("en").terminos("letter"), "en", "ja").contains("手"));
        comprobar("una palabra que no está en el diccionario no se traduce", eq.traducir(Idioma.cargar("en").terminos("Tomás dragon"), "en", "es").isEmpty());
        comprobar("un diccionario vacío o que no existe no traduce nada ni falla", Equivalencias.desdeArchivo(raiz.resolve("datos/no-existe.tsv")).cantidad() == 0
                && Equivalencias.desdeTexto("# nada\n\n").traducir(List.of("carta"), "es", "en").isEmpty());
        comprobar("las líneas con un código de idioma desconocido se saltan",
                Equivalencias.desdeTexto("es:carta\tzz:xx\ten:letter\n").traducir(List.of("carta"), "es", "en").equals(List.of("let")));
        comprobar("una pregunta en el idioma del libro no tiene idiomas candidatos", Idioma.candidatas("¿Qué decía la carta?", Idioma.cargar("es")).isEmpty()
                && Idioma.candidatas("Where was the quay?", Idioma.cargar("en")).isEmpty());
        comprobar("una pregunta en inglés sobre un libro en español tiene a «en» como candidato",
                Idioma.candidatas("What did the letter say?", Idioma.cargar("es")).stream().anyMatch(i -> i.codigo().equals("en")));
        comprobar("ideogramas solos son chinos o japonés: el que no es el del libro",
                codigos(Idioma.candidatas("信上说了什么？", Idioma.cargar("ja"))).equals(List.of("zh"))
                && codigos(Idioma.candidatas("信上说了什么？", Idioma.cargar("zh"))).equals(List.of("ja"))
                && codigos(Idioma.candidatas("信上说了什么？", Idioma.cargar("en"))).equals(List.of("zh", "ja")));
        comprobar("kana es japonés y cirílico es ruso, salvo que el libro ya lo sea",
                codigos(Idioma.candidatas("手紙には何が書いてありましたか？", Idioma.cargar("zh"))).equals(List.of("ja"))
                && Idioma.candidatas("手紙には何が書いてありましたか？", Idioma.cargar("ja")).isEmpty()
                && codigos(Idioma.candidatas("Что говорилось в письме?", Idioma.cargar("fr"))).equals(List.of("ru"))
                && Idioma.candidatas("Что говорилось в письме?", Idioma.cargar("ru")).isEmpty());
        comprobar("un nombre o una palabra suelta no tiene idioma: no se traduce", Idioma.candidatas("Lucía", Idioma.cargar("en")).isEmpty()
                && Idioma.candidatas("", Idioma.cargar("en")).isEmpty() && Idioma.candidatas("???", Idioma.cargar("en")).isEmpty());
        comprobar("con un idioma preferido, un empate lo gana ese", Idioma.detectar("o que dizia a carta", Idioma.cargar("pt")).codigo().equals("pt")
                && Idioma.detectar("o que dizia a carta", Idioma.cargar("es")).codigo().equals("es"));
        Conversador conEs = conversadores.get("es");
        comprobar("los términos de una pregunta en inglés incluyen su traducción al español", conEs.terminosParaBuscar("What did the letter say?").contains("carta"));
        comprobar("«What did the letter say?» sobre el libro en español cita la carta, con la cabecera en inglés",
                conEs.responder("What did the letter say?").startsWith("This is what the book says:") && conEs.responder("What did the letter say?").contains("La carta decía solo tres líneas"));
        comprobar("lo que el libro no dice se contesta en el idioma de la pregunta",
                conEs.responder("Where are the dragons in the book?").equals(Idioma.cargar("en").mensaje("no-encuentro", "titulo", muestras.get("es").titulo())));
        comprobar("«Hello» a un libro en español es un saludo, y se responde en inglés", conEs.responder("Hello").startsWith("Hello. I am the assistant for “Las horas de Tomás”"));
        comprobar("«hola» a un libro en inglés es un saludo, y se responde en español", conversadores.get("en").responder("hola").startsWith("Hola. Soy el asistente de"));
        comprobar("«谁写了这本书？» a un libro en inglés: el autor, en chino", conversadores.get("en").responder("谁写了这本书？")
                .equals(Idioma.cargar("zh").mensaje("autor", "titulo", muestras.get("en").titulo(), "autor", muestras.get("en").autor())));

        int preguntasCruzadas = 0;
        int aciertosCruzados = 0;
        Map<String, Integer> porPar = new LinkedHashMap<>();
        for (String[] c : Lineas.filasDelArchivo(raiz.resolve("pruebas/evaluacion-cruzada.tsv"))) {
            Path ruta = raiz.resolve(c[1]);
            Libro l = Libro.desdeArchivo(ruta);
            Conversador cv = new Conversador(l, Sinonimos.paraLibro(l, ruta));
            List<String> textos = l.pasajes().stream().map(Pasaje::texto).toList();
            List<String> aceptables = List.of(c[3].split(","));
            boolean acierto = false;
            for (Conversador.Cita cita : cv.pasajesPara(c[2], Conversador.MAX_CITAS)) {
                if (aceptables.contains(String.valueOf(textos.indexOf(cita.texto())))) {
                    acierto = true;
                    break;
                }
            }
            preguntasCruzadas++;
            aciertosCruzados += acierto ? 1 : 0;
            porPar.merge(c[0] + "→" + l.idioma(), acierto ? 1 : 0, Integer::sum);
    }
    System.out.println("  " + aciertosCruzados + " de " + preguntasCruzadas + "; por pareja: " + porPar);
    comprobar("la evaluación cruzada acierta al menos 66 de las 72 preguntas", preguntasCruzadas == 72 && aciertosCruzados >= 66, aciertosCruzados + " de " + preguntasCruzadas);
    comprobar("y al menos 6 de 8 en cada pareja de idiomas", porPar.size() == 9 && porPar.values().stream().allMatch(v -> v >= 6), porPar.toString());

    int filasCruzadas = 0;
    for (String[] c : Lineas.filasDelArchivo(raiz.resolve("pruebas/vectores-cruzados.tsv"))) {
        Path ruta = raiz.resolve(c[0]);
        Libro l = Libro.desdeArchivo(ruta);
        Conversador cv = new Conversador(l, Sinonimos.paraLibro(l, ruta));
        List<Conversador.Cita> citas = cv.pasajesPara(c[1], 1);
        int pasaje = citas.isEmpty() ? -1 : l.pasajes().stream().map(Pasaje::texto).toList().indexOf(citas.get(0).texto());
        String puntaje = String.format(Locale.ROOT, "%.6f", citas.isEmpty() ? 0.0 : citas.get(0).puntaje());
        filasCruzadas++;
        String terminos = String.join(" ", cv.terminosParaBuscar(c[1]));
        if (!terminos.equals(c[2]) || pasaje != Integer.parseInt(c[3]) || !puntaje.equals(c[4])) {
            comprobar(c[0] + " «" + c[1] + "»: términos, pasaje y puntaje", false, "obtuve «" + terminos + "», pasaje " + pasaje);
        }
    }
    comprobar("las " + filasCruzadas + " preguntas de pruebas/vectores-cruzados.tsv dan los mismos términos, pasaje y puntaje", filasCruzadas == 72, String.valueOf(filasCruzadas));
    }

    public static void main(String[] args) throws IOException {
        // La salida va en UTF-8 aunque la configuración regional de la JVM no lo sea.
        System.setOut(new PrintStream(new FileOutputStream(FileDescriptor.out), true, StandardCharsets.UTF_8));
        raiz = Path.of(".");
        libro = Libro.desdeArchivo(raiz.resolve("ejemplos/muestra.txt"));
        sinonimos = Sinonimos.desdeArchivos(raiz.resolve("datos/sinonimos/es.tsv"));
        conversador = new Conversador(libro, sinonimos);

        seccion("Normaliza", EjecutarPruebas::normaliza);
        seccion("Libro", EjecutarPruebas::libro);
        seccion("Sinonimos", EjecutarPruebas::sinonimos);
        seccion("Indice", EjecutarPruebas::indice);
        seccion("Conversador", EjecutarPruebas::conversador);
        seccion("Vectores (pruebas/vectores.tsv)", EjecutarPruebas::vectores);
        seccion("Codificación del archivo", EjecutarPruebas::codificacion);
        seccion("Evaluación de la búsqueda (pruebas/evaluacion.tsv)", EjecutarPruebas::evaluacion);
        seccion("Idiomas (perfiles, plegado, detección: datos/idiomas/*.tsv)", EjecutarPruebas::idiomas);
        seccion("Libro en cada idioma", EjecutarPruebas::libroPorIdioma);
        seccion("Preguntas y respuestas en cada idioma", EjecutarPruebas::respuestasPorIdioma);
        seccion("Evaluación en cada idioma (pruebas/evaluacion-idiomas.tsv)", EjecutarPruebas::evaluacionPorIdioma);
        seccion("Vectores entre idiomas (pruebas/vectores-idiomas.tsv y vectores-libros.tsv)", EjecutarPruebas::vectoresEntreIdiomas);
        seccion("Preguntas en otro idioma (datos/equivalencias.tsv)", EjecutarPruebas::preguntasEnOtroIdioma);
        System.out.println("\n" + total + " pruebas, " + fallos + " fallos");
        System.exit(fallos == 0 ? 0 : 1);
    }
}
