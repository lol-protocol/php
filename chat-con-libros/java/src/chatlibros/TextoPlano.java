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

    private TextoPlano() {
    }

    /** Las etiquetas de todos los perfiles juntas. */
    private record Etiquetas(Set<String> titulo, Set<String> autor, Set<String> idioma, Set<String> capitulo, List<Pattern> regex) {
    }

    private static Etiquetas etiquetas;

    private static synchronized Etiquetas etiquetas() {
        if (etiquetas == null) {
            Set<String> titulo = new LinkedHashSet<>();
            Set<String> autor = new LinkedHashSet<>();
            Set<String> idioma = new LinkedHashSet<>();
            Set<String> capitulo = new LinkedHashSet<>();
            List<Pattern> regex = new ArrayList<>();
            for (Idioma i : Idioma.todos()) {
                for (String e : i.etiquetas("titulo")) {
                    titulo.add(Plegado.plegar(e));
                }
                for (String e : i.etiquetas("autor")) {
                    autor.add(Plegado.plegar(e));
                }
                for (String e : i.etiquetas("idioma")) {
                    idioma.add(Plegado.plegar(e));
                }
                for (String e : i.etiquetas("capitulo")) {
                    capitulo.add(Plegado.plegar(e));
                }
                if (i.capituloRegex() != null) {
                    regex.add(Pattern.compile(i.capituloRegex()));
                }
            }
            etiquetas = new Etiquetas(titulo, autor, idioma, capitulo, regex);
        }
        return etiquetas;
    }

    static Libro leer(String texto) {
        if (texto.startsWith("﻿")) {
            texto = texto.substring(1);
        }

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

        Idioma idioma = Idioma.porCodigo(codigo);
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
            pasajes.add(new Pasaje(capitulo, String.join(" ", parrafo)));
            parrafo.clear();
        }
    }
}
