package chatlibros;

import java.util.ArrayList;
import java.util.HashMap;
import java.util.List;
import java.util.Map;
import java.util.regex.Matcher;
import java.util.regex.Pattern;

/**
 * Port de src/Libros/TextoPlano.php: lee un libro en texto plano. «Título:», «Autor:» e «Idioma:» son metadatos (en el
 * idioma de cualquier perfil), los capítulos se abren con «#» o con «Capítulo N», y cada párrafo es un pasaje.
 */
final class TextoPlano {
    /** Las líneas que encierran el texto en un .txt de Project Gutenberg. */
    private static final Pattern MARCA_DE_GUTENBERG = Pattern.compile("^\\*{3}\\s*(START|END) OF (?:THE|THIS) PROJECT GUTENBERG EBOOK", Pattern.CASE_INSENSITIVE);

    /** Las marcas de Aozora Bunko (ver TextoPlano::sinFurigana). */
    private static final Pattern NOTA_DE_AOZORA = Pattern.compile("［＃[^］\\n]*］");
    private static final Pattern FURIGANA_MARCADA = Pattern.compile("｜([^《》｜\\n]+)《[^》\\n]+》");
    private static final Pattern FURIGANA = Pattern.compile("(?<=[々〆ヶ\\x{3400}-\\x{9FFF}\\x{F900}-\\x{FAFF}\\x{20000}-\\x{3FFFF}])《[ぁ-ゟァ-ヿ]+》");

    private static final int PASAJES_DEL_ENCABEZADO = 10;

    private TextoPlano() {
    }

    static Libro leer(String texto) {
        if (texto.startsWith("﻿")) {
            texto = texto.substring(1);
        }

        texto = sinFurigana(texto);
        Map<String, String> datos = new HashMap<>();
        List<Pasaje> pasajes = new ArrayList<>();
        String capitulo = ""; // abajo se le pone nombre en el idioma del libro
        Map<String, Integer> vistos = new HashMap<>();
        List<String> parrafo = new ArrayList<>();
        boolean enMarca = false; // dentro de una marca de inicio que el título parte en varias líneas

        for (String linea : Lineas.de(texto)) {
            String l = Lineas.recortar(linea);

            if (enMarca) {
                enMarca = !l.isEmpty() && !l.endsWith("***");
                continue;
            }
            Matcher marca = MARCA_DE_GUTENBERG.matcher(l);
            if (marca.find()) {
                if (marca.group(1).equalsIgnoreCase("END")) {
                    break; // lo que sigue es la licencia
                }
                // Lo de antes es el encabezado: de él solo valen el título, el autor y el idioma, ya leídos.
                pasajes.clear();
                capitulo = "";
                parrafo.clear();
                vistos.clear();
                enMarca = !l.endsWith("***");
                continue;
            }

            if (l.isEmpty() || Lineas.esAdorno(l)) { // «* * *» o «# # #» separan escenas del mismo capítulo
                cerrarParrafo(parrafo, pasajes, capitulo);
                continue;
            }
            // Los datos del libro van al principio y se dicen una vez; más adentro son texto (ver TextoPlano::metadatoDelEncabezado).
            boolean enEncabezado = pasajes.isEmpty() || (capitulo.isEmpty() && pasajes.size() < PASAJES_DEL_ENCABEZADO);
            String[] meta = enEncabezado ? EtiquetasDeLibro.metadato(l) : null;
            if (meta != null && datos.getOrDefault(meta[0], "").isEmpty()) {
                datos.put(meta[0], meta[1]);
            } else if (l.startsWith("#") || EtiquetasDeLibro.abreCapitulo(l, !parrafo.isEmpty())) {
                cerrarParrafo(parrafo, pasajes, capitulo);
                capitulo = Libro.numerarRepetido(Lineas.recortar(l.replaceFirst("^[# ]+", "")), vistos);
            } else {
                parrafo.add(l);
            }
        }
        cerrarParrafo(parrafo, pasajes, capitulo);

        return Libro.armar(datos.getOrDefault("titulo", ""), datos.getOrDefault("autor", ""), pasajes, datos.getOrDefault("idioma", ""));
    }

    /** Port de TextoPlano::sinFurigana: sin la lectura de los ideogramas ni las notas de composición. */
    private static String sinFurigana(String texto) {
        String sinNotas = NOTA_DE_AOZORA.matcher(texto).replaceAll("");
        return FURIGANA.matcher(FURIGANA_MARCADA.matcher(sinNotas).replaceAll("$1")).replaceAll("");
    }

    private static void cerrarParrafo(List<String> parrafo, List<Pasaje> pasajes, String capitulo) {
        if (!parrafo.isEmpty()) {
            pasajes.add(new Pasaje(capitulo, Lineas.unir(parrafo)));
            parrafo.clear();
        }
    }
}
