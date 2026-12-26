# Sugerencias de índices desde los datos

> Generado por `generar_tabla.py` (`listado/sugerencias/`). No editar a mano. Para cada índice, una regresión lineal sobre los datos con los puntajes actuales como objetivo. Se listan los países cuyo puntaje se aparta 1,5 puntos o más de lo que predicen sus datos: no son errores, son los casos que conviene revisar. Un dato faltante cuenta como la media de los demás países; los países a los que les falta más de 1 dato del modelo quedan fuera.

## IG

194 países (14 sin datos suficientes). R² = 0.53. Modelo: IG ≈ -1.91 − 0.03 × ln(1 + emigrantes %) + 6.32 × IDH − 0.58 × internet / 100.

| País | IG actual | Sugerido | Emigrantes (%) | IDH | Internet (%) | Alfabetización (%) | Libertad | CPI | Democracia (EIU) | Comentario |
|---|---|---|---|---|---|---|---|---|---|---|
| Portugal | 5 | 3.1 | 17.3 | 0.892 | 88 | 94 | libre | 57 | 79.0 | Torre do Tombo y registros parroquiales muy completos; vínculo con la diáspora de Brasil; portugués; RGPD |
| Sudáfrica | 4 | 2.2 | 1.6 | 0.727 | 78 | 91 | libre | 41 | 70.5 | Diáspora europea y británica; archivos y registros accesibles; inglés; apagones y crimen; ley de datos (POPIA) |
| Italia | 5 | 3.3 | 5.0 | 0.921 | 89 | 99 | libre | 54 | 77.4 | Portal Antenati con registros civiles digitalizados; diáspora gigantesca en América; italiano; burocracia lenta |
| Cuba | 4 | 2.4 | 17.1 | 0.761 | 70 | 98 | no libre | 41 | 28.4 | Embargo de EE. UU.; control estatal de internet y de medios; pagos casi imposibles; registros coloniales valiosos pero de acceso restringido |
| Canadá | 5 | 3.4 | 3.4 | 0.938 | 94 | — | libre | 75 | 92.4 | Registros civiles y de inmigración muy buenos; inglés y francés; leyes de privacidad fuertes (PIPEDA) |
| Estados Unidos | 5 | 3.5 | 0.9 | 0.940 | 95 | — | libre | 65 | 79.2 | Mayor mercado y diáspora; registros censales y de inmigración accesibles; inglés; privacidad regulada por estado |
| Reino Unido | 5 | 3.5 | 6.9 | 0.948 | 96 | — | libre | 71 | 85.4 | Registros civiles y censales muy completos; diáspora mundial; inglés; RGPD del Reino Unido |
| Maldivas | 1 | 2.5 | 0.5 | 0.780 | 85 | 98 | parcial | 38 | — | Pequeño y dependiente del turismo; islam como religión oficial con restricciones a la libertad religiosa |
| Irlanda | 5 | 3.5 | 13.6 | 0.956 | 97 | — | libre | 77 | 90.5 | Gran diáspora irlandesa; censos de 1901 y 1911 y registros civiles históricos gratuitos en línea; inglés; sede europea de muchas tecnológicas y de su autoridad de datos |

## IO

176 países (32 sin datos suficientes). R² = 0.81. Modelo: IO ≈ 0.07 + 0.34 × libertad (0–2) + 2.46 × CPI / 100 + 1.02 × EIU / 100 − 0.23 × internet / 100 + 1.54 × IDH.

Ningún país se aparta tanto.

## IL

191 países (17 sin datos suficientes). R² = 0.83. Modelo: IL ≈ -1.80 + 1.16 × alfabetización / 100 − 0.40 × internet / 100 + 5.86 × IDH.

Ningún país se aparta tanto.
