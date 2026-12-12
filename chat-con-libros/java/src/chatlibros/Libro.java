package chatlibros;

import java.io.IOException;
import java.nio.file.NoSuchFileException;
import java.nio.file.Path;
import java.util.ArrayList;
import java.util.LinkedHashSet;
import java.util.List;
import java.util.Set;
import java.util.regex.Matcher;
import java.util.regex.Pattern;

/**
 * Port de src/Libros/Libro.php: un libro en texto plano, dividido en pasajes con su capítulo y con el idioma en que está
 * escrito (el que dice «Idioma: fr», o el que se detecta por el texto). Entiende «Título:», «Autor:» y «Capítulo»
 * en el idioma de cualquier perfil.
 */
public record Libro(String titulo, String autor, List<Pasaje> pasajes, String idioma) {
    /** @deprecated desde 2026-11: el valor por defecto sale de mensaje.sin-titulo del perfil del idioma del libro. */
    @Deprecated
    public static final String TITULO_POR_DEFECTO = "Libro sin título";
    /** @deprecated desde 2026-11: el valor por defecto sale de mensaje.sin-autor del perfil del idioma del libro. */
    @Deprecated
    public static final String AUTOR_POR_DEFECTO = "autor desconocido";

    private static final Pattern METADATO = Pattern.compile("^([^:：]{1,30}?)\\s*[:：]\\s*(.*)$", Pattern.UNICODE_CHARACTER_CLASS);
    private static final Pattern CARACTER_DESPUES_DE_CAPITULO = Pattern.compile("^[\\s\\d:：]$", Pattern.UNICODE_CHARACTER_CLASS);

    public Libro {
        pasajes = List.copyOf(pasajes);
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

    public static Libro desdeTexto(String texto) {
        if (texto.startsWith("﻿")) {
            texto = texto.substring(1);
        }

        Etiquetas et = etiquetas();
        String titulo = "";
        String autor = "";
        String codigo = "";
        List<Pasaje> pasajes = new ArrayList<>();
        String capitulo = "Inicio";
        List<String> parrafo = new ArrayList<>();

        for (String linea : Lineas.de(texto)) {
            String l = linea.trim();

            if (l.isEmpty()) {
                cerrarParrafo(parrafo, pasajes, capitulo);
                continue;
            }
            Matcher meta = METADATO.matcher(l);
            if (meta.find() && esMetadato(Plegado.plegar(meta.group(1)), et)) {
                String etiqueta = Plegado.plegar(meta.group(1));
                String valor = meta.group(2).trim();
                if (et.titulo().contains(etiqueta)) {
                    titulo = valor;
                } else if (et.autor().contains(etiqueta)) {
                    autor = valor;
                } else {
                    codigo = valor.toLowerCase(java.util.Locale.ROOT);
                }
            } else if (l.startsWith("#") || abreCapitulo(l, et)) {
                cerrarParrafo(parrafo, pasajes, capitulo);
                capitulo = l.replaceFirst("^[# ]+", "").trim();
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
            idioma = Idioma.detectar(muestra.toString());
        }
        return new Libro(
                titulo.isEmpty() ? idioma.mensaje("sin-titulo") : titulo,
                autor.isEmpty() ? idioma.mensaje("sin-autor") : autor,
                pasajes,
                idioma.codigo());
    }

    public static Libro desdeArchivo(Path ruta) throws IOException {
        String texto = Normalizador.leer(ruta);
        if (texto == null) {
            throw new NoSuchFileException(ruta.toString());
        }
        return desdeTexto(texto);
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
