const stars = createAnimatedElements(30, 'star', '#nebulaContainer');
stars.forEach(star => {
    star.style.setProperty('--tx', (Math.random() * 200 - 100) + 'px');
    star.style.setProperty('--ty', (Math.random() * 200 - 100) + 'px');
    star.style.left = Math.random() * 100 + '%';
    star.style.top = Math.random() * 100 + '%';
    star.style.animationDuration = Effects.randomBetween(4, 10) + 's';
    star.style.animationDelay = Effects.randomBetween(0, 2) + 's';
});

const toggle = new AnimationToggle('.star');
