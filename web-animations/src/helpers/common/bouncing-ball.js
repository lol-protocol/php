// Bola que rebota sin perder velocidad dentro de sus bordes, con posición y velocidad al azar (B y la plantilla).
class BouncingBall extends PhysicsObject {
    constructor(element, bounds, radius) {
        super(element, {
            x: Math.random() * (bounds.width - radius * 2) + radius,
            y: Math.random() * (bounds.height - radius * 2) + radius,
            vx: (Math.random() - 0.5) * 4,
            vy: (Math.random() - 0.5) * 4,
            radius,
            bounceCoeff: 1,
            bounceMode: 'reflect',
            bounds
        });
        this.render();
    }
}
