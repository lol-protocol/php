package chatlibros;

import java.nio.file.Path;

/** Dónde están los archivos de datos (datos/estaticos/idiomas, datos/estaticos/plegado.tsv…): la carpeta «datos» del proyecto. */
final class Datos {
    private Datos() {
    }

    /** Por defecto, «datos/estaticos» desde la carpeta de trabajo; con -Dchatlibros.datos=ruta se cambia. */
    static Path carpeta() {
        return Path.of(System.getProperty("chatlibros.datos", "datos/estaticos"));
    }
}
