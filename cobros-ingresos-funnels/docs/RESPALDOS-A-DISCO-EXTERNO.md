# Respaldos a un disco externo, a mano

El panel respalda la base solo (`bin/respaldar.php`, ver «Respaldos» en el [README](../README.md)), pero ese respaldo vive **en el mismo servidor**: si el servidor se pierde, se pierde con él. Esta guía cubre el segundo paso que se decidió: **copiar los respaldos a un disco externo, a mano**, sin automatizarlo.

> **No la probé con un disco ni un servidor reales.** Los comandos son los habituales de Linux (`cryptsetup`, `rsync`, `sha256sum`) y están escritos con cuidado, pero la primera vez hay que hacerlos con calma y comprobar cada paso. El primer ensayo de verdad es parte de la guía (sección 5).

## 1. Qué hay en un respaldo, y por qué el disco se cifra

Un respaldo es una copia **completa** de la base: clientes (nombre, correo, rango de edad), boletas, pagos y la auditoría. Es lo más sensible que sale del servidor. Por eso:

- **El disco se cifra entero** (LUKS, sección 2). Un disco sin cifrar que se pierde, se roba o se presta es una fuga de datos personales.
- **Se guarda aparte del servidor**, en un lugar cerrado, y se conecta solo mientras se copia.
- **Quien lo maneja es una persona concreta** (sección 6), no «quien pase».

## 2. Preparar el disco (una sola vez)

Con el disco conectado al servidor (o a otra máquina Linux de confianza). **Esto borra todo lo que tenga el disco.** Antes de seguir, comprobar cuál es con `lsblk` (tamaño y modelo); en estos ejemplos es `/dev/sdX`, y **equivocarse de letra borra otro disco**.

```bash
lsblk -o NAME,SIZE,MODEL,MOUNTPOINT          # identificar el disco externo
sudo cryptsetup luksFormat /dev/sdX          # pide una frase de paso: elegir una larga
sudo cryptsetup open /dev/sdX copias-cobros  # lo abre como /dev/mapper/copias-cobros
sudo mkfs.ext4 -L copias-cobros /dev/mapper/copias-cobros
sudo cryptsetup close copias-cobros
```

La **frase de paso** no vive en el servidor ni en el mismo lugar que el disco. Si se pierde, los respaldos son irrecuperables; conviene que la conozcan dos personas, o guardarla en un gestor de contraseñas. (LUKS permite además una segunda frase con `cryptsetup luksAddKey`.)

## 3. Cada copia

Una vez por semana es un buen punto de partida (el respaldo del servidor es diario; el disco guarda el estado a esa fecha). Con el disco conectado:

```bash
sudo cryptsetup open /dev/sdX copias-cobros
sudo mkdir -p /mnt/copias-cobros
sudo mount /dev/mapper/copias-cobros /mnt/copias-cobros

# Copiar solo los respaldos que aún no están (nunca pisa ni borra nada del disco):
sudo rsync -a --ignore-existing --chmod=F600,D700 /var/backups/cobros/ /mnt/copias-cobros/cobros/

# Comprobar que lo copiado es idéntico y se puede leer:
cd /var/backups/cobros && sha256sum base-*.dump > /tmp/sumas.txt
cd /mnt/copias-cobros/cobros && sha256sum --check --quiet /tmp/sumas.txt && echo "copias idénticas"
sudo pg_restore --list "$(ls -1 /mnt/copias-cobros/cobros/base-*.dump | tail -1)" >/dev/null && echo "el último se puede leer"

sudo umount /mnt/copias-cobros
sudo cryptsetup close copias-cobros
```

Después de cada copia, **desconectar el disco y guardarlo**. Si queda conectado y montado, no protege de nada (un fallo, un borrado o un virus lo alcanzan igual).

Ajustar `/var/backups/cobros` a la `RESPALDOS_CARPETA` real (la misma que usa el cron de `deploy/cobros.cron`). `--ignore-existing` no usa `--delete`: el disco **no borra solo**, y por eso hace falta la sección 4.

