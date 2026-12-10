# Mayoría de edad: los siete países que quedaron en 18 con dudas

> **No es asesoría legal.** Es lo que encontré buscando en la web el 9 de diciembre de 2026, con **resúmenes de búsqueda y páginas de terceros**, no leyendo
> los códigos completos ni con un abogado de cada país. Las leyes cambian y la edad depende a veces del acto (contratar, casarse, votar, ser responsable
> penalmente). **Nada de esto se cambió en la base**: es una propuesta para que la persona a cargo la confirme (ver
> [`DECISIONES-DE-DATOS-PERSONALES.md`](DECISIONES-DE-DATOS-PERSONALES.md), punto 2). Cada fila dice qué tan firme es lo que encontré.

El panel guarda **una sola edad por país** (`paises.mayoria_de_edad`) y la usa para decidir si alguien puede ser cliente. Lo que importa aquí es la mayoría de
edad **civil** (poder obligarse por contrato), no la penal ni la electoral.

| País | Hoy | Lo que encontré | Certeza | Propuesta |
|---|---|---|---|---|
| **Bolivia** | 18 | El artículo 4 del Código Civil, modificado por la [Ley 2089 del 5 de mayo de 2000](https://www.lexivox.org/norms/BO-L-2089.html): «la mayoría de edad se adquiere a los dieciocho años cumplidos». Antes era 21. | **Alta** | Dejar en **18**. |
| **Túnez** | 18 | La [Ley n.º 2010-39 del 26 de julio de 2010](https://legislation-securite.tn/wp-content/uploads/sites/5/2023/11/Loi-n°-2010-39-du-26-Juillet-2010-Fr.pdf) «portant unification de l'âge de la majorité civile» lo bajó de 20 a 18. Su artículo 8 deja fuera algunas materias y no pude leer cuáles. | **Alta** para lo general | Dejar en **18**. |
| **Camerún** | 18 | Las fuentes coinciden en **21** para la mayoría civil, heredada del Código de Napoleón ([un resumen jurídico](https://fluxdeconnaissances.com/information/page/read/40352-quel-est-lage-de-la-majorite-civile-au-cameroun) y [una tesis](https://www.memoireonline.com/02/22/12609/m_La-problmatique-de-la-candidature-en-droit-lectoral-camerounais10.html), que citan el código de la nacionalidad). La penal es 18 y la electoral 20. Ninguna reproduce el artículo vigente. | **Media** | Subir a **21**. |
| **Nueva Zelanda** | 18 | La [Age of Majority Act 1970](https://legislation.govt.nz/act/public/1970/137/en/latest/) dice «full age» a los **20**; la versión que leí es de 2021 y no confirmé que se haya reformado. Los contratos de menores tienen su propia ley (la mayoría de edad a efectos de contratar suele ser 18) y no pude verificarla. | **Media**, y puede depender del acto | **20** si se quiere el criterio conservador; **18** si lo que importa es contratar. Decidir. |
| **Indonesia** | 18 | **Depende de la ley**: el Código Civil (art. 330) dice **21**; la ley de protección de la infancia, **18**; la de administración de población, **17** ([un resumen](https://globalchildexploitationpolicy.org/legal-summaries/indonesia) y [un artículo académico](https://www.atlantis-press.com/article/125985809.pdf)). | **Baja** (las leyes se contradicen) | **21** si se quiere el criterio conservador. |
| **Nicaragua** | 18 | **Las fuentes se contradicen.** Un [decreto de 1875](https://nicaragua.justia.com/nacionales/decretos-legislativos/decreto-disponiendo-que-todo-nicaraguense-es-mayor-de-edad-a-los-21-anos-feb-27-1875/gdoc) y, según un resumen, el artículo 162 del [Código de Familia de 2014](https://nicaragua.justia.com/nacionales/leyes/codigo-de-familia-1-oct-8-2014/gdoc) dicen **21**; una tesis universitaria que apareció en la búsqueda dice que el Código de Familia la bajó a 18. No leí el artículo. | **Baja** | **21** (el criterio conservador) **hasta leer el artículo 162**. |
| **Estados Unidos** | 18 | **Depende del estado**: 18 en casi todos, **19 en Alabama** (§ 26-1-1) y **Nebraska** (§ 43-2101), **21 en Mississippi** ([Cornell LII](https://www.law.cornell.edu/wex/age_of_majority)). Algunas fuentes agregan Pensilvania, Indiana, Colorado, Maryland o Nueva Jersey con otros valores y **no pude verificarlo**. | **Alta** para AL, NE y MS; **baja** para el resto de las dudas | **Una sola edad por país no alcanza** (ver abajo). |

## El caso de Estados Unidos

Con una sola cifra por país hay dos malas opciones:
- **18** (hoy): admite a alguien de 18 a 20 que, en Mississippi, es menor; y de 18, que en Alabama y Nebraska también lo es.
- **21**: rechaza a adultos válidos de 18 a 20 años de los otros 47 estados.

La salida real sería guardar **el estado** del cliente y una edad por estado, pero eso es un cambio de diseño (un campo nuevo, una tabla de edades por estado y la
validación del alta) que no hice. Decidir si hace falta depende de **cuántos clientes de EE. UU. vas a tener**: si son pocos, conviene subir a 21 el país entero
y aceptar rechazar a algún adulto; si son muchos, vale la pena el cambio.

## Si se aceptan las propuestas

Es una fila por país, sin tocar código, y solo vale para **altas nuevas** (a los clientes que ya están no se les revisa la edad):

```sql
-- Revisar cada línea antes de correrla; la base acepta de 16 a 25.
UPDATE paises SET mayoria_de_edad = 21 WHERE codigo IN ('CM', 'ID', 'NI');
UPDATE paises SET mayoria_de_edad = 20 WHERE codigo = 'NZ';   -- o dejar en 18 si lo que importa es contratar
-- Bolivia (BO) y Túnez (TN) quedan en 18: no hay nada que cambiar.
```

Si se quiere que quede en el repositorio y no en una base, va como migración nueva (`NNN_*.sql`), como la `010` y la `017`.

## Qué falta para estar seguro

- **Leer el texto vigente** de Camerún, Nicaragua (artículo 162), Indonesia y Nueva Zelanda (más su ley de contratos de menores). Solo dos filas, Bolivia y Túnez, tienen una fuente primaria que dice lo que dice la tabla.
- Decidir el criterio: **conservador** (la edad más alta que pueda aplicar: nunca admite a un menor, pero rechaza a algún adulto válido) o **fiel** (la edad que dice la ley para contratar).
