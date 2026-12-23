const container = requireElement('.wave-container');

function createWave() {
    const wave = createDiv('wave');
    wave.addEventListener('animationend', () => wave.remove());
    container.appendChild(wave);
}

const toggle = new ParticleEmitterToggle(createWave, 600);
toggle.startEmitting();
