<?php

declare(strict_types=1);

namespace App\Support\Operacion\Copias;

/** Encryption of a copy with age: the public keys it is made for, and the private key (kept elsewhere) that opens it. */
final class Cifrado
{
    /** An age public key (X25519): «age1» and 58 characters of the bech32 alphabet. */
    private const DESTINATARIO = '/^age1[qpzry9x8gf2tvdw0s3jn54khce6mua7l]{58}\z/';

    /** The first line of every file age writes: what is checked on an encrypted copy, which cannot be opened without the private key. */
    private const CABECERA_AGE = 'age-encryption.org/v1';

    /** @param list<string> $destinatarios */
    public static function validar(array $destinatarios): void
    {
        foreach ($destinatarios as $destinatario) {
            if (preg_match(self::DESTINATARIO, $destinatario) !== 1) {
                throw new \InvalidArgumentException('Un destinatario de age es una clave pública «age1…» de 62 caracteres (age-keygen la imprime).');
            }
        }
    }

    /**
     * Encrypts a verified plain copy for the recipients and gives the result its final name, or fails with nothing left.
     *
     * @param list<string> $destinatarios
     * @throws \RuntimeException when age is missing or fails, or what it wrote is not an age file
     */
    public static function cifrar(array $destinatarios, string $plano, string $final): void
    {
        $parcial = $final . '.parcial';
        @unlink($parcial);
        $comando = ['age'];
        foreach ($destinatarios as $destinatario) {
            array_push($comando, '-r', $destinatario);
        }
        array_push($comando, '-o', $parcial, $plano);

        try {
            [$codigo, $error] = Procesos::correr($comando, Procesos::entorno());
            if ($codigo !== 0) {
                throw new \RuntimeException('age falló (código ' . $codigo . ')' . ($error !== '' ? ": {$error}" : '.') . ' ¿Está instalado? (apt install age)');
            }
            $cabecera = is_file($parcial) ? (string)file_get_contents($parcial, false, null, 0, strlen(self::CABECERA_AGE)) : '';
            if ($cabecera !== self::CABECERA_AGE) {
                throw new \RuntimeException('age no dejó un archivo cifrado.');
            }
            Archivos::cerrar($parcial, $final);
        } catch (\RuntimeException $e) {
            @unlink($parcial);
            throw $e;
        }
    }

    /**
     * Decrypts a copy into a temporary file, which the caller deletes.
     *
     * @return string the path of the temporary file
     * @throws \RuntimeException when there is no key, or age cannot decrypt the copy with it
     */
    public static function descifrar(string $archivo, ?string $identidad): string
    {
        if ($identidad === null || !is_file($identidad)) {
            throw new \RuntimeException('La copia está cifrada: hace falta --identidad con el archivo de la clave privada de age (la que NO está en el servidor).');
        }
        $temporal = (string)tempnam(sys_get_temp_dir(), 'copia-verificar-');
        [$codigo, $error] = Procesos::correr(['age', '-d', '-i', $identidad, '-o', $temporal, $archivo], Procesos::entorno());
        if ($codigo !== 0) {
            @unlink($temporal);
            throw new \RuntimeException('age no pudo descifrar la copia (¿es la clave correcta?)' . ($error !== '' ? ": {$error}" : '.'));
        }

        return $temporal;
    }
}
