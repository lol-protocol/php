const svg = requireElement('.prism-svg');

const SPECTRUM = ['#ff5e5e', '#ffa94d', '#ffe066', '#69db7c', '#4dabf7', '#b197fc'];

// Del rojo, que se desvía menos, al violeta: cada color cruza el prisma y sale por su propio punto de la cara derecha.
SPECTRUM.forEach((color, i) => {
    const exitY = 112 + i * 6;
    const exitX = 200 + (exitY - 45) / 2; // sobre la cara, que baja dos unidades por cada una que avanza
    const ray = createSVGElement('path', {
        class: 'light-ray refracted', pathLength: 1, d: `M160,125 L${exitX},${exitY} L400,${125 + i * 18}`
    });
    ray.style.stroke = color;
    svg.appendChild(ray);
});

const toggle = new AnimationToggle('.light-ray');
