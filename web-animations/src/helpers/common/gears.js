// Engranajes SVG que encajan (T y AB): el dibujo de una rueda dentada y un tren de ruedas en el que cada una mueve
// a la siguiente, en sentido contrario y más rápido cuantos menos dientes tiene.

const Gears = {
    // Contorno de una rueda centrada en 0,0. toothSize es el módulo: radio = dientes × toothSize / 2.
    createPath: (teeth, toothSize) => {
        const radius = teeth * toothSize / 2;
        const toothAngle = 2 * Math.PI / teeth;
        const corners = [[-0.3, -1.1], [-0.11, 0.8], [0.11, 0.8], [0.3, -1.1]]; // [ángulo, altura] de un diente
        const points = Array.from({ length: teeth }, (_, tooth) => corners.map(([angle, height]) => {
            const { x, y } = Effects.polarToCartesian(radius + height * toothSize, (tooth + angle) * toothAngle);
            return `${x.toFixed(2)},${y.toFixed(2)}`;
        })).flat();
        const hole = radius * 0.3;
        return `M${points.join('L')}Z M${hole},0 A${hole},${hole} 0 1 0 ${-hole},0 A${hole},${hole} 0 1 0 ${hole},0Z`;
    },

    // gears: [{ teeth, angle }]. La primera se centra en start; angle dice hacia dónde queda cada una de la anterior.
    createTrain: (svg, { start, toothSize, secondsPerTooth, gears }) => {
        let previous = null;
        return gears.map(({ teeth, angle = 0 }, i) => {
            const direction = angle * Math.PI / 180;
            const gear = { teeth, ...start, phase: 0 };
            if (previous) {
                const offset = Effects.polarToCartesian((previous.teeth + teeth) * toothSize / 2, direction);
                gear.x = previous.x + offset.x;
                gear.y = previous.y + offset.y;
                // Donde se tocan, a un diente de la anterior le toca un hueco de esta (medio diente de diferencia).
                const turn = 2 * Math.PI;
                const previousTooth = previous.teeth * (direction - previous.phase) / turn;
                gear.phase = direction + Math.PI - turn * (0.5 - previousTooth) / teeth;
            }
            const place = createSVGElement('g', { transform: `translate(${gear.x} ${gear.y}) rotate(${gear.phase * 180 / Math.PI})` });
            const wheel = createSVGElement('path', { class: 'gear', d: Gears.createPath(teeth, toothSize) });
            wheel.style.animationDuration = `${teeth * secondsPerTooth}s`;
            wheel.style.animationDirection = i % 2 ? 'reverse' : 'normal';
            place.appendChild(wheel);
            svg.appendChild(place);
            previous = gear;
            return wheel;
        });
    }
};
