<?php

declare(strict_types=1);

namespace App\Desarrollo;

use App\Dominio\MayoriaDeEdad;
use App\Dominio\RangoEdad;
use DateTimeImmutable;

/** Las personas de ejemplo: nombre, email y perfil (pais, ciudad, idioma, genero y rango de edad). */
final class Perfiles
{
    public static function nombreUnico(array $usados, array $pila, array $apellidos): array
    {
        do {
            $nombre = $pila[array_rand($pila)] . ' ' . $apellidos[array_rand($apellidos)];
        } while (isset($usados[$nombre]));
        return [$nombre, $nombre . ' ' . $apellidos[array_rand($apellidos)]];
    }

    public static function emailUnico(string $nombre, array $dominios, array &$emailsUsados): string
    {
        $base = strtolower(str_replace(' ', '.', $nombre));
        $base = strtr($base, ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u']);
        $dominio = $dominios[array_rand($dominios)];
        $email = $base . '@' . $dominio;
        $i = 1;
        while (isset($emailsUsados[$email])) {
            $email = $base . $i . '@' . $dominio;
            $i++;
        }
        $emailsUsados[$email] = true;
        return $email;
    }

    /** @return array{pais_codigo:string, ciudad:string, idioma:string, genero:string, rango_de_edad:string, moneda:string} */
    public static function perfilAleatorio(array $paisPesos, array $ciudadesPorPais, array $idiomaPorPais, array $monedaPorPais, array $mayoriaPorPais, array $generoPesos, DateTimeImmutable $hoy): array
    {
        $paisCodigo = Azar::eleccionPonderada($paisPesos);
        // Nadie por debajo de la mayoria de su pais. Para los paises de 18 el sorteo es el de siempre.
        $mayoria = $mayoriaPorPais[$paisCodigo];
        $edad = mt_rand(max(18, $mayoria), 68);
        $nacimiento = $hoy->modify("-{$edad} years")->modify('-' . mt_rand(0, 364) . ' days');
        // Un 29 de febrero, restarle 18 anios cae en el 1 de marzo de hace 18 anios: esa persona todavia tiene 17, y el
        // ClienteRepository no la deja entrar como cliente. Cualquier otro dia esto no hace nada.
        while (!MayoriaDeEdad::cumplida(Formato::fecha($nacimiento), $hoy, $mayoria)) {
            $nacimiento = $nacimiento->modify('-1 day');
        }
        $ciudades = $ciudadesPorPais[$paisCodigo];

        return [
            'pais_codigo' => $paisCodigo,
            'ciudad' => $ciudades[array_rand($ciudades)],
            'idioma' => $idiomaPorPais[$paisCodigo],
            'genero' => Azar::eleccionPonderada($generoPesos),
            'rango_de_edad' => RangoEdad::deFecha(Formato::fecha($nacimiento), $hoy),   // la fecha no se guarda (migracion 021)
            'moneda' => $monedaPorPais[$paisCodigo],
        ];
    }
}
