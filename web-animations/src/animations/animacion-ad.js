const REFLECTIONS = 7;

document.querySelectorAll('.mirror').forEach(mirror => {
    let parent = mirror;
    for (let i = 0; i < REFLECTIONS; i++) {
        const reflection = createDiv('reflection');
        parent.appendChild(reflection);
        parent = reflection;
    }
});

const toggle = new AnimationToggle('.mirror, .reflection');
