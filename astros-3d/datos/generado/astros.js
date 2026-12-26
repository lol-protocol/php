// Generado por herramientas/generar.js desde datos/estatico/astros.json: no lo edites a mano.
window.ASTROS_DATOS = {
  "version": "1.2.0",
  "nota": "Valores de referencia redondeados (NASA Planetary Fact Sheet y fichas de satélites; estrellas, valores aproximados de la literatura). El radio de cada estrella trae su incertidumbre (baja, media o alta). Las texturas son procedurales: colores aproximados, no fotografías ni mapas científicos.",
  "categorias": {
    "planeta": "Planetas y planetas enanos (Plutón, Ceres, Eris y Makemake)",
    "luna": "Lunas del Sistema Solar (con su cuerpo padre)",
    "sol": "Soles: el Sol y estrellas de las constelaciones, con un color propio"
  },
  "astros": [
    {
      "id": "mercurio",
      "nombre": "Mercurio",
      "categoria": "planeta",
      "tipo": "Planeta rocoso",
      "radio_km": 2439.7,
      "masa_kg": 3.301e+23,
      "periodo_rotacion_h": 1407.6,
      "periodo_orbital_dias": 87.97,
      "inclinacion_eje_grados": 0.03,
      "distancia_media": {
        "valor": 57.9,
        "unidad": "millones de km",
        "referencia": "Sol"
      },
      "temperatura_media_k": 440,
      "atmosfera": "Casi inexistente (exosfera)",
      "anillos": false,
      "lunas": 0,
      "textura": {
        "tipo": "rocoso",
        "colores": [
          "#5e5853",
          "#8c8580",
          "#b3ada6"
        ],
        "craters": 260,
        "escala": 4
      },
      "gravedad_ms2": 3.7013390935421295,
      "densidad_kg_m3": 5426.847735155947
    },
    {
      "id": "venus",
      "nombre": "Venus",
      "categoria": "planeta",
      "tipo": "Planeta rocoso",
      "radio_km": 6051.8,
      "masa_kg": 4.867e+24,
      "periodo_rotacion_h": -5832.5,
      "periodo_orbital_dias": 224.7,
      "inclinacion_eje_grados": 177.36,
      "distancia_media": {
        "valor": 108.2,
        "unidad": "millones de km",
        "referencia": "Sol"
      },
      "temperatura_media_k": 737,
      "atmosfera": "Densa, de CO₂ con nubes de ácido sulfúrico",
      "anillos": false,
      "lunas": 0,
      "textura": {
        "tipo": "nubes",
        "colores": [
          "#d9b97a",
          "#e8d7a1",
          "#f5ecd0"
        ],
        "bandas": 4,
        "bandas_amplitud": 0.04,
        "halo": "#ffd98a"
      },
      "gravedad_ms2": 8.869076778142567,
      "densidad_kg_m3": 5242.265782799359
    },
    {
      "id": "tierra",
      "nombre": "Tierra",
      "categoria": "planeta",
      "tipo": "Planeta rocoso",
      "radio_km": 6371,
      "masa_kg": 5.972e+24,
      "periodo_rotacion_h": 23.934,
      "periodo_orbital_dias": 365.26,
      "inclinacion_eje_grados": 23.44,
      "distancia_media": {
        "valor": 149.6,
        "unidad": "millones de km",
        "referencia": "Sol"
      },
      "temperatura_media_k": 288,
      "atmosfera": "Nitrógeno y oxígeno, con nubes de agua",
      "anillos": false,
      "lunas": 1,
      "textura": {
        "tipo": "tierra",
        "oceano": [
          "#14406f",
          "#1b4f9c",
          "#2e7dc4"
        ],
        "tierra": [
          "#3f7d3a",
          "#6b7f3a",
          "#8a7a4a"
        ],
        "hielo": "#f2f6fa",
        "nubes": "#ffffff",
        "halo": "#6fb6ff",
        "capa_nubes": {
          "umbral": 0.52,
          "deriva": 1.15
        }
      },
      "gravedad_ms2": 9.819532032815959,
      "densidad_kg_m3": 5513.258738589094
    },
    {
      "id": "marte",
      "nombre": "Marte",
      "categoria": "planeta",
      "tipo": "Planeta rocoso",
      "radio_km": 3389.5,
      "masa_kg": 6.417e+23,
      "periodo_rotacion_h": 24.623,
      "periodo_orbital_dias": 686.98,
      "inclinacion_eje_grados": 25.19,
      "distancia_media": {
        "valor": 227.9,
        "unidad": "millones de km",
        "referencia": "Sol"
      },
      "temperatura_media_k": 210,
      "atmosfera": "Fina, de CO₂",
      "anillos": false,
      "lunas": 2,
      "textura": {
        "tipo": "rocoso",
        "colores": [
          "#8f3418",
          "#c1440e",
          "#e27b58"
        ],
        "craters": 120,
        "escala": 3,
        "casquetes": "#f4f1ee",
        "halo": "#e8a070"
      },
      "gravedad_ms2": 3.7277515985747836,
      "densidad_kg_m3": 3934.0195631294914
    },
    {
      "id": "jupiter",
      "nombre": "Júpiter",
      "categoria": "planeta",
      "tipo": "Gigante gaseoso",
      "radio_km": 69911,
      "masa_kg": 1.898e+27,
      "periodo_rotacion_h": 9.925,
      "periodo_orbital_dias": 4332.6,
      "inclinacion_eje_grados": 3.13,
      "distancia_media": {
        "valor": 778.5,
        "unidad": "millones de km",
        "referencia": "Sol"
      },
      "temperatura_media_k": 165,
      "atmosfera": "Hidrógeno y helio, con bandas de nubes",
      "anillos": true,
      "lunas": 95,
      "textura": {
        "tipo": "bandas",
        "colores": [
          "#a8765a",
          "#c49a76",
          "#e0c9a3",
          "#f1e4c9",
          "#9c6a50"
        ],
        "bandas": 8,
        "contraste": 0.42,
        "mancha": {
          "lat": -22,
          "lon": 20,
          "rx": 0.09,
          "ry": 0.045,
          "color": "#c5755a"
        },
        "anillos": {
          "interior": 1.29,
          "exterior": 1.81,
          "opacidad": 0.04,
          "colores": [
            "#5a4a40",
            "#7a6a5e",
            "#4a3e36"
          ]
        },
        "deformacion": 0.3,
        "grano": 0.03
      },
      "gravedad_ms2": 25.917397035788568,
      "densidad_kg_m3": 1326.084063780249
    },
    {
      "id": "saturno",
      "nombre": "Saturno",
      "categoria": "planeta",
      "tipo": "Gigante gaseoso",
      "radio_km": 58232,
      "masa_kg": 5.683e+26,
      "periodo_rotacion_h": 10.656,
      "periodo_orbital_dias": 10759.2,
      "inclinacion_eje_grados": 26.73,
      "distancia_media": {
        "valor": 1434,
        "unidad": "millones de km",
        "referencia": "Sol"
      },
      "temperatura_media_k": 134,
      "atmosfera": "Hidrógeno y helio, con bandas suaves",
      "anillos": true,
      "lunas": 274,
      "textura": {
        "tipo": "bandas",
        "colores": [
          "#b89a5e",
          "#c8a86a",
          "#e4d191",
          "#f0e3b8"
        ],
        "bandas": 7,
        "contraste": 0.45,
        "anillos": {
          "interior": 1.24,
          "exterior": 2.27,
          "opacidad": 1,
          "colores": [
            "#8f7c58",
            "#d6c08e",
            "#efe2bb",
            "#b9a374"
          ]
        }
      },
      "gravedad_ms2": 11.185114792829006,
      "densidad_kg_m3": 687.074653679189
    },
    {
      "id": "urano",
      "nombre": "Urano",
      "categoria": "planeta",
      "tipo": "Gigante de hielo",
      "radio_km": 25362,
      "masa_kg": 8.681e+25,
      "periodo_rotacion_h": -17.24,
      "periodo_orbital_dias": 30685,
      "inclinacion_eje_grados": 97.77,
      "distancia_media": {
        "valor": 2871,
        "unidad": "millones de km",
        "referencia": "Sol"
      },
      "temperatura_media_k": 76,
      "atmosfera": "Hidrógeno, helio y metano (le da el tono cian)",
      "anillos": true,
      "lunas": 28,
      "textura": {
        "tipo": "bandas",
        "colores": [
          "#5fb3c4",
          "#7fc4d0",
          "#9fd8e0",
          "#b6e6ec"
        ],
        "bandas": 5,
        "contraste": 0.15,
        "anillos": {
          "interior": 1.6,
          "exterior": 2,
          "opacidad": 0.5,
          "brillo": 0.7,
          "colores": [
            "#3b4f57",
            "#6f8a92",
            "#3b4f57"
          ]
        },
        "halo": "#9fe3f0"
      },
      "gravedad_ms2": 9.007182495377197,
      "densidad_kg_m3": 1270.3712373717458
    },
    {
      "id": "neptuno",
      "nombre": "Neptuno",
      "categoria": "planeta",
      "tipo": "Gigante de hielo",
      "radio_km": 24622,
      "masa_kg": 1.024e+26,
      "periodo_rotacion_h": 16.11,
      "periodo_orbital_dias": 60190,
      "inclinacion_eje_grados": 28.32,
      "distancia_media": {
        "valor": 4495.1,
        "unidad": "millones de km",
        "referencia": "Sol"
      },
      "temperatura_media_k": 72,
      "atmosfera": "Hidrógeno, helio y metano; vientos de los más rápidos",
      "anillos": true,
      "lunas": 16,
      "textura": {
        "tipo": "bandas",
        "colores": [
          "#1f2f8a",
          "#2b43a6",
          "#3f54ba",
          "#5b7bd0"
        ],
        "bandas": 6,
        "contraste": 0.5,
        "mancha": {
          "lat": -22,
          "lon": 120,
          "rx": 0.09,
          "ry": 0.04,
          "color": "#0f1f6a"
        },
        "halo": "#4f7cff",
        "anillos": {
          "interior": 1.7,
          "exterior": 2.55,
          "opacidad": 0.2,
          "colores": [
            "#2b3a6a",
            "#4a5f9a",
            "#222e55"
          ]
        }
      },
      "gravedad_ms2": 11.272999948317743,
      "densidad_kg_m3": 1637.726462393788
    },
    {
      "id": "pluton",
      "nombre": "Plutón",
      "categoria": "planeta",
      "tipo": "Planeta enano (hielo y roca)",
      "radio_km": 1188.3,
      "masa_kg": 1.303e+22,
      "periodo_rotacion_h": -153.3,
      "periodo_orbital_dias": 90560,
      "inclinacion_eje_grados": 122.53,
      "distancia_media": {
        "valor": 5906.4,
        "unidad": "millones de km",
        "referencia": "Sol"
      },
      "temperatura_media_k": 44,
      "atmosfera": "Tenue, de nitrógeno que se congela en parte de la órbita",
      "anillos": false,
      "lunas": 5,
      "textura": {
        "tipo": "rocoso",
        "colores": [
          "#5e4a3e",
          "#8a6f5c",
          "#c9b49a",
          "#e8dccb"
        ],
        "craters": 90,
        "escala": 3,
        "mancha": {
          "lat": 18,
          "lon": 40,
          "rx": 0.16,
          "ry": 0.12,
          "color": "#efe6da"
        }
      },
      "gravedad_ms2": 0.6158549320204797,
      "densidad_kg_m3": 1853.862480479675
    },
    {
      "id": "ceres",
      "nombre": "Ceres",
      "categoria": "planeta",
      "tipo": "Planeta enano (el mayor del cinturón de asteroides)",
      "radio_km": 469.7,
      "masa_kg": 938000000000000000000,
      "periodo_rotacion_h": 9.07,
      "periodo_orbital_dias": 1681,
      "inclinacion_eje_grados": 4,
      "distancia_media": {
        "valor": 413.7,
        "unidad": "millones de km",
        "referencia": "Sol"
      },
      "temperatura_media_k": 168,
      "atmosfera": "Casi inexistente (exosfera de vapor de agua)",
      "anillos": false,
      "lunas": 0,
      "textura": {
        "tipo": "rocoso",
        "colores": [
          "#4f4c49",
          "#6f6b66",
          "#948f88"
        ],
        "craters": 220,
        "escala": 3.5
      },
      "gravedad_ms2": 0.2837578731644354,
      "densidad_kg_m3": 2160.988961738994
    },
    {
      "id": "eris",
      "nombre": "Eris",
      "categoria": "planeta",
      "tipo": "Planeta enano (el más masivo del Sistema Solar exterior)",
      "radio_km": 1163,
      "masa_kg": 1.66e+22,
      "periodo_rotacion_h": 25.9,
      "periodo_orbital_dias": 203830,
      "inclinacion_eje_grados": null,
      "distancia_media": {
        "valor": 10120,
        "unidad": "millones de km",
        "referencia": "Sol"
      },
      "temperatura_media_k": 42,
      "atmosfera": "Posiblemente tenue y estacional",
      "anillos": false,
      "lunas": 1,
      "textura": {
        "tipo": "hielo",
        "colores": [
          "#cfcac4",
          "#e6e2dc",
          "#f4f1ec"
        ],
        "escala": 3
      },
      "gravedad_ms2": 0.8190961052633914,
      "densidad_kg_m3": 2519.3025981392384
    },
    {
      "id": "makemake",
      "nombre": "Makemake",
      "categoria": "planeta",
      "tipo": "Planeta enano (cinturón de Kuiper)",
      "radio_km": 715,
      "masa_kg": 3.1e+21,
      "periodo_rotacion_h": 22.8,
      "periodo_orbital_dias": 111850,
      "inclinacion_eje_grados": null,
      "distancia_media": {
        "valor": 6796,
        "unidad": "millones de km",
        "referencia": "Sol"
      },
      "temperatura_media_k": 32,
      "atmosfera": "Sin atmósfera apreciable",
      "anillos": false,
      "lunas": 1,
      "textura": {
        "tipo": "hielo",
        "colores": [
          "#8a5a3c",
          "#b07a54",
          "#d4a77f"
        ],
        "escala": 3
      },
      "gravedad_ms2": 0.4047024304366961,
      "densidad_kg_m3": 2024.6733158830777
    },
    {
      "id": "luna",
      "nombre": "Luna",
      "categoria": "luna",
      "padre": "tierra",
      "tipo": "Luna rocosa",
      "radio_km": 1737.4,
      "masa_kg": 7.342e+22,
      "periodo_rotacion_h": 655.7,
      "periodo_orbital_dias": 27.32,
      "distancia_media": {
        "valor": 384400,
        "unidad": "km",
        "referencia": "Tierra"
      },
      "temperatura_media_k": 250,
      "atmosfera": "Prácticamente nula",
      "anillos": false,
      "textura": {
        "tipo": "rocoso",
        "colores": [
          "#5a5a5a",
          "#8f8f8f",
          "#bdbdbd"
        ],
        "craters": 300,
        "escala": 3.5,
        "maria": true
      },
      "gravedad_ms2": 1.6233080716971033,
      "densidad_kg_m3": 3342.152936972654
    },
    {
      "id": "fobos",
      "nombre": "Fobos",
      "categoria": "luna",
      "padre": "marte",
      "tipo": "Luna irregular (asteroide capturado)",
      "radio_km": 11.3,
      "masa_kg": 10660000000000000,
      "periodo_rotacion_h": 7.66,
      "periodo_orbital_dias": 0.319,
      "distancia_media": {
        "valor": 9376,
        "unidad": "km",
        "referencia": "Marte"
      },
      "temperatura_media_k": 233,
      "atmosfera": "Nula",
      "anillos": false,
      "textura": {
        "tipo": "rocoso",
        "colores": [
          "#4d4742",
          "#6b655f",
          "#8a837b"
        ],
        "craters": 80,
        "escala": 6
      },
      "gravedad_ms2": 0.005571684548515936,
      "densidad_kg_m3": 1763.734722602796
    },
    {
      "id": "deimos",
      "nombre": "Deimos",
      "categoria": "luna",
      "padre": "marte",
      "tipo": "Luna irregular (asteroide capturado)",
      "radio_km": 6.2,
      "masa_kg": 1476000000000000,
      "periodo_rotacion_h": 30.3,
      "periodo_orbital_dias": 1.263,
      "distancia_media": {
        "valor": 23463,
        "unidad": "km",
        "referencia": "Marte"
      },
      "temperatura_media_k": 233,
      "atmosfera": "Nula",
      "anillos": false,
      "textura": {
        "tipo": "rocoso",
        "colores": [
          "#7a7268",
          "#948a7e"
        ],
        "craters": 60,
        "escala": 6
      },
      "gravedad_ms2": 0.0025626493236212276,
      "densidad_kg_m3": 1478.5045987272008
    },
    {
      "id": "io",
      "nombre": "Ío",
      "categoria": "luna",
      "padre": "jupiter",
      "tipo": "Luna volcánica",
      "radio_km": 1821.6,
      "masa_kg": 8.93e+22,
      "periodo_rotacion_h": 42.46,
      "periodo_orbital_dias": 1.769,
      "distancia_media": {
        "valor": 421700,
        "unidad": "km",
        "referencia": "Júpiter"
      },
      "temperatura_media_k": 130,
      "atmosfera": "Muy tenue, de dióxido de azufre",
      "anillos": false,
      "textura": {
        "tipo": "volcanico",
        "colores": [
          "#2b1d12",
          "#b33b1a",
          "#e07b20",
          "#f2d24a",
          "#fff3a3"
        ],
        "escala": 4,
        "volcanes": 40
      },
      "gravedad_ms2": 1.7961046035385841,
      "densidad_kg_m3": 3526.9864952316607
    },
    {
      "id": "europa",
      "nombre": "Europa",
      "categoria": "luna",
      "padre": "jupiter",
      "tipo": "Luna de hielo",
      "radio_km": 1560.8,
      "masa_kg": 4.8e+22,
      "periodo_rotacion_h": 85.2,
      "periodo_orbital_dias": 3.551,
      "distancia_media": {
        "valor": 671034,
        "unidad": "km",
        "referencia": "Júpiter"
      },
      "temperatura_media_k": 102,
      "atmosfera": "Muy tenue, de oxígeno",
      "anillos": false,
      "textura": {
        "tipo": "hielo",
        "colores": [
          "#8c5a3c",
          "#c9a57a",
          "#e9e1d2",
          "#ffffff"
        ],
        "escala": 5,
        "lineas": "#8c5a3c"
      },
      "gravedad_ms2": 1.3150217226193455,
      "densidad_kg_m3": 3013.77522854792
    },
    {
      "id": "ganimedes",
      "nombre": "Ganímedes",
      "categoria": "luna",
      "padre": "jupiter",
      "tipo": "Luna rocosa-helada (la mayor del Sistema Solar)",
      "radio_km": 2634.1,
      "masa_kg": 1.482e+23,
      "periodo_rotacion_h": 171.7,
      "periodo_orbital_dias": 7.155,
      "distancia_media": {
        "valor": 1070412,
        "unidad": "km",
        "referencia": "Júpiter"
      },
      "temperatura_media_k": 110,
      "atmosfera": "Muy tenue, de oxígeno",
      "anillos": false,
      "textura": {
        "tipo": "rocoso",
        "colores": [
          "#6f6257",
          "#8e8a84",
          "#b5ada3",
          "#c9c2b6"
        ],
        "craters": 200,
        "escala": 3.5
      },
      "gravedad_ms2": 1.4255087561426127,
      "densidad_kg_m3": 1935.8104026498347
    },
    {
      "id": "calisto",
      "nombre": "Calisto",
      "categoria": "luna",
      "padre": "jupiter",
      "tipo": "Luna helada muy craterizada",
      "radio_km": 2410.3,
      "masa_kg": 1.076e+23,
      "periodo_rotacion_h": 400.5,
      "periodo_orbital_dias": 16.69,
      "distancia_media": {
        "valor": 1882709,
        "unidad": "km",
        "referencia": "Júpiter"
      },
      "temperatura_media_k": 134,
      "atmosfera": "Muy tenue, de dióxido de carbono",
      "anillos": false,
      "textura": {
        "tipo": "rocoso",
        "colores": [
          "#3b332d",
          "#5a5048",
          "#7d7064",
          "#9a8d80"
        ],
        "craters": 350,
        "escala": 3
      },
      "gravedad_ms2": 1.236107587193615,
      "densidad_kg_m3": 1834.4689263348494
    },
    {
      "id": "titan",
      "nombre": "Titán",
      "categoria": "luna",
      "padre": "saturno",
      "tipo": "Luna con atmósfera densa",
      "radio_km": 2574.7,
      "masa_kg": 1.345e+23,
      "periodo_rotacion_h": 382.7,
      "periodo_orbital_dias": 15.945,
      "distancia_media": {
        "valor": 1221870,
        "unidad": "km",
        "referencia": "Saturno"
      },
      "temperatura_media_k": 94,
      "atmosfera": "Densa, de nitrógeno con neblina de metano",
      "anillos": false,
      "textura": {
        "tipo": "nubes",
        "colores": [
          "#7a4a22",
          "#b5692c",
          "#d18a3c",
          "#e8b06a"
        ],
        "bandas": 3,
        "halo": "#f0a050"
      },
      "gravedad_ms2": 1.354113976317942,
      "densidad_kg_m3": 1881.2814619180867
    },
    {
      "id": "encelado",
      "nombre": "Encélado",
      "categoria": "luna",
      "padre": "saturno",
      "tipo": "Luna de hielo muy reflectante",
      "radio_km": 252.1,
      "masa_kg": 108000000000000000000,
      "periodo_rotacion_h": 32.9,
      "periodo_orbital_dias": 1.37,
      "distancia_media": {
        "valor": 237948,
        "unidad": "km",
        "referencia": "Saturno"
      },
      "temperatura_media_k": 75,
      "atmosfera": "Muy tenue, de vapor de agua en los géiseres del polo sur",
      "anillos": false,
      "textura": {
        "tipo": "hielo",
        "colores": [
          "#cfe0ee",
          "#e4eef8",
          "#f8fbff"
        ],
        "escala": 4,
        "lineas": "#9fb6c8"
      },
      "gravedad_ms2": 0.11341337288789242,
      "densidad_kg_m3": 1609.2244006651376
    },
    {
      "id": "mimas",
      "nombre": "Mimas",
      "categoria": "luna",
      "padre": "saturno",
      "tipo": "Luna de hielo con un cráter enorme",
      "radio_km": 198.2,
      "masa_kg": 37500000000000000000,
      "periodo_rotacion_h": 22.6,
      "periodo_orbital_dias": 0.942,
      "distancia_media": {
        "valor": 185540,
        "unidad": "km",
        "referencia": "Saturno"
      },
      "temperatura_media_k": 64,
      "atmosfera": "Nula",
      "anillos": false,
      "textura": {
        "tipo": "rocoso",
        "colores": [
          "#8a8a8c",
          "#b0b0b2",
          "#d0d0d2"
        ],
        "craters": 200,
        "escala": 3.5
      },
      "gravedad_ms2": 0.06371037623169576,
      "densidad_kg_m3": 1149.824896595443
    },
    {
      "id": "tetis",
      "nombre": "Tetis",
      "categoria": "luna",
      "padre": "saturno",
      "tipo": "Luna de hielo muy reflectante",
      "radio_km": 531.1,
      "masa_kg": 617000000000000000000,
      "periodo_rotacion_h": 45.3,
      "periodo_orbital_dias": 1.888,
      "distancia_media": {
        "valor": 294619,
        "unidad": "km",
        "referencia": "Saturno"
      },
      "temperatura_media_k": 86,
      "atmosfera": "Nula",
      "anillos": false,
      "textura": {
        "tipo": "hielo",
        "colores": [
          "#b8b5b0",
          "#d6d3ce",
          "#ecebe8"
        ],
        "craters": 120,
        "escala": 3.5
      },
      "gravedad_ms2": 0.14598853939811013,
      "densidad_kg_m3": 983.2583664642601
    },
    {
      "id": "dione",
      "nombre": "Dione",
      "categoria": "luna",
      "padre": "saturno",
      "tipo": "Luna de hielo con vetas claras",
      "radio_km": 561.4,
      "masa_kg": 1.095e+21,
      "periodo_rotacion_h": 65.7,
      "periodo_orbital_dias": 2.737,
      "distancia_media": {
        "valor": 377396,
        "unidad": "km",
        "referencia": "Saturno"
      },
      "temperatura_media_k": 87,
      "atmosfera": "Muy tenue, de oxígeno",
      "anillos": false,
      "textura": {
        "tipo": "hielo",
        "colores": [
          "#9c9a96",
          "#c4c2be",
          "#e0dfdc"
        ],
        "craters": 100,
        "escala": 3.5,
        "lineas": "#8f8d89"
      },
      "gravedad_ms2": 0.23187584248194212,
      "densidad_kg_m3": 1477.43466614667
    },
    {
      "id": "rea",
      "nombre": "Rea",
      "categoria": "luna",
      "padre": "saturno",
      "tipo": "Luna de hielo craterizada",
      "radio_km": 763.8,
      "masa_kg": 2.306e+21,
      "periodo_rotacion_h": 108.4,
      "periodo_orbital_dias": 4.518,
      "distancia_media": {
        "valor": 527108,
        "unidad": "km",
        "referencia": "Saturno"
      },
      "temperatura_media_k": 76,
      "atmosfera": "Muy tenue, de oxígeno y dióxido de carbono",
      "anillos": false,
      "textura": {
        "tipo": "rocoso",
        "colores": [
          "#8f8d89",
          "#b5b3af",
          "#d2d0cc"
        ],
        "craters": 180,
        "escala": 3.5
      },
      "gravedad_ms2": 0.26380692834116376,
      "densidad_kg_m3": 1235.4686553565323
    },
    {
      "id": "japeto",
      "nombre": "Jápeto",
      "categoria": "luna",
      "padre": "saturno",
      "tipo": "Luna de dos tonos: un hemisferio oscuro y otro claro",
      "radio_km": 734.5,
      "masa_kg": 1.806e+21,
      "periodo_rotacion_h": 1903.7,
      "periodo_orbital_dias": 79.32,
      "distancia_media": {
        "valor": 3560820,
        "unidad": "km",
        "referencia": "Saturno"
      },
      "temperatura_media_k": 110,
      "atmosfera": "Nula",
      "anillos": false,
      "textura": {
        "tipo": "rocoso",
        "colores": [
          "#c8c2b8",
          "#ddd8cf",
          "#efebe4"
        ],
        "craters": 140,
        "escala": 3,
        "dicotomia": "#2e251d"
      },
      "gravedad_ms2": 0.2234191257395291,
      "densidad_kg_m3": 1088.062233600364
    },
    {
      "id": "miranda",
      "nombre": "Miranda",
      "categoria": "luna",
      "padre": "urano",
      "tipo": "Luna de hielo con terrenos fracturados",
      "radio_km": 235.8,
      "masa_kg": 65900000000000000000,
      "periodo_rotacion_h": 33.9,
      "periodo_orbital_dias": 1.413,
      "distancia_media": {
        "valor": 129390,
        "unidad": "km",
        "referencia": "Urano"
      },
      "temperatura_media_k": 59,
      "atmosfera": "Nula",
      "anillos": false,
      "textura": {
        "tipo": "hielo",
        "colores": [
          "#7c7a78",
          "#9c9a97",
          "#bdbbb7"
        ],
        "craters": 100,
        "escala": 3.5,
        "lineas": "#6a6866"
      },
      "gravedad_ms2": 0.07910137183003954,
      "densidad_kg_m3": 1199.9562248798077
    },
    {
      "id": "ariel",
      "nombre": "Ariel",
      "categoria": "luna",
      "padre": "urano",
      "tipo": "Luna de hielo y roca",
      "radio_km": 578.9,
      "masa_kg": 1.251e+21,
      "periodo_rotacion_h": 60.5,
      "periodo_orbital_dias": 2.52,
      "distancia_media": {
        "valor": 190900,
        "unidad": "km",
        "referencia": "Urano"
      },
      "temperatura_media_k": 60,
      "atmosfera": "Nula",
      "anillos": false,
      "textura": {
        "tipo": "hielo",
        "colores": [
          "#8c8a87",
          "#b0aeab",
          "#d0cecb"
        ],
        "craters": 120,
        "escala": 3.5,
        "lineas": "#757370"
      },
      "gravedad_ms2": 0.24913595727399918,
      "densidad_kg_m3": 1539.4232863059215
    },
    {
      "id": "umbriel",
      "nombre": "Umbriel",
      "categoria": "luna",
      "padre": "urano",
      "tipo": "Luna oscura de hielo y roca",
      "radio_km": 584.7,
      "masa_kg": 1.275e+21,
      "periodo_rotacion_h": 99.5,
      "periodo_orbital_dias": 4.144,
      "distancia_media": {
        "valor": 266000,
        "unidad": "km",
        "referencia": "Urano"
      },
      "temperatura_media_k": 61,
      "atmosfera": "Nula",
      "anillos": false,
      "textura": {
        "tipo": "rocoso",
        "colores": [
          "#3f3d3b",
          "#5a5856",
          "#7a7875"
        ],
        "craters": 160,
        "escala": 3
      },
      "gravedad_ms2": 0.24890303912765072,
      "densidad_kg_m3": 1522.727860862584
    },
    {
      "id": "titania",
      "nombre": "Titania",
      "categoria": "luna",
      "padre": "urano",
      "tipo": "Luna de hielo y roca (la mayor de Urano)",
      "radio_km": 788.4,
      "masa_kg": 3.4e+21,
      "periodo_rotacion_h": 208.9,
      "periodo_orbital_dias": 8.706,
      "distancia_media": {
        "valor": 436300,
        "unidad": "km",
        "referencia": "Urano"
      },
      "temperatura_media_k": 60,
      "atmosfera": "Nula",
      "anillos": false,
      "textura": {
        "tipo": "hielo",
        "colores": [
          "#6f6b66",
          "#8f8b86",
          "#b0aca7"
        ],
        "craters": 140,
        "escala": 3.5,
        "lineas": "#5f5b56"
      },
      "gravedad_ms2": 0.3650664209938064,
      "densidad_kg_m3": 1656.3437028067976
    },
    {
      "id": "oberon",
      "nombre": "Oberón",
      "categoria": "luna",
      "padre": "urano",
      "tipo": "Luna de hielo y roca, muy craterizada",
      "radio_km": 761.4,
      "masa_kg": 3.076e+21,
      "periodo_rotacion_h": 323,
      "periodo_orbital_dias": 13.46,
      "distancia_media": {
        "valor": 583500,
        "unidad": "km",
        "referencia": "Urano"
      },
      "temperatura_media_k": 61,
      "atmosfera": "Nula",
      "anillos": false,
      "textura": {
        "tipo": "rocoso",
        "colores": [
          "#5c5651",
          "#7d7770",
          "#9d9790"
        ],
        "craters": 200,
        "escala": 3
      },
      "gravedad_ms2": 0.35411700992648365,
      "densidad_kg_m3": 1663.6390444128967
    },
    {
      "id": "triton",
      "nombre": "Tritón",
      "categoria": "luna",
      "padre": "neptuno",
      "tipo": "Luna helada (órbita retrógrada)",
      "radio_km": 1353.4,
      "masa_kg": 2.139e+22,
      "periodo_rotacion_h": -141,
      "periodo_orbital_dias": 5.877,
      "distancia_media": {
        "valor": 354759,
        "unidad": "km",
        "referencia": "Neptuno"
      },
      "temperatura_media_k": 38,
      "atmosfera": "Tenue, de nitrógeno",
      "anillos": false,
      "textura": {
        "tipo": "hielo",
        "colores": [
          "#b07f78",
          "#d8b9b0",
          "#efe2dc",
          "#f5f0ec"
        ],
        "escala": 4,
        "craters": 40
      },
      "gravedad_ms2": 0.7793717191119229,
      "densidad_kg_m3": 2059.888242971553
    },
    {
      "id": "caronte",
      "nombre": "Caronte",
      "categoria": "luna",
      "padre": "pluton",
      "tipo": "Luna de hielo, casi tan grande como su planeta enano",
      "radio_km": 606,
      "masa_kg": 1.586e+21,
      "periodo_rotacion_h": -153.3,
      "periodo_orbital_dias": 6.387,
      "distancia_media": {
        "valor": 19591,
        "unidad": "km",
        "referencia": "Plutón"
      },
      "temperatura_media_k": 53,
      "atmosfera": "Nula",
      "anillos": false,
      "textura": {
        "tipo": "rocoso",
        "colores": [
          "#6e6a66",
          "#9a9692",
          "#c4c0bb"
        ],
        "craters": 90,
        "escala": 3,
        "casquetes": "#8c4b3a"
      },
      "gravedad_ms2": 0.28823328867540216,
      "densidad_kg_m3": 1701.3618926231943
    },
    {
      "id": "sol",
      "nombre": "Sol",
      "categoria": "sol",
      "tipo": "Estrella de secuencia principal (G2V)",
      "radio_solar": 1,
      "masa_solar": 1,
      "temperatura_superficial_k": 5772,
      "tipo_espectral": "G2V",
      "distancia": {
        "valor": 1,
        "unidad": "UA",
        "referencia": "Tierra"
      },
      "edad_aprox_mil_millones_anios": 4.6,
      "incertidumbre_radio": "baja",
      "textura": {
        "tipo": "estrella",
        "granulos": 10,
        "escala": 5,
        "color": "#ffdf6e"
      },
      "radio_km": 695700,
      "masa_kg": 1.989e+30,
      "gravedad_ms2": null,
      "densidad_kg_m3": null
    },
    {
      "id": "sirio",
      "nombre": "Sirio A",
      "categoria": "sol",
      "tipo": "Estrella blanca de secuencia principal",
      "radio_solar": 1.711,
      "masa_solar": 2.02,
      "temperatura_superficial_k": 9940,
      "tipo_espectral": "A1V",
      "distancia": {
        "valor": 8.6,
        "unidad": "años luz",
        "referencia": "Sol"
      },
      "edad_aprox_mil_millones_anios": 0.24,
      "incertidumbre_radio": "baja",
      "textura": {
        "tipo": "estrella",
        "granulos": 6,
        "escala": 4,
        "color": "#e9f0ff"
      },
      "constelacion": "Can Mayor",
      "radio_km": 1190343,
      "masa_kg": 4.01778e+30,
      "gravedad_ms2": null,
      "densidad_kg_m3": null
    },
    {
      "id": "vega",
      "nombre": "Vega",
      "categoria": "sol",
      "tipo": "Estrella blanca de secuencia principal",
      "radio_solar": 2.36,
      "masa_solar": 2.14,
      "temperatura_superficial_k": 9602,
      "tipo_espectral": "A0V",
      "distancia": {
        "valor": 25,
        "unidad": "años luz",
        "referencia": "Sol"
      },
      "edad_aprox_mil_millones_anios": 0.455,
      "incertidumbre_radio": "media",
      "textura": {
        "tipo": "estrella",
        "granulos": 6,
        "escala": 4,
        "color": "#c9d6ff"
      },
      "constelacion": "Lira",
      "radio_km": 1641852,
      "masa_kg": 4.25646e+30,
      "gravedad_ms2": null,
      "densidad_kg_m3": null
    },
    {
      "id": "polaris",
      "nombre": "Polaris",
      "categoria": "sol",
      "tipo": "Supergigante amarilla (cefeida)",
      "radio_solar": 37.5,
      "masa_solar": 5.4,
      "temperatura_superficial_k": 6015,
      "tipo_espectral": "F7Ib",
      "distancia": {
        "valor": 430,
        "unidad": "años luz",
        "referencia": "Sol"
      },
      "edad_aprox_mil_millones_anios": 0.07,
      "incertidumbre_radio": "alta",
      "textura": {
        "tipo": "estrella",
        "granulos": 8,
        "escala": 4,
        "color": "#fff3b8"
      },
      "constelacion": "Osa Menor",
      "radio_km": 26088750,
      "masa_kg": 1.07406e+31,
      "gravedad_ms2": null,
      "densidad_kg_m3": null
    },
    {
      "id": "betelgeuse",
      "nombre": "Betelgeuse",
      "categoria": "sol",
      "tipo": "Supergigante roja variable",
      "radio_solar": 764,
      "masa_solar": 16.5,
      "temperatura_superficial_k": 3590,
      "tipo_espectral": "M1-2 Ia-Iab",
      "distancia": {
        "valor": 548,
        "unidad": "años luz",
        "referencia": "Sol"
      },
      "edad_aprox_mil_millones_anios": 0.009,
      "incertidumbre_radio": "alta",
      "textura": {
        "tipo": "estrella",
        "granulos": 3,
        "escala": 2.5,
        "color": "#ff5a36"
      },
      "constelacion": "Orión",
      "radio_km": 531514800,
      "masa_kg": 3.28185e+31,
      "gravedad_ms2": null,
      "densidad_kg_m3": null
    },
    {
      "id": "antares",
      "nombre": "Antares",
      "categoria": "sol",
      "tipo": "Supergigante roja",
      "radio_solar": 680,
      "masa_solar": 12,
      "temperatura_superficial_k": 3570,
      "tipo_espectral": "M1.5 Iab-Ib",
      "distancia": {
        "valor": 550,
        "unidad": "años luz",
        "referencia": "Sol"
      },
      "edad_aprox_mil_millones_anios": 0.012,
      "incertidumbre_radio": "alta",
      "textura": {
        "tipo": "estrella",
        "granulos": 3,
        "escala": 2.5,
        "color": "#ff3a28"
      },
      "constelacion": "Escorpio",
      "signo": "Escorpio",
      "radio_km": 473076000,
      "masa_kg": 2.3868e+31,
      "gravedad_ms2": null,
      "densidad_kg_m3": null
    },
    {
      "id": "aldebaran",
      "nombre": "Aldebarán",
      "categoria": "sol",
      "constelacion": "Tauro",
      "signo": "Tauro",
      "tipo": "Gigante naranja",
      "radio_solar": 44.1,
      "masa_solar": 1.16,
      "temperatura_superficial_k": 3910,
      "tipo_espectral": "K5III",
      "distancia": {
        "valor": 65,
        "unidad": "años luz",
        "referencia": "Sol"
      },
      "edad_aprox_mil_millones_anios": null,
      "incertidumbre_radio": "media",
      "textura": {
        "tipo": "estrella",
        "color": "#ff8c3a",
        "granulos": 3,
        "escala": 2.8
      },
      "radio_km": 30680370,
      "masa_kg": 2.3072399999999998e+30,
      "gravedad_ms2": null,
      "densidad_kg_m3": null
    },
    {
      "id": "hamal",
      "nombre": "Hamal",
      "categoria": "sol",
      "constelacion": "Aries",
      "signo": "Aries",
      "tipo": "Gigante naranja",
      "radio_solar": 14.9,
      "masa_solar": 1.5,
      "temperatura_superficial_k": 4480,
      "tipo_espectral": "K2III",
      "distancia": {
        "valor": 66,
        "unidad": "años luz",
        "referencia": "Sol"
      },
      "edad_aprox_mil_millones_anios": null,
      "incertidumbre_radio": "media",
      "textura": {
        "tipo": "estrella",
        "color": "#ffa955",
        "granulos": 4,
        "escala": 3.2
      },
      "radio_km": 10365930,
      "masa_kg": 2.9835e+30,
      "gravedad_ms2": null,
      "densidad_kg_m3": null
    },
    {
      "id": "polux",
      "nombre": "Pólux",
      "categoria": "sol",
      "constelacion": "Géminis",
      "signo": "Géminis",
      "tipo": "Gigante naranja",
      "radio_solar": 9.06,
      "masa_solar": 1.91,
      "temperatura_superficial_k": 4586,
      "tipo_espectral": "K0III",
      "distancia": {
        "valor": 34,
        "unidad": "años luz",
        "referencia": "Sol"
      },
      "edad_aprox_mil_millones_anios": 0.724,
      "incertidumbre_radio": "baja",
      "textura": {
        "tipo": "estrella",
        "color": "#ffc46e",
        "granulos": 4,
        "escala": 3.4
      },
      "radio_km": 6303042,
      "masa_kg": 3.7989899999999997e+30,
      "gravedad_ms2": null,
      "densidad_kg_m3": null
    },
    {
      "id": "regulus",
      "nombre": "Regulus",
      "categoria": "sol",
      "constelacion": "Leo",
      "signo": "Leo",
      "tipo": "Estrella azul-blanca de secuencia principal",
      "radio_solar": 3.09,
      "masa_solar": 3.8,
      "temperatura_superficial_k": 12460,
      "tipo_espectral": "B8IVn",
      "distancia": {
        "valor": 79,
        "unidad": "años luz",
        "referencia": "Sol"
      },
      "edad_aprox_mil_millones_anios": null,
      "incertidumbre_radio": "media",
      "textura": {
        "tipo": "estrella",
        "color": "#bfe0ff",
        "granulos": 6,
        "escala": 4
      },
      "radio_km": 2149713,
      "masa_kg": 7.558199999999999e+30,
      "gravedad_ms2": null,
      "densidad_kg_m3": null
    },
    {
      "id": "spica",
      "nombre": "Spica",
      "categoria": "sol",
      "constelacion": "Virgo",
      "signo": "Virgo",
      "tipo": "Gigante azul (sistema binario)",
      "radio_solar": 7.47,
      "masa_solar": 11.4,
      "temperatura_superficial_k": 25300,
      "tipo_espectral": "B1III-IV",
      "distancia": {
        "valor": 250,
        "unidad": "años luz",
        "referencia": "Sol"
      },
      "edad_aprox_mil_millones_anios": 0.0125,
      "incertidumbre_radio": "media",
      "textura": {
        "tipo": "estrella",
        "color": "#6f9bff",
        "granulos": 5,
        "escala": 3.6
      },
      "radio_km": 5196879,
      "masa_kg": 2.26746e+31,
      "gravedad_ms2": null,
      "densidad_kg_m3": null
    },
    {
      "id": "rigel",
      "nombre": "Rigel",
      "categoria": "sol",
      "constelacion": "Orión",
      "tipo": "Supergigante azul",
      "radio_solar": 78.9,
      "masa_solar": 21,
      "temperatura_superficial_k": 12100,
      "tipo_espectral": "B8Ia",
      "distancia": {
        "valor": 860,
        "unidad": "años luz",
        "referencia": "Sol"
      },
      "edad_aprox_mil_millones_anios": 0.008,
      "incertidumbre_radio": "media",
      "textura": {
        "tipo": "estrella",
        "color": "#93b2ff",
        "granulos": 4,
        "escala": 3
      },
      "radio_km": 54890730,
      "masa_kg": 4.1769e+31,
      "gravedad_ms2": null,
      "densidad_kg_m3": null
    },
    {
      "id": "capella",
      "nombre": "Capella Aa",
      "categoria": "sol",
      "constelacion": "Auriga",
      "tipo": "Gigante amarilla (sistema múltiple)",
      "radio_solar": 11.98,
      "masa_solar": 2.57,
      "temperatura_superficial_k": 4970,
      "tipo_espectral": "G8III",
      "distancia": {
        "valor": 43,
        "unidad": "años luz",
        "referencia": "Sol"
      },
      "edad_aprox_mil_millones_anios": 0.6,
      "incertidumbre_radio": "media",
      "textura": {
        "tipo": "estrella",
        "color": "#ffd23f",
        "granulos": 4,
        "escala": 3.4
      },
      "radio_km": 8334486,
      "masa_kg": 5.11173e+30,
      "gravedad_ms2": null,
      "densidad_kg_m3": null
    },
    {
      "id": "arcturus",
      "nombre": "Arcturus",
      "categoria": "sol",
      "constelacion": "Boyero",
      "tipo": "Gigante naranja",
      "radio_solar": 25.4,
      "masa_solar": 1.08,
      "temperatura_superficial_k": 4286,
      "tipo_espectral": "K1.5III",
      "distancia": {
        "valor": 36.7,
        "unidad": "años luz",
        "referencia": "Sol"
      },
      "edad_aprox_mil_millones_anios": 7.1,
      "incertidumbre_radio": "baja",
      "textura": {
        "tipo": "estrella",
        "color": "#ff9a2e",
        "granulos": 3,
        "escala": 3
      },
      "radio_km": 17670780,
      "masa_kg": 2.14812e+30,
      "gravedad_ms2": null,
      "densidad_kg_m3": null
    },
    {
      "id": "procyon",
      "nombre": "Procyon A",
      "categoria": "sol",
      "constelacion": "Can Menor",
      "tipo": "Estrella blanco-amarilla de secuencia principal",
      "radio_solar": 2.05,
      "masa_solar": 1.5,
      "temperatura_superficial_k": 6530,
      "tipo_espectral": "F5IV-V",
      "distancia": {
        "valor": 11.5,
        "unidad": "años luz",
        "referencia": "Sol"
      },
      "edad_aprox_mil_millones_anios": 2.7,
      "incertidumbre_radio": "baja",
      "textura": {
        "tipo": "estrella",
        "color": "#fff7d6",
        "granulos": 6,
        "escala": 4
      },
      "radio_km": 1426185,
      "masa_kg": 2.9835e+30,
      "gravedad_ms2": null,
      "densidad_kg_m3": null
    },
    {
      "id": "altair",
      "nombre": "Altair",
      "categoria": "sol",
      "constelacion": "Águila",
      "tipo": "Estrella blanca de secuencia principal",
      "radio_solar": 1.79,
      "masa_solar": 1.79,
      "temperatura_superficial_k": 7550,
      "tipo_espectral": "A7V",
      "distancia": {
        "valor": 16.7,
        "unidad": "años luz",
        "referencia": "Sol"
      },
      "edad_aprox_mil_millones_anios": null,
      "incertidumbre_radio": "media",
      "textura": {
        "tipo": "estrella",
        "color": "#fffaf0",
        "granulos": 6,
        "escala": 4
      },
      "radio_km": 1245303,
      "masa_kg": 3.56031e+30,
      "gravedad_ms2": null,
      "densidad_kg_m3": null
    },
    {
      "id": "deneb",
      "nombre": "Deneb",
      "categoria": "sol",
      "constelacion": "Cisne",
      "tipo": "Supergigante blanca",
      "radio_solar": 203,
      "masa_solar": 19,
      "temperatura_superficial_k": 8525,
      "tipo_espectral": "A2Ia",
      "distancia": {
        "valor": 2600,
        "unidad": "años luz",
        "referencia": "Sol"
      },
      "edad_aprox_mil_millones_anios": null,
      "incertidumbre_radio": "alta",
      "textura": {
        "tipo": "estrella",
        "color": "#d4e4ff",
        "granulos": 3,
        "escala": 2.6
      },
      "radio_km": 141227100,
      "masa_kg": 3.7791e+31,
      "gravedad_ms2": null,
      "densidad_kg_m3": null
    },
    {
      "id": "fomalhaut",
      "nombre": "Fomalhaut A",
      "categoria": "sol",
      "constelacion": "Pez Austral",
      "tipo": "Estrella blanca de secuencia principal",
      "radio_solar": 1.84,
      "masa_solar": 1.92,
      "temperatura_superficial_k": 8590,
      "tipo_espectral": "A3V",
      "distancia": {
        "valor": 25,
        "unidad": "años luz",
        "referencia": "Sol"
      },
      "edad_aprox_mil_millones_anios": 0.44,
      "incertidumbre_radio": "baja",
      "textura": {
        "tipo": "estrella",
        "color": "#e4ecff",
        "granulos": 6,
        "escala": 4
      },
      "radio_km": 1280088,
      "masa_kg": 3.81888e+30,
      "gravedad_ms2": null,
      "densidad_kg_m3": null
    },
    {
      "id": "proxima",
      "nombre": "Próxima Centauri",
      "categoria": "sol",
      "constelacion": "Centauro",
      "tipo": "Enana roja",
      "radio_solar": 0.154,
      "masa_solar": 0.122,
      "temperatura_superficial_k": 3042,
      "tipo_espectral": "M5.5Ve",
      "distancia": {
        "valor": 4.2,
        "unidad": "años luz",
        "referencia": "Sol"
      },
      "edad_aprox_mil_millones_anios": 4.85,
      "incertidumbre_radio": "media",
      "textura": {
        "tipo": "estrella",
        "color": "#e8422f",
        "granulos": 8,
        "escala": 4.5
      },
      "radio_km": 107138,
      "masa_kg": 2.4265799999999998e+29,
      "gravedad_ms2": null,
      "densidad_kg_m3": null
    }
  ]
};