## 4. Cuánto tiempo se guardan las copias

El respaldo del servidor se rota solo (14 días por defecto); el disco **no**: crece hasta que alguien depure. Hay que fijar una retención y cumplirla. Hasta que la persona decida otra cosa, un punto de partida razonable es **conservar unas 8 semanas** y borrar lo más viejo a mano al hacer la copia:

```bash
# con el disco montado; primero MIRAR qué se borraría:
find /mnt/copias-cobros/cobros -name 'base-*.dump' -mtime +56 -print
# y recién si la lista es la esperada:
find /mnt/copias-cobros/cobros -name 'base-*.dump' -mtime +56 -delete
```

Lo que esto implica, para decidirlo con los ojos abiertos (ver también [DECISIONES-DE-DATOS-PERSONALES.md](DECISIONES-DE-DATOS-PERSONALES.md)):

- **Anonimizar un cliente no lo saca de las copias ya hechas.** Durante los 7 días de plazo los datos siguen en la base, y los respaldos de antes los conservan. Si hace falta que desaparezcan de verdad, hay que depurar esas copias: no existe un comando que borre a una persona de un respaldo, se borra el archivo entero (o se espera a que venza la retención).
- **Los respaldos hechos antes de la migración 021** todavía llevan la fecha de nacimiento (la 021 la borra de la base), y los hechos antes de anonimizar a alguien llevan su nombre, email y ciudad. Si la idea es dejar de guardarlos, hay que decidir cuándo se eliminan esos archivos.
- Cuanto más larga la retención, más tiempo viven los datos personales de alguien que ya pidió anonimizarse. Es una decisión de la persona, no un detalle técnico.

## 5. Probar que se restaura (antes de confiar en el disco)

Un respaldo que nunca se restauró no se sabe si sirve. **Hacerlo al menos una vez** con el disco real, en una base de prueba, no en la de producción:

```bash
# como superusuario de Postgres:
createdb -O cobros_app cobros_restaurada
# con el usuario de la app (la receta completa está en «Respaldos» del README):
pg_restore --no-owner --host=127.0.0.1 --username=cobros_app \
  --dbname=cobros_restaurada /mnt/copias-cobros/cobros/base-AAAAMMDD-HHMMSS.dump
```

Comprobar que hay clientes, boletas y pagos, y que `php bin/migrar.php` apuntando a esa base dice «La base ya estaba al día». Luego borrar la base de prueba (`dropdb cobros_restaurada`): también tiene datos personales.

Para **recuperar de verdad** tras perder el servidor: instalar uno nuevo ([DESPLIEGUE.md](DESPLIEGUE.md)), abrir el disco como en la sección 3, restaurar el respaldo más reciente en la base de la app y arrancar. Se pierde lo ocurrido después de ese respaldo.

## 6. Quién, cuándo y qué se anota

Definirlo por escrito (cualquier cuaderno o archivo cifrado sirve), porque «a mano» solo funciona si hay un responsable:

| Qué | Quién | Cuándo |
|---|---|---|
| Hacer la copia (sección 3) | *a definir* | cada semana, día fijo |
| Depurar copias viejas (sección 4) | la misma persona | en cada copia |
| Probar una restauración (sección 5) | *a definir* | cada 3 meses y tras cambiar de servidor o de versión de PostgreSQL |
| Guardar la frase de paso | dos personas | siempre |

Anotar en cada copia: fecha, nombre del último archivo copiado y si las comprobaciones salieron bien. `php bin/estado.php` avisa si el respaldo **del servidor** tiene más de 36 horas, pero **no mira el disco**: que el disco esté al día solo lo sabe esta anotación.

## 7. Si el disco se pierde o se roba

Con LUKS y una frase de paso larga los datos no se leen sin ella, pero no hay que apoyarse solo en eso: sustituir el disco, anotar qué fechas cubría y revisar con quien responda por lo legal si hay que avisar a alguien, según [DECISIONES-DE-DATOS-PERSONALES.md](DECISIONES-DE-DATOS-PERSONALES.md).
