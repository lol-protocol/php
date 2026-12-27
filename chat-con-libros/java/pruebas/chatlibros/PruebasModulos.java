package chatlibros;

import java.util.List;

import static chatlibros.EjecutarPruebas.*;

/** Parte de EjecutarPruebas: las clases que salieron de Idioma, Libro y Conversador, probadas una por una. */
final class PruebasModulos {
    private PruebasModulos() {
    }

    private static String formato(String bytes) {
        return Codificacion.formatoAjeno(bytes.getBytes(java.nio.charset.StandardCharsets.ISO_8859_1));
    }

    static void modulos() {
        Idioma es = Idioma.cargar("es");
        Idioma zh = Idioma.cargar("zh");

        comprobar("Raiz (por Idioma.raiz) quita el plural y una terminación; en chino no hay raíz",
                !es.raiz("casas").equals("casas") && zh.raiz("书").equals("书"));
        comprobar("Cjk separa por escritura y reconoce el hiragana",
                Cjk.partirPorEscritura("ab 书店").size() >= 2 && Cjk.esHiragana('あ') && !Cjk.esHiragana('a') && Cjk.esCjk('书'));
        comprobar("Cjk.terminos da cada carácter y cada par seguido",
                Cjk.terminos("书店", c -> false).containsAll(List.of("书", "店", "书店")));
        comprobar("Cjk.preferirPares deja solo los pares; si no hay ninguno, todos",
                Cjk.preferirPares(List.of("钟", "钟声", "声")).equals(List.of("钟声")) && Cjk.preferirPares(List.of("钟")).equals(List.of("钟")));
        comprobar("Intenciones reconoce un saludo y no una pregunta del contenido",
                "saludo".equals(Intenciones.de(es, "hola")) && Intenciones.de(es, "qué pasó con el barco") == null);
        comprobar("un saludo delante de una pregunta no la tapa",
                Intenciones.de(es, "Hola, ¿qué decía la carta?") == null && "autor".equals(Intenciones.de(es, "Hola, ¿quién es el autor?"))
                        && "autor".equals(Intenciones.de(zh, "你好，谁是作者？")));
        comprobar("un saludo con un nombre o una cortesía sigue siendo un saludo", List.of("Hola, Ana", "Hola, ¿cómo estás?", "¡Buenos días!").stream()
                .allMatch(p -> "saludo".equals(Intenciones.de(es, p))));
        comprobar("se quita el saludo más largo, entero",
                Intenciones.sinSaludo(es, "Buenas noches, ¿quién es Ana?").equals("quién es Ana?"));
        comprobar("«resumen del libro» pide el del libro; «resumen de la carta» se busca",
                "resumen".equals(Intenciones.de(es, "Hola, dame un resumen")) && "resumen".equals(Intenciones.de(es, "Resumen del libro, por favor"))
                        && "resumen".equals(Intenciones.de(es, "resumen de Las horas", "Las horas de Tomás")) && "resumen".equals(Intenciones.de(zh, "总结一下这本书"))
                        && Intenciones.de(es, "resumen de la carta") == null && Intenciones.de(zh, "总结那封信") == null
                        && Intenciones.loQueSeBusca(es, "resumen de la carta").equals("de la carta"));
        Libro obra = Libro.desdeTexto("Título: Drama\nAutor: Ana\nIdioma: es\n\n# Acto I\n\nSale el director.\n\nAutor: No me obligues a hablar.");
        comprobar("«Autor:» en medio de una obra es texto y no cambia el autor", obra.autor().equals("Ana") && obra.pasajes().size() == 2);
        comprobar("DetectorDeIdioma distingue el español del inglés",
                DetectorDeIdioma.detectar("el perro y la casa de los niños en el parque").codigo().equals("es")
                        && DetectorDeIdioma.detectar("the dog and the house of the children in the park").codigo().equals("en"));

        Libro libro = TextoPlano.leer("Título: Prueba\nAutor: Ana\n\n# Uno\n\nEl barco salió del puerto al amanecer.\n");
        comprobar("TextoPlano lee título, autor, capítulo y pasaje", libro.titulo().equals("Prueba") && libro.autor().equals("Ana")
                && libro.pasajes().size() == 1 && libro.pasajes().get(0).capitulo().equals("Uno"));

        Libro crudo = TextoPlano.leer("The Project Gutenberg eBook of X\n\nTitle: X\n\nAuthor: Ana\n\n*** START OF THE PROJECT GUTENBERG EBOOK X ***\n\nChapter 1\n\nThe clock stopped.\n\n*** END OF THE PROJECT GUTENBERG EBOOK X ***\n\nLicense.");
        comprobar("TextoPlano lee un .txt de Gutenberg sin preparar sin su encabezado ni su licencia", crudo.titulo().equals("X") && crudo.autor().equals("Ana")
                && crudo.pasajes().equals(List.of(new Pasaje("Chapter 1", "The clock stopped."))));
        List<Pasaje> aozora = TextoPlano.leer("漢字《かんじ》を、｜山田《やまだ》さん［＃７字下げ］が。\n\n他读《红楼梦》。\n\n坊《《ぼつ》ちやん").pasajes();
        comprobar("TextoPlano quita la furigana y las notas de Aozora Bunko, y deja los títulos chinos entre 《》",
                aozora.get(0).texto().equals("漢字を、山田さんが。") && aozora.get(1).texto().equals("他读《红楼梦》。") && aozora.get(2).texto().equals("坊《《ぼつ》ちやん"));
        Libro partida = TextoPlano.leer("Title: X\n\n*** START OF THE PROJECT GUTENBERG EBOOK A LONG\nTITLE ***\n\nCHAPTER I\n\nIt was dark.");
        comprobar("TextoPlano quita entera una marca de Gutenberg partida en dos líneas",
                partida.pasajes().equals(List.of(new Pasaje("CHAPTER I", "It was dark."))));
        comprobar("Idioma.mensaje deja tal cual un título que dice «{autor}»",
                es.mensaje("saludo", "titulo", "El {autor} $1 oculto", "autor", "Ana").contains("«El {autor} $1 oculto», de Ana"));
        comprobar("EtiquetasDeLibro: ni una oración cortada ni un párrafo largo abren capítulo; un título largo, sí",
                !EtiquetasDeLibro.abreCapitulo("capítulo anterior, la casa", true) && EtiquetasDeLibro.abreCapitulo("Capítulo 2", true)
                        && !EtiquetasDeLibro.abreCapitulo("Capítulo 3 de la ley " + "dice que nadie paga ".repeat(8), false)
                        && EtiquetasDeLibro.abreCapitulo("Capítulo XX. " + "De la jamás vista aventura ".repeat(8), false)
                        && !EtiquetasDeLibro.abreCapitulo("第四回中既將薛家母子在榮府內寄居等事略已表明", false), "");
        comprobar("Codificacion reconoce un PDF, un zip, un Office antiguo y un RTF, y no un texto",
                "un PDF".equals(formato("%PDF-1.4")) && formato("PK\u0003\u0004x").startsWith("un zip") && formato("{\\rtf1").equals("un RTF")
                        && formato("\u00D0\u00CF\u0011\u00E0").contains("Office") && formato("Título: X") == null && formato("") == null);
        Libro repetido = TextoPlano.leer("# Capítulo I\n\nUno.\n\n# Capítulo I\n\nDos.\n");
        comprobar("TextoPlano numera los capítulos repetidos, como PHP",
                repetido.pasajes().get(0).capitulo().equals("Capítulo I") && repetido.pasajes().get(1).capitulo().equals("Capítulo I · 2"));

        Libro conAdornos = TextoPlano.leer("# Uno\n\nHola.\n\n# # #\n\nSigue.\n* * *\nY más.\n\n—…\n");
        comprobar("TextoPlano: «# # #» y «* * *» separan escenas del mismo capítulo, y no son texto ni título",
                conAdornos.pasajes().equals(List.of(new Pasaje("Uno", "Hola."), new Pasaje("Uno", "Sigue."), new Pasaje("Uno", "Y más."), new Pasaje("Uno", "—…"))));
        comprobar("Lineas.unir y «Idioma: en-GB», como en PHP",
                Lineas.unir(List.of("uno", "dos")).equals("uno dos") && Lineas.unir(List.of("他来到了上", "海。", "“好。”", "他说")).equals("他来到了上海。“好。”他说")
                        && Lineas.unir(List.of("他说 OK", "好")).equals("他说 OK 好") && Lineas.unir(List.of()).isEmpty()
                        && TextoPlano.leer("Idioma: en-GB\n\nxyz abc").idioma().equals("en") && TextoPlano.leer("Idioma: pt_BR\n\nxyz abc").idioma().equals("pt"));

        PreparadorDeTerminos preparado = PreparadorDeTerminos.preparar(libro, List.of(new Pasaje("Capítulo 1: Faro", "El barco salió del puerto.")), es, AjustesDeBusqueda.largo(false));
        comprobar("PreparadorDeTerminos da los temas y suma el título del capítulo al índice si el ajuste lo pide",
                preparado.temas().size() <= 5 && preparado.indice().get(0).contains("faro") && !preparado.texto().get(0).contains("faro"));
        comprobar("AjustesDeBusqueda: un libro corto se busca por párrafos y uno de 1.000 pasajes, por ventanas y en dos pasos",
                !AjustesDeBusqueda.esLargo(libro) && AjustesDeBusqueda.paraLibro(libro).ventana() == 0
                        && AjustesDeBusqueda.largo(true).corto() == 50 && AjustesDeBusqueda.largo(false).dosPasos());
        comprobar("Ventanas parte un párrafo largo en ventanas de 3 oraciones que se solapan de a 1",
                Ventanas.partir(List.of(new Pasaje("C", "Uno. Dos. Tres. Cuatro. Cinco.")), 3, 1, 0).size() == 2
                        && Ventanas.unirCortos(List.of(new Pasaje("C", "Y dijo:"), new Pasaje("C", "Algo más largo que eso.")), 20).size() == 1
                        && Ventanas.unirCortos(List.of(new Pasaje("C", "他說。"), new Pasaje("C", "「好。」")), 50).get(0).texto().equals("他說。「好。」"));

        Conversador c = new Conversador(libro);
        comprobar("RespuestasDeReglas contesta el saludo y deja pasar la pregunta del contenido",
                c.intencion("hola") != null && c.intencion("barco puerto") == null);
        comprobar("BuscadorDePasajes cita el pasaje que se parece a la pregunta",
                c.pasajesPara("barco puerto amanecer", 2).size() == 1 && c.cantidadDeTerminos("barco puerto") == 2);
    }
}
