-- Cuándo se avisó de cada solicitud de exclusión (bin/solicitudes.php --solo-nuevas), para no anunciarla dos veces: lo
-- mismo que la 015 hizo con las solicitudes de datos. Las que ya esperan quedan sin avisar a propósito: nadie se enteró.
ALTER TABLE exclusion ADD COLUMN avisada_en TIMESTAMP;
