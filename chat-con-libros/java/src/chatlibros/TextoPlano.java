package chatlibros;

import java.util.ArrayList;
import java.util.HashMap;
import java.util.LinkedHashSet;
import java.util.List;
import java.util.Map;
import java.util.Set;
import java.util.regex.Matcher;
import java.util.regex.Pattern;

/**
 * Port de src/Libros/TextoPlano.php: lee un libro en texto plano. «Título:», «Autor:» e «Idioma:» son metadatos (en el
 * idioma de cualquier perfil), los capítulos se abren con «#» o con «Capítulo N», y cada párrafo es un pasaje.
 */
final class TextoPlano {
    private static final Pattern METADATO = Pattern.compile("^([^:：]{1,30}?)\\s*[:：]\\s*(.*)\\z", Pattern.UNICODE_CHARACTER_CLASS | Pattern.DOTALL);
    private static final Pattern CARACTER_DESPUES_DE_CAPITULO = Pattern.compile("^[\\s\\d:：]$", Pattern.UNICODE_CHARACTER_CLASS);

    /** Las líneas que encierran el texto en un .txt de Project Gutenberg. */
    private static final Pattern MARCA_DE_GUTENBERG = Pattern.compile("^\\*{3}\\s*(START|END) OF (?:THE|THIS) PROJECT GUTENBERG EBOOK", Pattern.CASE_INSENSITIVE);

    /** Las marcas de Aozora Bunko (ver TextoPlano::sinFurigana). */
    private static final Pattern NOTA_DE_AOZORA = Pattern.compile("［＃[^］\\n]*］");
    private static final Pattern FURIGANA_MARCADA = Pattern.compile("｜([^《》｜\\n]+)《[^》\\n]+》");
    private static final Pattern FURIGANA = Pattern.compile("(?<=[々〆ヶ\\x{3400}-\\x{9FFF}\\x{F900}-\\x{FAFF}\\x{20000}-\\x{3FFFF}])《[ぁ-ゟァ-ヿ]+》");

    private static final int PASAJES_DEL_ENCABEZADO = 10;

    private TextoPlano() {
    }

    /** Las etiquetas de todos los perfiles juntas. */
    private record Etiquetas(Set<String> titulo, Set<String> autor, Set<String> idioma, Set<String> capitulo, List<Pattern> regex) {
    }

    private static Etiquetas etiquetas;

    private static synchronized Etiquetas etiquetas() {
        if (etiquetas == null) {
            List<Pattern> regex = new ArrayList<>();
            for (Idioma i : Idioma.todos()) {
                if (i.capituloRegex() != null) {
                    regex.add(Pattern.compile(i.capituloRegex()));
                }
            }
            etiquetas = new Etiquetas(plegadas("titulo"), plegadas("autor"), plegadas("idioma"), plegadas("capitulo"), regex);
        }
        return etiquetas;
    }

    /** Las palabras que cada idioma usa para una etiqueta («título», «title»…), plegadas y sin repetir. */
    private static Set<String> plegadas(String clave) {
        Set<String> palabras = new LinkedHashSet<>();
        for (Idioma i : Idioma.todos()) {
            i.etiquetas(clave).forEach(e -> palabras.add(Plegado.plegar(e)));
        }
        return palabras;
    }

    static Libro leer(String texto) {
        if (texto.startsWith("﻿")) {
            texto = texto.substring(1);
        }

        texto = sinFurigana(texto);
        Etiquetas et = etiquetas();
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

            if (l.isEmpty()) {
                cerrarParrafo(parrafo, pasajes, capitulo);
                continue;
            }
            // Los datos del libro van al principio y se dicen una vez; más adentro son texto (ver TextoPlano::metadatoDelEncabezado).
            boolean enEncabezado = pasajes.isEmpty() || (capitulo.isEmpty() && pasajes.size() < PASAJES_DEL_ENCABEZADO);
            String[] meta = enEncabezado ? metadato(l, et) : null;
            if (meta != null && datos.getOrDefault(meta[0], "").isEmpty()) {
                datos.put(meta[0], meta[1]);
            } else if (l.startsWith("#") || abreCapitulo(l, et)) {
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

    /** «Título: X» → {"titulo", "X"}; null si la línea no es un metadato (ver TextoPlano::metadato). */
    private static String[] metadato(String linea, Etiquetas et) {
        Matcher m = METADATO.matcher(linea);
        if (!m.find()) {
            return null;
        }
        String etiqueta = Plegado.plegar(m.group(1));
        String clave = et.titulo().contains(etiqueta) ? "titulo"
                : et.autor().contains(etiqueta) ? "autor"
                : et.idioma().contains(etiqueta) ? "idioma" : null;
        return clave == null ? null : new String[] {clave, Lineas.recortar(m.group(2))};
    }

    private static boolean abreCapitulo(String linea, Etiquetas et) {
        String plano = Plegado.plegar(linea);
        for (String palabra : et.capitulo()) {
            if (plano.startsWith(palabra)) {
                int desde = palabra.length();
                String siguiente = desde >= plano.length() ? "" : new String(Character.toChars(plano.codePointAt(desde)));
                if (siguiente.isEmpty() || CARACTER_DESPUES_DE_CAPITULO.matcher(siguiente).find()) {
                    return true;
                }
            }
        }
        for (Pattern regex : et.regex()) {
            if (regex.matcher(linea).find()) {
                return true;
            }
        }
        return false;
    }

    private static void cerrarParrafo(List<String> parrafo, List<Pasaje> pasajes, String capitulo) {
        if (!parrafo.isEmpty()) {
            pasajes.add(new Pasaje(capitulo, Lineas.unir(parrafo)));
            parrafo.clear();
        }
    }
}
