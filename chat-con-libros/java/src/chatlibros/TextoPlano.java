package chatlibros;

import java.util.ArrayList;
import java.util.LinkedHashSet;
import java.util.List;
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
        String titulo = "";
        String autor = "";
        String codigo = "";
        List<Pasaje> pasajes = new ArrayList<>();
        String capitulo = ""; // abajo se le pone nombre en el idioma del libro
        java.util.Map<String, Integer> vistos = new java.util.HashMap<>();
        List<String> parrafo = new ArrayList<>();

        for (String linea : Lineas.de(texto)) {
            String l = Lineas.recortar(linea);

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
                continue;
            }

            if (l.isEmpty()) {
                cerrarParrafo(parrafo, pasajes, capitulo);
                continue;
            }
            Matcher meta = METADATO.matcher(l);
            if (meta.find() && esMetadato(Plegado.plegar(meta.group(1)), et)) {
                String etiqueta = Plegado.plegar(meta.group(1));
                String valor = Lineas.recortar(meta.group(2));
                if (et.titulo().contains(etiqueta)) {
                    titulo = valor;
                } else if (et.autor().contains(etiqueta)) {
                    autor = valor;
                } else {
                    codigo = valor.toLowerCase(java.util.Locale.ROOT);
                }
            } else if (l.startsWith("#") || abreCapitulo(l, et)) {
                cerrarParrafo(parrafo, pasajes, capitulo);
                capitulo = Lineas.recortar(l.replaceFirst("^[# ]+", ""));
                // Si cada parte reinicia «Capítulo I», las etiquetas repetidas se numeran para no fundir capítulos.
                int veces = vistos.merge(capitulo, 1, Integer::sum);
                if (veces > 1) {
                    capitulo += " · " + veces;
                }
            } else {
                parrafo.add(l);
            }
        }
        cerrarParrafo(parrafo, pasajes, capitulo);

        Idioma idioma = Idioma.porCodigo(codigo.replaceFirst("[-_].*$", "")); // «en-GB» es «en»
        if (idioma == null) {
            StringBuilder muestra = new StringBuilder();
            for (int i = 0; i < Math.min(60, pasajes.size()); i++) {
                if (i > 0) {
                    muestra.append(' ');
                }
                muestra.append(pasajes.get(i).texto());
            }
            idioma = DetectorDeIdioma.detectar(muestra.toString());
        }
        String sinCapitulo = idioma.mensaje("sin-capitulo");
        pasajes.replaceAll(p -> p.capitulo().isEmpty() ? new Pasaje(sinCapitulo, p.texto()) : p);
        return new Libro(
                titulo.isEmpty() ? idioma.mensaje("sin-titulo") : titulo,
                autor.isEmpty() ? idioma.mensaje("sin-autor") : autor,
                pasajes,
                idioma.codigo());
    }

    /** Port de TextoPlano::sinFurigana: sin la lectura de los ideogramas ni las notas de composición. */
    private static String sinFurigana(String texto) {
        String sinNotas = NOTA_DE_AOZORA.matcher(texto).replaceAll("");
        return FURIGANA.matcher(FURIGANA_MARCADA.matcher(sinNotas).replaceAll("$1")).replaceAll("");
    }

    private static boolean esMetadato(String etiqueta, Etiquetas et) {
        return et.titulo().contains(etiqueta) || et.autor().contains(etiqueta) || et.idioma().contains(etiqueta);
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
