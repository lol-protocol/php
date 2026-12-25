# 🤖 Contexto para otra IA: `marcalibros-plataforma-pos-brand-identity/`

**Lee primero [`CLAUDE.md`](CLAUDE.md)**, de esta carpeta: tiene las decisiones de la persona y las reglas que no se ven a simple vista. Aquí solo está el mapa. No confundir con `marcalibros_b/`, que es otro proyecto (vertical, 1:7).

## Stack
- Python 3 con Pillow y numpy: el generador.
- PHP 8.1 o más, sin framework: el módulo y la aplicación. PHPUnit y PHPStan nivel 6 para las pruebas.
- Sin base de datos: los marcalibros creados se guardan en disco.

## Arquitectura
- `generator/` → escribe `catalog/` e `images/`. Es determinista.
- `php/`: módulo `Marcalibros\`. Valida la imagen, la recorta a 7:1 y lee el catálogo.
- `app/`: aplicación `MarcalibrosApp\`, que usa el módulo. Sin cuentas ni login.
- `brand-tokens.md`: paleta, contrastes y trazos.

## Dependencias con otras carpetas
- `../defamatory-content-review`: obligatoria para la aplicación (revisa el texto).
- `../interruptores`: opcional, con `MARCALIBROS_INTERRUPTORES`.
- `../vps-setup/06_E-setup-marcalibros-app.sh`: la instala en el VPS.

## Comandos
- `python3 generator/generar_marcalibros.py`: después, `git status` no debe mostrar cambios si no tocaste el generador.
- En `php/` y en `app/`: `composer install && ./vendor/bin/phpunit`
- En `app/`: `php -S localhost:8080 -t public public/index.php`

Las variables `MARCALIBROS_*` están en `app/README.md`.
