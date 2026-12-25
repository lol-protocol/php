const container = requireElement('#bouncingContainer');
const ball1 = requireElement('#ball1');
const ball2 = requireElement('#ball2');

const bounds = { width: container.offsetWidth, height: container.offsetHeight };
const balls = [
    new BouncingBall(ball1, bounds, 20),
    new BouncingBall(ball2, bounds, 25)
];

const manager = new AnimationManager(balls);
const toggle = new ManagerToggle(manager);
manager.start();

window.addEventListener('resize', () => {
    bounds.width = container.offsetWidth;
    bounds.height = container.offsetHeight;
});
