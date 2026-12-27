package chatlibros;

import java.nio.charset.StandardCharsets;
import java.nio.file.Files;
import java.util.ArrayList;
import java.util.LinkedHashMap;
import java.util.List;
import java.util.Map;
import java.util.Locale;

import static chatlibros.EjecutarPruebas.*;

/** Parte de EjecutarPruebas: los idiomas, sus libros, sus respuestas y las preguntas en otro idioma. Comparte con ella los contadores, el libro de ejemplo y los ayudantes. */
final class PruebasIdiomas {
    private PruebasIdiomas() {
    }

    static void idiomas() throws Exception {
        comprobar("hay un perfil para cada uno de los 9 idiomas y uno genérico", Idioma.todos().size() == 9
                && Idioma.porCodigo("und") != null && Idioma.todos().stream().map(Idioma::codigo).toList().equals(Idioma.CODIGOS));
        comprobar("un código sin perfil da el genérico, y uno que no es un código, null", Idioma.cargar("fi").codigo().equals("und")
                && Idioma.porCodigo("../etc") == null && Idioma.porCodigo("") == null);
        comprobar("plegar quita las marcas de las lenguas con alfabeto latino", Normalizador.texto("Ñandú, Straße, Łódź, ångström, ø, œuvre").equals("nandu, strasse, lodz, angstrom, o, oeuvre"));
        comprobar("plegar une la forma compuesta y la descompuesta de una letra",
                Normalizador.texto("café").equals(Normalizador.texto("café")) && Normalizador.texto("café").equals("cafe"));
        comprobar("plegar pliega la ё rusa a е y deja la й", Normalizador.texto("Ёлка и ЙОГУРТ").equals("елка и йогурт"));
        comprobar("plegar no toca el chino ni el japonés", Normalizador.texto("钟表匠 トマス").equals("钟表匠 トマス"));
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
            detectados.put(c, DetectorDeIdioma.detectar(Files.readString(raiz.resolve("datos/estaticos/ejemplos/" + (c.equals("es") ? "muestra.txt" : "muestra-" + c + ".txt")), StandardCharsets.UTF_8)).codigo());
    }
    comprobar("detecta el idioma de cada cuento de ejemplo", detectados.entrySet().stream().allMatch(e -> e.getKey().equals(e.getValue())), detectados.toString());
    comprobar("un texto en un idioma sin perfil, o vacío, es «und»",
            DetectorDeIdioma.detectar("Ukkoset kävelivät hiljaa satamaan, ja lapset nauroivat kelloseppä Tomásille.").codigo().equals("und")
            && DetectorDeIdioma.detectar("").codigo().equals("und") && DetectorDeIdioma.detectar("1234 5678 --- !!!").codigo().equals("und"));
    comprobar("detecta aunque el texto sea corto", DetectorDeIdioma.detectar("Where was the sister and what did she write in her letter?").codigo().equals("en")
            && DetectorDeIdioma.detectar("Où était la sœur et que disait-elle dans sa lettre ?").codigo().equals("fr"));
    }

    static void libroPorIdioma() throws Exception {
        Libro libroEn = Libro.desdeTexto("Title: A\nAuthor: B\n\n# Chapter 1: One\n\nThe old man walked slowly to the harbour and the children laughed at him.\n\nChapter 2\n\nShe was ill and did not want to come back to the village.");
        comprobar("en: título, autor y capítulos con las palabras del idioma", libroEn.titulo().equals("A") && libroEn.autor().equals("B") && libroEn.idioma().equals("en")
                && libroEn.pasajes().stream().map(Pasaje::capitulo).toList().equals(List.of("Chapter 1: One", "Chapter 2")));
        Libro libroFr = Libro.desdeTexto("Titre : L'horloger\nAuteur : J. D.\n\nChapitre 1\n\nLe vieil horloger ouvrait sa boutique chaque matin et les enfants se moquaient de lui.");
        comprobar("fr: acepta el espacio antes de los dos puntos", libroFr.titulo().equals("L'horloger") && libroFr.autor().equals("J. D.") && libroFr.idioma().equals("fr")
                && libroFr.pasajes().get(0).capitulo().equals("Chapitre 1"));
        Libro libroZh = Libro.desdeTexto("标题：钟\n作者：李\n\n第一章：商店\n\n老钟表匠每天早上六点开门。孩子们嘲笑他，因为他会对着钟说话。\n\n第2章 信\n\n一个冬天的日子，港口寄来一封信。");
        comprobar("zh: dos puntos de ancho completo y «第一章»", libroZh.titulo().equals("钟") && libroZh.autor().equals("李") && libroZh.idioma().equals("zh")
                && libroZh.pasajes().stream().map(Pasaje::capitulo).toList().equals(List.of("第一章：商店", "第2章 信")));
        Libro conInvisibles = Libro.desdeTexto("\uFEFFTítulo: X\n\n# Uno\n\nEl ca\u00ADmi\u00ADno y Tomás lo re\u200Bcorrió.\n\n\uFEFF# Dos\n\nFin.\n");
        comprobar("un signo que no se ve no parte palabras ni esconde un capítulo", conInvisibles.titulo().equals("X")
                && conInvisibles.pasajes().equals(List.of(new Pasaje("Uno", "El camino y Tomás lo recorrió."), new Pasaje("Dos", "Fin."))));
        comprobar("«ﬁn» se pliega como «fin», «ＡＢ１» como «ab1», y la extensión G es china",
                Plegado.plegar("ﬁn oﬃcio").equals("fin officio") && Plegado.plegar("ＡＢ１").equals("ab1") && Cjk.esCjk(0x30EDE));
        comprobar("los sinónimos se separan también con «，» y «、»", Sinonimos.desdeTexto("錶，鐘、鈴\n", Idioma.cargar("zh")).expandir(List.of("錶")).contains("鐘"));
        comprobar("«Idioma:» manda sobre la detección, y uno que no existe se ignora", Libro.desdeTexto("Idioma: fr\n\nThe old man walked slowly.").idioma().equals("fr")
                && Libro.desdeTexto("Language: klingon\n\nThe old man walked slowly to the harbour and the children laughed at him.").idioma().equals("en"));
        comprobar("sin título ni autor, los valores por defecto son del idioma del libro",
                Libro.desdeTexto("The old man walked slowly to the harbour and the children laughed at him.").titulo().equals("Untitled book")
                && Libro.desdeTexto("Der alte Uhrmacher öffnete seinen Laden jeden Morgen und die Kinder lachten über ihn.").autor().equals("unbekannter Autor"));
        comprobar("lo que va antes del primer capítulo se cita en el idioma del libro",
                Libro.desdeTexto("The old man walked slowly to the harbour and the children laughed at him.").pasajes().get(0).capitulo().equals("Beginning")
                && Libro.desdeTexto("Idioma: ja\n\n老人は港へ歩いた。").pasajes().get(0).capitulo().equals("冒頭"));
        Libro sangrado = Libro.desdeTexto("　标题：红楼梦\n语言：zh\n\n　第一章 开始\n\n　　钟表匠来了。\n　\n　　他走了。\n\n第２章 海港\n\n　　托马斯坐火车。\n");
        comprobar("un .txt en chino sangrado con «　» conserva título, capítulos y párrafos", sangrado.titulo().equals("红楼梦")
                && sangrado.pasajes().equals(java.util.List.of(new Pasaje("第一章 开始", "钟表匠来了。"), new Pasaje("第一章 开始", "他走了。"), new Pasaje("第２章 海港", "托马斯坐火车。"))));
        comprobar("los pasajes se citan con las comillas de cada idioma", Idioma.cargar("zh").citarPasaje("x").equals("“x”")
                && Idioma.cargar("ja").citarPasaje("x").equals("「x」") && Idioma.cargar("en").citarPasaje("x").equals("“x”"));
        // Lo mismo que pruebas/secciones/18-textos-raros.php: antes PHP y Java daban cosas distintas.
        comprobar("un separador de línea de Unicode dentro del título no lo pierde", Libro.desdeTexto("Título: Uno\u2028Dos\n\nHola.").titulo().equals("Uno\u2028Dos"));
        comprobar("oraciones y tablas de datos: los espacios de Unicode de los lados no cuentan", Ventanas.oraciones("　Uno. 　Dos.\u00a0\f").equals(java.util.List.of("Uno.", "Dos."))
                && Lineas.utiles("　# nota\n　\na\tb").equals(java.util.List.of("a\tb")));
        comprobar("la sigma final griega se pliega como las demás", Plegado.plegar("ΟΔΟΣ").equals("οδοσ") && Plegado.plegar("οδος").equals("οδοσ"));
        comprobar("a igual uso, los temas van por orden de bytes, también con ideogramas raros",
                new Conversador(Libro.desdeTexto("Idioma: es\n\nｶﾞ 𠮷野")).responder("resumen").contains("ｶﾞ, 𠮷野"));
        Conversador raro = new Conversador(Libro.desdeTexto("Idioma: es\n\nHola."));
        comprobar("una pregunta con solo espacios de Unicode está vacía, y una orden entre ellos es una orden", raro.responder("　\u00a0").equals(Idioma.cargar("es").mensaje("vacia"))
                && raro.responder("　/original　").equals(Idioma.cargar("es").mensaje("estilo.no-disponible")));
        comprobar("un extracto no termina en una coma o un punto y coma, tampoco de ancho completo",
                Conversador.extracto("他来了，他走了", 4).equals("他来了…") && Conversador.extracto("uno, dos", 5).equals("uno…"));
        comprobar("el punto de una abreviatura o de una inicial no corta la oración", Ventanas.oraciones("She saw Mr. Darcy. E. Gardiner came. It was I. He left.")
                .equals(java.util.List.of("She saw Mr. Darcy.", "E. Gardiner came.", "It was I.", "He left.")));
        comprobar("extracto cuenta caracteres como PHP y no parte un emoji", Conversador.extracto("😀".repeat(5), 5).equals("😀".repeat(5))
                && Conversador.extracto("😀".repeat(6), 5).equals("😀".repeat(5) + "…"));
        comprobar("una frase que empieza como «Capítulo.» o «Chapters» no abre un capítulo",
                Libro.desdeTexto("Capítulo. Y así se hizo.\n\nChapters of the old book were lost in the village for years and years.").pasajes().size() == 2
                && Libro.desdeTexto("Capítulo. Y así se hizo.").pasajes().get(0).capitulo().equals("Inicio"));
    }

    static void respuestasPorIdioma() throws Exception {
        muestras = new LinkedHashMap<>();
        conversadores = new LinkedHashMap<>();
        for (String c : Idioma.CODIGOS) {
            Conversador cv = conversadorDe("datos/estaticos/ejemplos/" + (c.equals("es") ? "muestra.txt" : "muestra-" + c + ".txt"));
            muestras.put(c, cv.libro());
            conversadores.put(c, cv);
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

    static void evaluacionPorIdioma() throws Exception {
        Map<String, List<String[]>> porLibro = new LinkedHashMap<>();
        List<String> malEntendidas = new ArrayList<>();
        for (String[] c : Lineas.filasDelArchivo(raiz.resolve("pruebas/datos/cortesia.tsv"), 3)) {
            String clave = Intenciones.de(Idioma.cargar(c[0]), c[2]);
            if (!c[1].equals(clave == null ? "-" : clave)) {
                malEntendidas.add(c[0] + " «" + c[2] + "»: " + clave);
            }
        }
        comprobar("se entienden las gracias y las despedidas de cada idioma, y no lo que solo empieza como ellas", malEntendidas.isEmpty(), malEntendidas.toString());
        for (String[] campos : Lineas.filasDelArchivo(raiz.resolve("pruebas/datos/evaluacion-idiomas.tsv"))) {
            porLibro.computeIfAbsent(campos[0], k -> new ArrayList<>()).add(new String[] {campos[1], campos[2]});
    }
    int peor = 8;
    StringBuilder resumenEval = new StringBuilder();
    for (Map.Entry<String, List<String[]>> e : porLibro.entrySet()) {
        Conversador cv = conversadorDe(e.getKey());
        int aciertos = 0;
        for (String[] q : e.getValue()) {
            aciertos += aciertaPasaje(cv, q[0], q[1]) ? 1 : 0;
        }
        resumenEval.append(cv.libro().idioma()).append(' ').append(aciertos).append('/').append(e.getValue().size()).append(", ");
        peor = Math.min(peor, aciertos);
    }
    System.out.println("  " + resumenEval);
    comprobar("la evaluación acierta al menos 7 de 8 preguntas en cada uno de los 8 idiomas", porLibro.size() == 8 && peor >= 7, resumenEval.toString());
    }

    static void vectoresEntreIdiomas() throws Exception {
        int frases = 0;
        for (String[] campos : Lineas.filasDelArchivo(raiz.resolve("pruebas/datos/vectores-idiomas.tsv"))) {
            frases++;
            String obtenidos = String.join(" ", Idioma.cargar(campos[0]).terminos(campos[1]));
            comprobar(campos[0] + ": «" + campos[1].substring(0, Math.min(30, campos[1].length())) + "…»", obtenidos.equals(campos[2]), "obtuve «" + obtenidos + "»");
    }
    comprobar("el archivo de frases tiene 29 filas", frases == 29, String.valueOf(frases));
    int preguntasLibros = 0;
    int filasSilencio = 0;
    Map<String, Conversador> conversadoresSilencio = new LinkedHashMap<>();
    Map<String, Libro> librosVectores = new LinkedHashMap<>();
    for (String[] c : Lineas.filasDelArchivo(raiz.resolve("pruebas/datos/vectores-libros.tsv"))) {
        if (c[0].equals("@libro")) {
            Libro l = Libro.desdeArchivo(raiz.resolve(c[1]));
            librosVectores.put(c[1], l);
            comprobar(c[1] + ": idioma, título, autor y pasajes", l.idioma().equals(c[2]) && l.titulo().equals(c[3])
                    && l.autor().equals(c[4]) && l.pasajes().size() == Integer.parseInt(c[5]));
            continue;
        }
        Libro l = librosVectores.get(c[1]);
        if (c[0].equals("silencio")) {
            if (!conversadoresSilencio.containsKey(c[1])) {
                conversadoresSilencio.put(c[1], conversadorDe(c[1]));
            }
            Conversador conv = conversadoresSilencio.get(c[1]);
            filasSilencio++;
            if (!(conv.pasajesPara(c[2], 2).isEmpty() ? "1" : "0").equals(c[3])) {
                comprobar(c[1] + " «" + c[2] + "» " + (c[3].equals("1") ? "calla" : "cita algo"), false, "");
            }
            continue;
        }
        Idioma idioma = l.perfil();
        Indice indiceL = new Indice(l.pasajes().stream().map(p -> idioma.terminos(p.texto())).toList());
        Indice.Resultado mejor = indiceL.buscar(Sinonimos.paraLibro(l, raiz.resolve(c[1])).expandir(idioma.terminos(c[2])), 1).get(0);
        preguntasLibros++;
        String puntaje = String.format(Locale.ROOT, "%.6f", mejor.puntaje());
        if (Integer.parseInt(c[3]) != mejor.pasaje() || !puntaje.equals(c[4])) {
            comprobar(c[1] + " «" + c[2] + "» → pasaje " + c[3] + ", puntaje " + c[4], false, "obtuve " + mejor.pasaje() + ", " + puntaje);
        }
    }
    comprobar("las " + preguntasLibros + " preguntas de pruebas/datos/vectores-libros.tsv dan el mismo pasaje y puntaje", preguntasLibros == 64, String.valueOf(preguntasLibros));
    comprobar("las " + filasSilencio + " filas «silencio» de pruebas/datos/vectores-libros.tsv: el chat calla o cita igual que en el archivo", filasSilencio == 78, String.valueOf(filasSilencio));
    }

    static void preguntasEnOtroIdioma() throws Exception {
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
        comprobar("una pregunta en el idioma del libro no tiene idiomas candidatos", DetectorDeIdioma.candidatas("¿Qué decía la carta?", Idioma.cargar("es")).isEmpty()
                && DetectorDeIdioma.candidatas("Where was the quay?", Idioma.cargar("en")).isEmpty());
        comprobar("una pregunta en inglés sobre un libro en español tiene a «en» como candidato",
                DetectorDeIdioma.candidatas("What did the letter say?", Idioma.cargar("es")).stream().anyMatch(i -> i.codigo().equals("en")));
        comprobar("ideogramas solos son chinos o japonés: el que no es el del libro",
                codigos(DetectorDeIdioma.candidatas("信上说了什么？", Idioma.cargar("ja"))).equals(List.of("zh"))
                && codigos(DetectorDeIdioma.candidatas("信上说了什么？", Idioma.cargar("zh"))).equals(List.of("ja"))
                && codigos(DetectorDeIdioma.candidatas("信上说了什么？", Idioma.cargar("en"))).equals(List.of("zh", "ja")));
        comprobar("kana es japonés y cirílico es ruso, salvo que el libro ya lo sea",
                codigos(DetectorDeIdioma.candidatas("手紙には何が書いてありましたか？", Idioma.cargar("zh"))).equals(List.of("ja"))
                && DetectorDeIdioma.candidatas("手紙には何が書いてありましたか？", Idioma.cargar("ja")).isEmpty()
                && codigos(DetectorDeIdioma.candidatas("Что говорилось в письме?", Idioma.cargar("fr"))).equals(List.of("ru"))
                && DetectorDeIdioma.candidatas("Что говорилось в письме?", Idioma.cargar("ru")).isEmpty());
        comprobar("un nombre o una palabra suelta no tiene idioma: no se traduce", DetectorDeIdioma.candidatas("Lucía", Idioma.cargar("en")).isEmpty()
                && DetectorDeIdioma.candidatas("", Idioma.cargar("en")).isEmpty() && DetectorDeIdioma.candidatas("???", Idioma.cargar("en")).isEmpty());
        comprobar("con un idioma preferido, un empate lo gana ese", DetectorDeIdioma.detectar("o que dizia a carta", Idioma.cargar("pt")).codigo().equals("pt")
                && DetectorDeIdioma.detectar("o que dizia a carta", Idioma.cargar("es")).codigo().equals("es"));
        Conversador conEs = conversadores.get("es");
        comprobar("los términos de una pregunta en inglés incluyen su traducción al español", conEs.terminosParaBuscar("What did the letter say?").contains("carta"));
        comprobar("«What did the letter say?» sobre el libro en español cita la carta, con la cabecera en inglés",
                conEs.responder("What did the letter say?").startsWith("This is what the book says:") && conEs.responder("What did the letter say?").contains("La carta decía solo tres líneas"));
        comprobar("lo que el libro no dice se contesta en el idioma de la pregunta",
                conEs.responder("Where are the dragons in the book?").equals(Idioma.cargar("en").mensaje("no-encuentro", "titulo", muestras.get("es").titulo())));
        comprobar("«Hello» a un libro en español es un saludo, y se responde en inglés", conEs.responder("Hello").startsWith("Hello. I am the assistant for “Las horas de Tomás”"));
        comprobar("«gracias» a un libro en inglés se responde en español", conversadores.get("en").responder("¡Muchas gracias!").startsWith("De nada."));
        comprobar("«hola» a un libro en inglés es un saludo, y se responde en español", conversadores.get("en").responder("hola").startsWith("Hola. Soy el asistente de"));
        comprobar("«谁写了这本书？» a un libro en inglés: el autor, en chino", conversadores.get("en").responder("谁写了这本书？")
                .equals(Idioma.cargar("zh").mensaje("autor", "titulo", muestras.get("en").titulo(), "autor", muestras.get("en").autor())));

        int preguntasCruzadas = 0;
        int aciertosCruzados = 0;
        Map<String, Integer> porPar = new LinkedHashMap<>();
        for (String[] c : Lineas.filasDelArchivo(raiz.resolve("pruebas/datos/evaluacion-cruzada.tsv"))) {
            Conversador cv = conversadorDe(c[1]);
            boolean acierto = aciertaPasaje(cv, c[2], c[3]);
            preguntasCruzadas++;
            aciertosCruzados += acierto ? 1 : 0;
            porPar.merge(c[0] + "→" + cv.libro().idioma(), acierto ? 1 : 0, Integer::sum);
    }
    System.out.println("  " + aciertosCruzados + " de " + preguntasCruzadas + "; por pareja: " + porPar);
    comprobar("la evaluación cruzada acierta al menos 66 de las 72 preguntas", preguntasCruzadas == 72 && aciertosCruzados >= 66, aciertosCruzados + " de " + preguntasCruzadas);
    comprobar("y al menos 6 de 8 en cada pareja de idiomas", porPar.size() == 9 && porPar.values().stream().allMatch(v -> v >= 6), porPar.toString());

    int filasCruzadas = 0;
    for (String[] c : Lineas.filasDelArchivo(raiz.resolve("pruebas/datos/vectores-cruzados.tsv"))) {
        Conversador cv = conversadorDe(c[0]);
        List<Conversador.Cita> citas = cv.pasajesPara(c[1], 1);
        int pasaje = citas.isEmpty() ? -1 : numeroDePasaje(cv, citas.get(0));
        String puntaje = String.format(Locale.ROOT, "%.6f", citas.isEmpty() ? 0.0 : citas.get(0).puntaje());
        filasCruzadas++;
        String terminos = String.join(" ", cv.terminosParaBuscar(c[1]));
        if (!terminos.equals(c[2]) || pasaje != Integer.parseInt(c[3]) || !puntaje.equals(c[4])) {
            comprobar(c[0] + " «" + c[1] + "»: términos, pasaje y puntaje", false, "obtuve «" + terminos + "», pasaje " + pasaje);
        }
    }
    comprobar("las " + filasCruzadas + " preguntas de pruebas/datos/vectores-cruzados.tsv dan los mismos términos, pasaje y puntaje", filasCruzadas == 72, String.valueOf(filasCruzadas));
    }
}
