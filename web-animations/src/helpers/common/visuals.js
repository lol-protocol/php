// Paleta de colores compartida, generadores de transform CSS y helpers de azar para efectos (posición,
// delay y duración al azar, coordenadas polares).

// Utilidades para manejo de colores
const Colors = {
    RED: { main: '#ff6b6b', accent: '#ee5a6f' },
    TEAL: { main: '#4ecdc4', accent: '#44a0a0' },
    YELLOW: { main: '#ffd93d', dark: '#f8b500' },
    GREEN: { main: '#6bcf7f', dark: '#00aa88' },
    PURPLE: { main: '#c44569', dark: '#667eea' }
};

// Helpers para posicionamiento y transformaciones
// @deprecated desde 2026-12-25: ninguna animación lo usa; se conserva como referencia
const Transform = {
    rotate: (angle) => `rotate(${angle}deg)`,
    scale: (factor) => `scale(${factor})`,
    translate: (x, y) => `translate(${x}px, ${y}px)`,
    rotateX: (angle) => `rotateX(${angle}deg)`,
    rotateY: (angle) => `rotateY(${angle}deg)`,
    rotateZ: (angle) => `rotateZ(${angle}deg)`,
    skew: (x, y) => `skew(${x}deg, ${y}deg)`,
    matrix3d: (...values) => `matrix3d(${values.join(',')})`,
    perspective: (value) => `perspective(${value}px)`
};

// Helpers para crear efectos comunes
const Effects = {
    // @deprecated desde 2026-12-25: ninguna animación lo usa; se conserva como referencia
    randomPosition: (maxX, maxY) => ({
        x: Math.random() * maxX,
        y: Math.random() * maxY
    }),
    randomDelay: (min = 0, max = 1) => Math.random() * (max - min) + min,
    randomDuration: (min = 1, max = 3) => Math.random() * (max - min) + min,
    polarToCartesian: (radius, angle) => ({
        x: Math.cos(angle) * radius,
        y: Math.sin(angle) * radius
    })
};
