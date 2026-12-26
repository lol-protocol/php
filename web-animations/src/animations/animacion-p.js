// La tela: sube y baja el punto de control de la curva. Se hace con JS y no animando `d` por CSS, que Safari no admite.
const ALTURAS = [50, 80, 30, 120]; // del punto de control, en cada cuarto del ciclo
const PASOS_POR_CUARTO = 45;       // a 60 pasos por segundo, el ciclo dura 3 s

class Tela {
    constructor(path) {
        this.path = path;
        this.step = 0;
    }

    update() {
        this.step++;
        this.render();
    }

    render() {
        const cuarto = Math.floor(this.step / PASOS_POR_CUARTO);
        const avance = Effects.easeInOut(this.step % PASOS_POR_CUARTO / PASOS_POR_CUARTO);
        const desde = ALTURAS[cuarto % ALTURAS.length];
        const hasta = ALTURAS[(cuarto + 1) % ALTURAS.length];
        const altura = desde + (hasta - desde) * avance;
        this.path.setAttribute('d', `M0,100 Q100,${altura.toFixed(2)} 200,100 T400,100 L400,200 L0,200`);
    }
}

const manager = new AnimationManager([new Tela(requireElement('#fabricPath'))]);
const toggle = new ManagerToggle(manager);
manager.start();
