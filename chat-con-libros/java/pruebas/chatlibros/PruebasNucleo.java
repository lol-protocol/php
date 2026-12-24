package chatlibros;

import java.nio.file.Path;
import java.util.List;

import static chatlibros.EjecutarPruebas.*;

/** Parte de EjecutarPruebas: normalización, libro, sinónimos, índice y conversador. Comparte con ella los contadores, el libro de ejemplo y los ayudantes. */
final class PruebasNucleo {
    private PruebasNucleo() {
    }

    static void normaliza() throws Exception {
        comprobar("texto quita acentos y pasa a minúsculas",
                Normalizador.texto("Él dijo: ¡Mañana, en la CAÑADA!").equals("el dijo: ¡manana, en la canada!"));
        comprobar("palabras descarta vacías y cortas",
                Normalizador.palabras("Los sueños de la casa, y a").equals(List.of("suenos", "casa")));
        comprobar("raiz quita -es y -s",
                Normalizador.raiz("reyes").equals("rey") && Normalizador.raiz("relojeros").equals("relojero"));
        comprobar("raiz deja las palabras cortas",
                Normalizador.raiz("mes").equals("mes") && Normalizador.raiz("casa").equals("casa"));
        comprobar("raiz quita terminaciones verbales y -mente", Normalizador.raiz("esperaban").equals("esper")
                && Normalizador.raiz("llegando").equals("lleg") && Normalizador.raiz("claramente").equals("clara"));
        comprobar("raiz no destroza las palabras cortas", Normalizador.raiz("mar").equals("mar")
                && Normalizador.raiz("mujer").equals("mujer") && Normalizador.raiz("mente").equals("mente"));
        comprobar("«pasó», «sucedió», «hizo»… (el molde de la pregunta) no cuentan como palabras de búsqueda",
                Normalizador.palabras("¿Qué pasó, sucedió u ocurrió? ¿Qué hizo? Lo que pasa y hace.").isEmpty()
                        && Normalizador.palabras("¿Qué pasó con el naranjo?").equals(List.of("naranjo")));
        comprobar("terminos aplica raíz", Normalizador.terminos("Los sueños de los relojeros").equals(List.of("sueno", "relojero")));
    }

