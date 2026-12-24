const container = requireElement('#sandContainer');

function createGrain() {
    const grain = createSVGElement('circle', { class: 'sand-grain', r: 1.3, cx: Math.random() * 4 - 2, cy: 0 });
    grain.addEventListener('animationend', () => grain.remove());
    container.appendChild(grain);
}

const toggle = new ParticleEmitterToggle(createGrain, 60);
toggle.startEmitting();
