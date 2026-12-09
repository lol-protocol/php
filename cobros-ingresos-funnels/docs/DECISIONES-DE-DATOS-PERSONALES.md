# Decisiones pendientes sobre datos personales (cobros-ingresos-funnels)

> **No es asesoría legal ni una opinión sobre ninguna ley.** Reúne lo que este panel hace hoy con los datos de las personas y las decisiones que
> **la persona a cargo** tiene que tomar antes de usarlo con clientes reales. Desde el 26 de octubre de 2026 se decidió no consultar a un
> abogado (ver [`PREGUNTAS-PARA-ABOGADO.md`](../../PREGUNTAS-PARA-ABOGADO.md), de la raíz del repositorio): donde dice «decidir», decide esa persona,
> bajo su responsabilidad. Si alguna vez se consulta a alguien, este documento es lo que se le lleva.

Cada punto dice **qué hace hoy el código**, **qué hay que decidir** y **cómo se cambia**.

## 1. Qué datos personales guarda

| Dónde | Qué | Hasta cuándo |
|---|---|---|
| `clientes` | nombre, email, ciudad, país, idioma, género, rango de edad (no la fecha de nacimiento: migración `021`) | hasta que alguien lo anonimiza |
| `usuarios_funnel` | nombre, email, ciudad, país, idioma, género, rango de edad, canal y fechas de cada etapa | hasta que se anonimiza al cliente enlazado; los que no se convirtieron, para siempre |
| `boletas`, `pagos`, `notas_credito` | montos, fechas, concepto y motivo (texto libre), ligados a un cliente | para siempre: son los libros de cobros |
| `auditoria` | quién hizo qué y cuándo; la entrada del alta de un cliente lleva su nombre y email, y las de sus boletas, pagos y devoluciones su nombre (todas se reescriben al anonimizar, migración `024`) | para siempre |
| `datos_anonimizados*` | los datos originales de quien se anonimizó, **durante el plazo para deshacer** | 7 días, y luego los borra `bin/purgar_anonimizados.php` |
| respaldos (`bin/respaldar.php`) | **todo lo de arriba**, tal como estaba el día del respaldo | `--dias` (14 por defecto), y las copias que se hagan a mano |

**Qué hay que decidir:** si esta lista es la que se quiere guardar. Dos que merecen una mirada: el *concepto* de las boletas y el *motivo* de las notas son
texto libre (alguien puede escribir ahí un nombre o un dato de salud), y los usuarios del funnel que nunca se convierten **no tienen ninguna forma
de borrarse** (anonimizar parte del cliente, no del usuario del funnel suelto).

## 2. La edad de mayoría de cada país

**Qué hace hoy.** El panel solo da de alta a quien cumplió la edad de mayoría de **su país** (`paises.mayoria_de_edad`, migración `010`), comprobada con la
fecha exacta al alta (`ClienteRepository::crear`). Después se guarda solo el tramo.

| Edad | Países |
|---|---|
| 19 | Canadá, Corea del Sur, Argelia |
| 20 | Tailandia |
| 21 | Singapur, Egipto, Emiratos Árabes Unidos, Kuwait, Bahréin, Honduras, Puerto Rico |
| 18 | todos los demás |

**Qué hay que decidir.** Quedaron en 18 **con dudas**, porque la edad depende del acto o de la región: Estados Unidos (19 en Alabama y Nebraska, 21 en
Mississippi), Nueva Zelanda, Indonesia, Túnez, Camerún, Nicaragua y Bolivia. Para cada uno, o se confirma el 18 o se cambia: [`MAYORIA-DE-EDAD-A-REVISAR.md`](MAYORIA-DE-EDAD-A-REVISAR.md) trae lo que encontré de cada país, con su fuente, qué tan firme es y una propuesta. Y la misma tabla completa
merece una revisión de quien conozca esos países: **la lista no es asesoría legal**.

**Cómo se cambia.** Es una fila, sin tocar código: `UPDATE paises SET mayoria_de_edad = 21 WHERE codigo = 'US';` (la base acepta de 16 a 25).
Dos límites: solo vale **para altas nuevas** (a los clientes que ya están no se les revisa la edad, porque ya no se guarda la fecha), y un país con
menos de 18 no podría tener clientes (el piso de la base es el tramo «18-24»).

## 3. Cuánto se guarda lo que se anonimiza

**Qué hace hoy.** Anonimizar a un cliente borra su nombre, email y ciudad; se puede deshacer **7 días** y después es definitivo. Pero **los respaldos
hechos antes de anonimizar siguen teniendo los datos** hasta que se borren por antigüedad.

**Qué hay que decidir.**
1. **¿7 días son suficientes** para deshacer una anonimización pedida por error? Cambiarlo es una línea (`AnonimizacionRepository::PLAZO_DIAS`) y el
   número que fija su prueba.
2. **¿Cuánto conservar los respaldos?** Hoy 14 días (`--dias`). Si alguien pide que se borren sus datos, en el peor caso siguen esos 14 días más en los
   respaldos. Más días protegen mejor de una pérdida; menos, de la permanencia de datos que ya no deberían estar.
3. **¿Y las copias que se hagan a mano o en otra máquina?** Nada las depura solas: hay que decidir quién las borra y cuándo.
4. **Los respaldos anteriores a las migraciones `021` y `022`** todavía tienen las fechas de nacimiento: decidir si se borran el día del despliegue.

**Cómo se cambia.** El plazo, en código; la retención de respaldos, con `--dias=N` en el cron.

## 4. Quién puede ver y tocar los datos

**Qué hace hoy.** El panel **no tiene login a propósito** (decisión de la persona a cargo; el código del login se conserva en `_Garbage/`). Quien llegue
a la dirección ve todos los datos personales y puede anonimizar, anular y crear. El control es del servidor web (autenticación básica o lista de IPs) y
`bin/comprobar_acceso.php` comprueba desde afuera que quedó puesto.

**Qué hay que decidir.**
1. **Quién tiene la contraseña o la IP permitida**, y cómo se cambia cuando alguien se va.
2. **Que la auditoría no dice quién**: sin login, `usuario_id` queda vacío y la entrada solo dice que *alguien* anonimizó o anuló. Si hace falta saber
   quién, hay que cambiar esa decisión (volver a poner login) o aceptar que no se sabe.
3. **Qué hacer si hay una fuga**: ver [`SI-HAY-UNA-FUGA.md`](../../SI-HAY-UNA-FUGA.md).

## Lo que sí está resuelto

- Los datos de un cliente se pueden borrar (nombre, email y ciudad) conservando las cifras, con constancia en la auditoría sin datos personales.
- La fecha de nacimiento no se guarda.
- Un menor no puede entrar como cliente, ni por la app ni por un `INSERT` directo (la base rechaza el tramo «Menor de 18»).
