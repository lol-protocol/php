<?php
/* Defines $etiquetas: the words of the closed lists of an exclusion (clave => texto), for the panel and the public form.
   ExclusionEtiquetasTest checks that each list has exactly the keys of ExclusionRepository's. */
$etiquetas = [
    'solicitantes' => ['persona' => 'La propia persona', 'familiar_fallecido' => 'Un familiar o heredero (la persona falleció)', 'apoderado' => 'Un apoderado'],
    'motivos' => ['privacidad_personal' => 'Privacidad personal', 'seguridad' => 'Seguridad', 'asociacion_con_familiar' => 'Asociación con un familiar', 'otro' => 'Otro'],
    'razones' => ['sin_prueba_suficiente' => 'Sin prueba suficiente', 'no_corresponde' => 'No corresponde', 'duplicada' => 'Duplicada', 'otra' => 'Otra'],
    'hechos' => ['solicitada' => 'Solicitada', 'verificada' => 'Verificada', 'rechazada' => 'Rechazada', 'revocada' => 'Revocada'],
];
