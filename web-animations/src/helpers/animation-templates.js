// Generador de plantillas HTML comunes para animaciones

const AnimationTemplate = {
    // Template HTML base
    htmlBase: (id, title, description, contentHTML) => `<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Animación ${id} - ${title}</title>
    <link rel="stylesheet" href="../helpers/common.css">
    <link rel="stylesheet" href="animacion-${id}.css">
</head>
<body class="fullscreen-container">
    <main class="animation-main">
        <div class="info-panel">
            <h1>${id}) ${title}</h1>
            <p>${description}</p>
        </div>

        ${contentHTML}

        <button class="control-btn" onclick="toggle.toggle()">Pausar/Reanudar</button>
    </main>

    <script src="../helpers/common.js"></script>
    <script src="animacion-${id}.js"></script>
</body>
</html>`,

    // Patrón CSS base para rotaciones
    cssRotate: (selector, duration = '4s') => `${selector} {
    animation: rotate ${duration} linear infinite;
}`,

    // Patrón CSS base para pulsaciones
    cssPulse: (selector, duration = '2s') => `${selector} {
    animation: pulse ${duration} ease-in-out infinite;
}`,

    // Patrón CSS para escala pulsante
    cssScalePulse: (selector, duration = '2s') => `${selector} {
    animation: scalePulse ${duration} ease-in-out infinite;
}`,

    // Patrón CSS para brillo
    cssGlow: (selector, duration = '2s') => `${selector} {
    animation: glow ${duration} ease-in-out infinite;
}`,

    // Patrón CSS para movimiento de caída
    cssFall: (keyframeName, distance = '400px', duration = '3s') => `@keyframes ${keyframeName} {
    0% {
        opacity: 1;
        transform: translateY(0);
    }
    100% {
        opacity: 0;
        transform: translateY(${distance});
    }
}`,

    // Patrón CSS para transición suave
    cssFadeTransition: (selector) => `${selector} {
    transition: all 0.3s ease;
    opacity: 1;
}`,

    // Patrón JS simple para toggle
    jsToggleSimple: (selector) => `const toggle = new AnimationToggle('${selector}');`,

    // Patrón JS para crear elementos dinámicos
    jsCreateElements: (count, className, parentId) => `
createAnimatedElements(${count}, '${className}', '#${parentId}', null);
const toggle = new AnimationToggle('.${className}');`,

    // Patrón JS para crear elementos en patrón radial
    jsCreateRadialPattern: (count, className, parentId, radius) => `
const points = Patterns.createRadial(${count}, ${radius});
createAnimatedElements(${count}, '${className}', '#${parentId}').forEach((el, i) => {
    el.style.left = (${radius} + points[i].x) + 'px';
    el.style.top = (${radius} + points[i].y) + 'px';
    el.style.animationDelay = generateCascadeDelay(i);
});
const toggle = new AnimationToggle('.${className}');`,

    // Patrón JS para física con múltiples objetos
    jsPhysicsObjects: (objectCount, objectRadius, containerId) => `
const container = requireElement('#${containerId}');
const bounds = { width: container.offsetWidth, height: container.offsetHeight };
const objects = createAnimatedElements(${objectCount}, 'ball', '#${containerId}')
    .map(el => new BouncingBall(el, bounds, ${objectRadius}));

const manager = new AnimationManager(objects);
const toggle = new ManagerToggle(manager);
manager.start();`,

    // Patrón JS para red radial SVG
    jsSVGRadialWeb: (layers, pointsPerLayer, centerX, centerY, svgId) => `
const svg = requireElement('#${svgId}');
SVGPatterns.createRadialWeb(svg, ${centerX}, ${centerY}, ${layers}, ${pointsPerLayer});
const toggle = new AnimationToggle('.web-svg');`,

    // Patrón JS para secuencia repetida. SequenceToggle viene de common.js: declararla otra vez aquí
    // daba «Identifier 'SequenceToggle' has already been declared» junto a ese script.
    jsSequenceAnimation: (buildFunctionName, delayMs = 4000) => `
const toggle = new SequenceToggle(() => ${buildFunctionName}(), ${delayMs});
toggle.scheduleNext();`
};
