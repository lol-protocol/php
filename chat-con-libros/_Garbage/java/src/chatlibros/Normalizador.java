// De Normalizador.java: palabras() y terminos() con idioma.
    public static List<String> palabras(String texto, Idioma idioma) {
        return idioma.palabras(texto);
    }

    public static List<String> terminos(String texto, Idioma idioma) {
        return idioma.terminos(texto);
    }
