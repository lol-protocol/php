const container = requireElement('.wave-container');

function createWave() {
    appendTransient(container, createDiv('wave'));
}

const toggle = new ParticleEmitterToggle(createWave, 600);
toggle.startEmitting();
