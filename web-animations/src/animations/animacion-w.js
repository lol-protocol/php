const container = requireElement('.wave-container');

function createWave() {
    const wave = createDiv('wave');
    appendUntilAnimationEnds(container, wave);
}

const toggle = new ParticleEmitterToggle(createWave, 600);
toggle.startEmitting();