    static void libro() throws Exception {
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

    static void sinonimos() throws Exception {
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

    /** Un libro donde el barco sale siempre y la capital una sola vez. */
    private static Conversador delBarco(int cuantos) {
        List<Pasaje> pasajes = new java.util.ArrayList<>();
        for (int i = 1; i <= cuantos; i++) {
            pasajes.add(new Pasaje("Capítulo I", i == 7 ? "Llegaron a la capital de noche." : "El barco siguió la costa hasta el faro " + i + "."));
        }
        return new Conversador(new Libro("El barco", "N. N.", pasajes, "es"));
    }

    static void indice() throws Exception {
        Indice indice = new Indice(List.of(List.of("gato", "perro"), List.of("perro", "perro", "casa"), List.of("mar", "sal")));
        comprobar("el pasaje con más repeticiones gana", indice.buscar(List.of("perro"), 3).get(0).pasaje() == 1);
        comprobar("un término ausente da puntaje 0", indice.buscar(List.of("dragon"), 1).get(0).puntaje() == 0.0);
        comprobar("los empates los decide el número de pasaje",
                new Indice(List.of(List.of("x"), List.of("x"))).buscar(List.of("x"), 2).get(0).pasaje() == 0);
        comprobar("puntaje coseno máximo 1 para el mismo pasaje",
                Math.abs(indice.buscar(List.of("mar", "sal"), 1).get(0).puntaje() - 1.0) < 1e-9);
        comprobar("fraccionConocida: una de cuatro palabras conocidas da 0,25",
                Math.abs(indice.fraccionConocida(List.of(List.of("gato"), List.of("zeta"), List.of("eta"), List.of("teta"))) - 0.25) < 1e-9);
        comprobar("fraccionConocida: una palabra cuenta si el libro tiene algún sinónimo suyo",
                indice.fraccionConocida(List.of(List.of("zeta", "mar"), List.of("eta"))) == 0.5);
        comprobar("fraccionConocida: sin palabras es 1", indice.fraccionConocida(List.of()) == 1.0);
        comprobar("presenciaMaxima: manda la palabra que está en más pasajes",
                Math.abs(indice.presenciaMaxima(List.of(List.of("gato"), List.of("perro"), List.of("zeta"))) - 2.0 / 3.0) < 1e-9);
        comprobar("presenciaMaxima: una palabra y su sinónimo suman sus pasajes, sin contar dos veces el mismo",
                indice.presenciaMaxima(List.of(List.of("gato", "perro", "mar"))) == 1.0);
        comprobar("presenciaMaxima: sin palabras conocidas es 0", indice.presenciaMaxima(List.of(List.of("zeta"))) == 0.0);
        Conversador barco = delBarco(600);
        comprobar("calla si conoce la mitad de las palabras y la que conoce sale una vez en 600 pasajes",
                barco.pasajesPara("¿Cuál es la capital de Francia?", 2).isEmpty());
        comprobar("cita si la palabra conocida es tema del libro, aunque no conozca la otra", !barco.pasajesPara("¿Naufragó el barco?", 2).isEmpty());
        comprobar("cita si conoce todas las palabras, aunque salgan una sola vez", !barco.pasajesPara("¿Llegaron a la capital de noche?", 2).isEmpty());
        comprobar("en un libro corto una sola aparición basta para citar", !delBarco(400).pasajesPara("¿Cuál es la capital de Francia?", 2).isEmpty());
        Indice bm = new Indice(List.of(
                List.of("alfa", "alfa", "alfa", "alfa", "alfa", "x", "y"), List.of("alfa", "beta", "x", "y"), List.of("otro", "distinto"),
                List.of("alfa", "beta", "x", "y", "z", "w", "u", "v", "q", "r", "s", "t")));
        List<Indice.Resultado> r = bm.buscarBm25(List.of(List.of("alfa"), List.of("beta")), 10);
        comprobar("BM25 deja solo los pasajes con alguna palabra de la consulta", r.size() == 3 && r.stream().noneMatch(x -> x.pasaje() == 2));
        comprobar("BM25 satura la frecuencia: el pasaje corto con las dos palabras le gana al que repite una cinco veces", r.get(0).pasaje() == 1);
        List<List<String>> parr = List.of(List.of("alfa", "x"), List.of("alfa", "beta", "p1", "p2", "p3", "p4"), List.of("otro", "tema"), List.of("mas", "cosas"));
        List<Pasaje> unidadesPar = new java.util.ArrayList<>();
        for (int i = 0; i < parr.size(); i++) {
            unidadesPar.add(new Pasaje("C" + i, String.join(" ", parr.get(i))));
        }
        Indice indicePar = new Indice(parr);
        List<Conversador.Cita> porBm = new BuscadorDePasajes(indicePar, null, unidadesPar, 0.1, 5, 0.0, BuscadorDePasajes.PESO_COBERTURA).buscar(List.of(List.of("alfa"), List.of("beta")), 2);
        comprobar("por párrafos gana el pasaje que trae las dos palabras y se cita su coseno",
                porBm.size() == 2 && porBm.get(0).capitulo().equals("C1") && porBm.get(1).capitulo().equals("C0")
                        && new BuscadorDePasajes(indicePar, null, unidadesPar, 0.5, 5, 0.0, BuscadorDePasajes.PESO_COBERTURA).buscar(List.of(List.of("alfa"), List.of("beta")), 2).size() == 1);
        Indice sin = new Indice(List.of(List.of("boda", "enlace", "x", "y"), List.of("boda", "carta", "x", "y"), List.of("carta", "x", "y", "z"), List.of("otro", "x", "y", "z")));
        List<List<String>> ideas = List.of(List.of("boda", "enlace"), List.of("carta"));
        List<Indice.Resultado> cubiertos = sin.reordenarPorCobertura(sin.buscarBm25(ideas, 4), ideas, 4.0);
        comprobar("una palabra y su sinónimo son una sola idea: gana el pasaje con las dos ideas, no el que trae los dos sinónimos", cubiertos.get(0).pasaje() == 1);
        comprobar("un sinónimo basta para cubrir su idea", sin.reordenarPorCobertura(List.of(new Indice.Resultado(0, 1.0)), List.of(List.of("enlace", "boda")), 4.0).get(0).puntaje() == 5.0);
        comprobar("BM25 sin palabras conocidas no da nada, y repetir la consulta no suma dos veces",
                bm.buscarBm25(List.of(List.of("nada")), 5).isEmpty() && bm.buscarBm25(List.of(List.of("alfa"), List.of("alfa")), 5).equals(bm.buscarBm25(List.of(List.of("alfa")), 5)));
    }

    static void conversador() throws Exception {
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
}
