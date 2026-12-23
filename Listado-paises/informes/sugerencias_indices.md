# Sugerencias de índices desde los datos

> Generado por `generar_tabla.py` (`listado/sugerencias/`). No editar a mano. Para cada índice, una regresión lineal sobre los datos con los puntajes actuales como objetivo. Se listan los países cuyo puntaje se aparta 1,5 puntos o más de lo que predicen sus datos: no son errores, son los casos que conviene revisar. Un dato faltante cuenta como la media de los demás países; los países a los que les falta más de 1 dato del modelo quedan fuera.

## IG

194 países (14 sin datos suficientes). R² = 0.53. Modelo: IG ≈ -1.83 − 0.02 × ln(1 + emigrantes %) + 6.36 × IDH − 0.65 × internet / 100.

| País | IG actual | Sugerido | Emigrantes (%) | IDH | Internet (%) | Alfabetización (%) | Libertad | CPI | Comentario |
|---|---|---|---|---|---|---|---|---|---|
| Portugal | 5 | 3.2 | 17.3 | 0.890 | 88 | 94 | libre | 57 | Torre do Tombo y registros parroquiales muy completos; vínculo con la diáspora de Brasil; portugués; RGPD |
| Brunéi | 1 | 2.8 | 10.1 | 0.837 | 96 | 96 | no libre | 60 | Monarquía absoluta con código penal islámico desde 2019; registro civil centralizado y sin acceso abierto en línea (nacimientos desde 1932); mercado muy pequeño |
| Sudáfrica | 4 | 2.3 | 1.6 | 0.741 | 78 | 91 | libre | 41 | Diáspora europea y británica; archivos y registros accesibles; inglés; apagones y crimen; ley de datos (POPIA) |
| Italia | 5 | 3.4 | 5.0 | 0.915 | 89 | 99 | libre | 54 | Portal Antenati con registros civiles digitalizados; diáspora gigantesca en América; italiano; burocracia lenta |
| Cuba | 4 | 2.5 | 17.1 | 0.762 | 70 | 98 | no libre | 41 | Embargo de EE. UU.; control estatal de internet y de medios; pagos casi imposibles; registros coloniales valiosos pero de acceso restringido |
| Canadá | 5 | 3.5 | 3.4 | 0.939 | 94 | — | libre | 75 | Registros civiles y de inmigración muy buenos; inglés y francés; leyes de privacidad fuertes (PIPEDA) |
| Estados Unidos | 5 | 3.5 | 0.9 | 0.938 | 95 | — | libre | 65 | Mayor mercado y diáspora; registros censales y de inmigración accesibles; inglés; privacidad regulada por estado |
| Turkmenistán | 1 | 2.5 | 4.9 | 0.764 | — | 100 | no libre | 17 | Régimen autoritario; internet muy restringido; sin registros accesibles; turcomano y ruso |
| Irlanda | 5 | 3.5 | 13.6 | 0.949 | 97 | — | libre | 77 | Gran diáspora irlandesa; censos de 1901 y 1911 y registros civiles históricos gratuitos en línea; inglés; sede europea de muchas tecnológicas y de su autoridad de datos |

## IO

176 países (32 sin datos suficientes). R² = 0.81. Modelo: IO ≈ 0.09 + 0.34 × libertad (0–2) + 2.48 × CPI / 100 + 1.00 × EIU / 100 − 0.24 × internet / 100 + 1.54 × IDH.

Ningún país se aparta tanto.

## IL

191 países (17 sin datos suficientes). R² = 0.84. Modelo: IL ≈ -1.76 + 1.16 × alfabetización / 100 − 0.47 × internet / 100 + 5.96 × IDH.

Ningún país se aparta tanto.
