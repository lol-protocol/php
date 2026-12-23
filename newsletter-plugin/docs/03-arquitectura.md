# 03 · Arquitectura común (ambos carriles)

Ambos carriles comparten la misma lógica de núcleo. Lo que cambia es la estrategia de programación y el proveedor de contenido.

## Principios
- Core agnóstico de plataforma.
- Adaptadores para todo lo externo (correo, notificaciones, datos del host). La clasificación de cambios sensibles la entrega el host con el evento (docs/05, decisión 9).
- Políticas declarativas, en docs/01-politicas.md.
- Carriles separados: newsletter con agrupación; notificaciones en tiempo real.
- Fail-closed para lo sensible.
- Sin valores de datos personales en los logs.

---

## 1. Vista general

```mermaid
flowchart LR
  subgraph Host["Plataforma host (Conce o POS)"]
    DU["Datos de usuario y árbol"]
    REV["Revisor de textos (defamatory-content-review)"]
    EV["Eventos de cambio, con su clasificación"]
  end
  subgraph Plugin["Plugin de newsletter"]
    SUB["Suscripciones"]
    PERF["Resolutor de perfil"]
    POL["Políticas por plataforma"]
    PROV["ContentProvider"]
    Q[("Cola de newsletter")]
    AGR["Agrupación"]
    REN["Renderizador"]
    SENS["Regla sensible"]
    PREF[("Preferencias de aviso")]
    NA["Adaptador de notificaciones"]
  end
  CRON["Scheduler cron"]
  MAIL["Correo del host (MailSender, por proveedor externo)"]
  NOTIF["Carril de notificaciones"]

  DU --> PERF --> POL --> AGR
  CRON --> PROV --> Q
  SUB --> AGR
  Q --> AGR --> REN --> MAIL
  REV -.clasificación.-> EV
  EV --> SENS
  PREF -.-> SENS
  SENS --> NA --> NOTIF
```

---

## 2. Carril 1 · Newsletter POS

```mermaid
flowchart TD
  A["Cron horario: ¿es el día 15 a las 09:00 hora Santiago?"] --> B["Leer suscriptores activos de POS"]
  B --> C["Segmentar: coleccionista, explorador o sin perfil"]
  C --> D["ContentProvider POS arma fragmentos del mes"]
  D --> E{"¿Hay contenido?"}
  E -- No --> F["No enviar"]
  E -- Sí --> G["Renderizar plantilla por segmento"]
  G --> H["Enviar por correo"]
  H --> I["Registrar en send_log"]
```

---

## 3. Carril 1 · Newsletter Conce

```mermaid
flowchart TD
  A["Cron horario"] --> B["ContentProvider Conce recoge novedades nuevas"]
  B --> C["Encolar por usuario"]
  C --> D["Recalcular perfil e intervalo efectivo"]
  D --> E{"¿Ventana vencida en zona del usuario?"}
  E -- No --> Z["Esperar"]
  E -- Sí --> F{"¿Hay items pendientes?"}
  F -- No --> Z
  F -- Sí --> G["Renderizar correo con bloque familiar opcional"]
  G --> H["Enviar y marcar items como enviados"]
  H --> I["Registrar send_log por usuario y ventana"]
```

---

## 4. Carril 2 · Notificaciones Conce (tiempo real)

```mermaid
sequenceDiagram
  participant H as Host Conce
  participant P as Plugin
  participant S as Regla sensible
  participant A as Adaptador
  participant N as Carril notificaciones
  H->>P: evento de cambio en registro, con su campo y su clasificación
  P->>P: guardar en sensitive_event
  P->>S: evaluar
  alt campo sensible, o clasificación ausente o incompleta
    S-->>P: notificar
    P->>P: armar destinatarios: titulares, persona afectada y familiares que aceptaron
    P->>P: quitar a quien apagó los avisos o ya recibió este campo y ficha en los últimos 10 minutos
    alt queda algún destinatario
      P->>A: emitir evento con la lista ya filtrada
      A->>N: llamada directa
      N-->>A: ack o error por persona
      A-->>P: resultado
      P->>P: marcar enviado, o pendiente con un intento más
      opt tercer intento fallido
        P->>P: marcar error y alertar por correo
      end
    else no queda nadie
      P->>P: registrar el evento y no enviar
    end
  else no sensible
    S-->>P: no notificar
  end
```

---

## 5. Atributos no funcionales

- **Observabilidad:** métricas de envíos, omitidos por falta de contenido, errores, notificaciones pendientes y avisos omitidos por preferencia. Un aviso sensible en `error` genera una alerta por correo a una dirección que define cada integración (decidido el 10-dic-2026).
- **Privacidad:** los logs no contienen valores de datos personales.
- **Resiliencia:** reintentos acotados, idempotencia y fail-closed.
- **Dependencias externas:** correo del host (que envía por el proveedor externo), carril de notificaciones (firmas propuestas en docs/02, por validar con Conce) y datos del host, que entrega también la clasificación de los cambios sensibles.
