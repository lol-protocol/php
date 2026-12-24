const svg = requireElement('#networkSvg');

const nodes = [{x: 100, y: 100}, {x: 300, y: 100}, {x: 200, y: 300}, {x: 100, y: 300}, {x: 300, y: 300}];

// Cada nodo se une siempre al siguiente, para que ninguno quede suelto; las demás conexiones son al azar
const connections = [];
nodes.forEach((from, i) => {
    nodes.forEach((to, j) => {
        if (j === i + 1 || (i < j && Math.random() > 0.4)) connections.push([from, to]);
    });
});

// Draw connections
connections.forEach(([from, to]) => {
    svg.appendChild(createSVGElement('line', { x1: from.x, y1: from.y, x2: to.x, y2: to.y, class: 'network-line' }));
});

// Un dato por conexión, que viaja de un nodo al otro
connections.forEach(([from, to], i) => {
    const packet = createSVGElement('circle', { cx: from.x, cy: from.y, r: 5, class: 'data-packet' });
    packet.style.setProperty('--dx', `${to.x - from.x}px`);
    packet.style.setProperty('--dy', `${to.y - from.y}px`);
    packet.style.animationDelay = '-' + generateCascadeDelay(i, 0.35);
    svg.appendChild(packet);
});

// Draw nodes
nodes.forEach(n => {
    const circle = createSVGElement('circle', {
        cx: n.x, cy: n.y, r: 6,
        class: 'network-node'
    });
    svg.appendChild(circle);
});

const toggle = new AnimationToggle('.network-node, .data-packet');
