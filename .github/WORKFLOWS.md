<!-- Generado por .github/scripts/listar-workflows.py: no lo edites a mano. -->
# Workflows

Lista generada de `.github/workflows/`: el nombre, cuándo corre cada uno y sus jobs, leídos del propio
workflow. Para qué sirve cada uno está en la sección «CI/CD» del [README](../README.md); esta tabla
se regenera con `python3 .github/scripts/listar-workflows.py`, y `estructura.yml` falla si no está al día.

| Archivo | Nombre | Cuándo corre | Jobs |
|---|---|---|---|
| [`borrar-ramas-fusionadas.yml`](workflows/borrar-ramas-fusionadas.yml) | Borrar ramas fusionadas | `pull_request`, `workflow_dispatch` | `probar`, `borrar` |
| [`estructura.yml`](workflows/estructura.yml) | Estructura del repo | `push`, `pull_request`, `workflow_dispatch` | `readme-projects`, `readme-workflows`, `workflows-listado`, `claude-md-rutas`, `enlaces-md`, `composer-validate`, `landing-page` |
| [`iconos.yml`](workflows/iconos.yml) | Iconos | `push`, `pull_request`, `workflow_dispatch` | `iconos` |
| [`informe-de-ramas.yml`](workflows/informe-de-ramas.yml) | Informe de ramas | `push`, `pull_request`, `schedule`, `workflow_dispatch` | `ramas` |
| [`laws-freshness.yml`](workflows/laws-freshness.yml) | Leyes - vigencia de los datos | `push`, `schedule`, `workflow_dispatch` | `freshness`, `issue` |
| [`laws-links.yml`](workflows/laws-links.yml) | Leyes - enlaces de referencia | `pull_request`, `schedule`, `workflow_dispatch` | `links`, `issue` |
| [`laws-modules.yml`](workflows/laws-modules.yml) | Leyes (privacidad y copyright) | `push`, `pull_request` | `copias`, `test`, `database` |
| [`laws-textos-oficiales.yml`](workflows/laws-textos-oficiales.yml) | Leyes - textos de las fuentes | `pull_request`, `workflow_dispatch` | `probar`, `textos` |
| [`marcalibros-b.yml`](workflows/marcalibros-b.yml) | Marcalibros (generar catalogo y pruebas) | `push`, `pull_request`, `workflow_dispatch` | `catalogo` |
| [`pruebas-astros-3d.yml`](workflows/pruebas-astros-3d.yml) | Pruebas astros-3d | `push`, `pull_request`, `workflow_dispatch` | `astros-3d`, `navegador` |
| [`pruebas-backoffice.yml`](workflows/pruebas-backoffice.yml) | Pruebas backoffice | `push`, `pull_request`, `workflow_dispatch` | `analisis-estatico`, `versiones-php`, `pruebas` |
| [`pruebas-chat-con-libros.yml`](workflows/pruebas-chat-con-libros.yml) | Pruebas chat-con-libros | `push`, `pull_request`, `workflow_dispatch` | `php`, `phpstan`, `java` |
| [`pruebas-citas-pos.yml`](workflows/pruebas-citas-pos.yml) | Pruebas citas POS | `push`, `pull_request`, `workflow_dispatch` | `pruebas`, `phpstan`, `navegador` |
| [`pruebas-cobros-ingresos-funnels.yml`](workflows/pruebas-cobros-ingresos-funnels.yml) | Pruebas cobros, ingresos y funnels | `push`, `pull_request`, `workflow_dispatch` | `tests` |
| [`pruebas-defamatory-content-review.yml`](workflows/pruebas-defamatory-content-review.yml) | Pruebas defamatory-content-review | `push`, `pull_request`, `workflow_dispatch` | `phpunit`, `chat-front-guard` |
| [`pruebas-document-formats.yml`](workflows/pruebas-document-formats.yml) | Pruebas document-formats | `push`, `pull_request`, `workflow_dispatch` | `document-formats`, `document-formats-database`, `document-formats-navegador` |
| [`pruebas-efemerides.yml`](workflows/pruebas-efemerides.yml) | Pruebas efemerides | `push`, `pull_request`, `workflow_dispatch` | `js`, `navegador`, `php` |
| [`pruebas-estimacion-suscriptores.yml`](workflows/pruebas-estimacion-suscriptores.yml) | Pruebas estimacion-suscriptores | `push`, `pull_request`, `workflow_dispatch` | `pruebas` |
| [`pruebas-etiquetador-pos.yml`](workflows/pruebas-etiquetador-pos.yml) | Pruebas etiquetador-pos | `push`, `pull_request`, `workflow_dispatch` | `pruebas`, `corpus` |
| [`pruebas-interruptores.yml`](workflows/pruebas-interruptores.yml) | Pruebas interruptores | `push`, `pull_request`, `workflow_dispatch` | `pruebas`, `phpstan` |
| [`pruebas-listado-colores.yml`](workflows/pruebas-listado-colores.yml) | Pruebas Listado-colores | `push`, `pull_request`, `workflow_dispatch` | `listado-colores`, `listado-colores-matriz` |
| [`pruebas-listado-paises.yml`](workflows/pruebas-listado-paises.yml) | Pruebas Listado-paises | `push`, `pull_request`, `schedule`, `workflow_dispatch` | `listado-paises`, `navegador`, `postgresql`, `reproducir` |
| [`pruebas-marcalibros.yml`](workflows/pruebas-marcalibros.yml) | Pruebas marcalibros | `push`, `pull_request`, `workflow_dispatch` | `php`, `catalogo`, `navegador` |
| [`pruebas-marketing.yml`](workflows/pruebas-marketing.yml) | Pruebas marketing | `push`, `pull_request`, `workflow_dispatch` | `pruebas` |
| [`pruebas-mortalidad-historica.yml`](workflows/pruebas-mortalidad-historica.yml) | Pruebas mortalidad-historica | `push`, `pull_request`, `workflow_dispatch` | `mortalidad-historica`, `php`, `js`, `reproducir` |
| [`pruebas-musica-infinita.yml`](workflows/pruebas-musica-infinita.yml) | Pruebas musica-infinita | `push`, `pull_request`, `workflow_dispatch` | `pruebas`, `lint`, `navegador`, `mezcla`, `accesibilidad` |
| [`pruebas-newsletter-plugin.yml`](workflows/pruebas-newsletter-plugin.yml) | Pruebas newsletter-plugin | `push`, `pull_request`, `workflow_dispatch` | `documentos`, `phpstan` |
| [`pruebas-parsing-fb-in-mas.yml`](workflows/pruebas-parsing-fb-in-mas.yml) | Pruebas Parsing-fb-in-mas | `push`, `pull_request`, `workflow_dispatch` | `pruebas` |
| [`pruebas-personas-especiales.yml`](workflows/pruebas-personas-especiales.yml) | Pruebas personas-especiales | `push`, `pull_request`, `workflow_dispatch` | `personas-especiales`, `migraciones`, `analisis-estatico` |
| [`pruebas-phone-directory.yml`](workflows/pruebas-phone-directory.yml) | Pruebas phone-directory | `push`, `pull_request`, `workflow_dispatch` | `phone-directory`, `phone-directory-ports` |
| [`pruebas-portadas-svg.yml`](workflows/pruebas-portadas-svg.yml) | Pruebas portadas SVG | `push`, `pull_request`, `workflow_dispatch` | `pruebas`, `php-nuevo` |
| [`pruebas-signos-zodiacales.yml`](workflows/pruebas-signos-zodiacales.yml) | Pruebas signos-zodiacales | `push`, `pull_request`, `workflow_dispatch` | `signos-zodiacales`, `galeria`, `php` |
| [`pruebas-siluetas-ancestrales.yml`](workflows/pruebas-siluetas-ancestrales.yml) | Pruebas siluetas-ancestrales | `push`, `pull_request`, `workflow_dispatch` | `siluetas-ancestrales` |
| [`pruebas-url-routing.yml`](workflows/pruebas-url-routing.yml) | Pruebas url-routing | `push`, `pull_request`, `workflow_dispatch` | `url-routing`, `analisis-estatico`, `navegador`, `despliegue` |
| [`pruebas-web-animations.yml`](workflows/pruebas-web-animations.yml) | Pruebas web-animations | `push`, `pull_request`, `workflow_dispatch` | `web-animations` |
| [`vps-setup-e2e.yml`](workflows/vps-setup-e2e.yml) | vps-setup e2e | `pull_request`, `schedule`, `workflow_dispatch` | `install-all` |
| [`vps-setup.yml`](workflows/vps-setup.yml) | vps-setup | `push`, `pull_request` | `scripts`, `real-tools` |
