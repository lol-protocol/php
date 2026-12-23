const container = document.querySelector('.wave-container');

if (!container) {
    console.error('Wave container not found');
    throw new Error('Animation setup failed: .wave-container not found');
}

function createWave() {
    const wave = createDiv('wave');
    wave.addEventListener('animationend', () => wave.remove());
    container.appendChild(wave);
}

const toggle = new ParticleEmitterToggle(createWave, 600);
toggle.startEmitting();
