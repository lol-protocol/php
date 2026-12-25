const container = requireElement('#sandContainer');

function createGrain() {
    const grain = createSVGElement('circle', { class: 'sand-grain', r: 1.3, cx: Math.random() * 4 - 2, cy: 0 });
    appendUntilAnimationEnds(container, grain);
}

const toggle = new ParticleEmitterToggle(createGrain, 60);
toggle.startEmitting();
