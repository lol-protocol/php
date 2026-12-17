package chatlibros;

import java.util.List;

import static chatlibros.EjecutarPruebas.*;

/** Parte de EjecutarPruebas: las clases que salieron de Idioma, Libro y Conversador, probadas una por una. */
final class PruebasModulos {
    private PruebasModulos() {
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
        comprobar("Intenciones reconoce un saludo y no una pregunta del contenido",
                "saludo".equals(Intenciones.de(es, "hola")) && Intenciones.de(es, "qué pasó con el barco") == null);
        comprobar("DetectorDeIdioma distingue el español del inglés",
                DetectorDeIdioma.detectar("el perro y la casa de los niños en el parque").codigo().equals("es")
                        && DetectorDeIdioma.detectar("the dog and the house of the children in the park").codigo().equals("en"));

        Libro libro = TextoPlano.leer("Título: Prueba\nAutor: Ana\n\n# Uno\n\nEl barco salió del puerto al amanecer.\n");
        comprobar("TextoPlano lee título, autor, capítulo y pasaje", libro.titulo().equals("Prueba") && libro.autor().equals("Ana")
                && libro.pasajes().size() == 1 && libro.pasajes().get(0).capitulo().equals("Uno"));

        Libro repetido = TextoPlano.leer("# Capítulo I\n\nUno.\n\n# Capítulo I\n\nDos.\n");
        comprobar("TextoPlano numera los capítulos repetidos, como PHP",
                repetido.pasajes().get(0).capitulo().equals("Capítulo I") && repetido.pasajes().get(1).capitulo().equals("Capítulo I · 2"));

        Conversador c = new Conversador(libro);
        comprobar("RespuestasDeReglas contesta el saludo y deja pasar la pregunta del contenido",
                c.intencion("hola") != null && c.intencion("barco puerto") == null);
        comprobar("BuscadorDePasajes cita el pasaje que se parece a la pregunta",
                c.pasajesPara("barco puerto amanecer", 2).size() == 1 && c.cantidadDeTerminos("barco puerto") == 2);
    }
}
