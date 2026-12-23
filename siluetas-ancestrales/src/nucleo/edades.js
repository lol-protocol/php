// Etapas de la vida: los límites de edad que comparten el catálogo, las poses y los rótulos.

export const INFANCIA_MAX = 12, VEJEZ_MIN = 65;

/** 'infantil' hasta los 12 años, 'mayor' desde los 65 y 'adulta' entre las dos. */
export const etapaDeEdad = (edad) => (edad <= INFANCIA_MAX ? 'infantil' : edad >= VEJEZ_MIN ? 'mayor' : 'adulta');
