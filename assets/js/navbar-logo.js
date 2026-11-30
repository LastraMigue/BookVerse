document.addEventListener('DOMContentLoaded', () => {
    const enlaceMarca = document.querySelector('.navbar-brand-link');
    const imgLogo = enlaceMarca ? enlaceMarca.querySelector('img') : null;

    if (!enlaceMarca || !imgLogo) return;

    const frameCerrado = imgLogo.getAttribute('src') || '../assets/img/bv_1_libro_cerra.svg';
    const tieneBarra = frameCerrado.includes('/');
    const rutaBase = tieneBarra ? frameCerrado.replace(/[^/]+$/, '') : '';

    const frames = [
        frameCerrado,
        `${rutaBase}bv_2_libro_entreabierto.svg`,
        `${rutaBase}bv_3_libro_abie.svg`
    ];

    frames.slice(1).forEach((src) => {
        const img = new Image();
        img.src = src;
    });

    const TIEMPO_PASO = 160;
    let temporizador = null;
    let indiceActual = 0;

    function animarHacia(indiceObjetivo) {
        clearTimeout(temporizador);

        if (indiceActual === indiceObjetivo) return;

        const direccion = indiceObjetivo > indiceActual ? 1 : -1;
        indiceActual += direccion;
        imgLogo.setAttribute('src', frames[indiceActual]);
        imgLogo.classList.toggle('logo-open', indiceActual === 2);

        if (indiceActual !== indiceObjetivo) {
            temporizador = setTimeout(() => {
                animarHacia(indiceObjetivo);
            }, TIEMPO_PASO);
        }
    }

    enlaceMarca.addEventListener('mouseenter', () => {
        animarHacia(2);
    });

    enlaceMarca.addEventListener('mouseleave', () => {
        animarHacia(0);
    });

    enlaceMarca.addEventListener('focus', () => {
        animarHacia(2);
    });

    enlaceMarca.addEventListener('blur', () => {
        animarHacia(0);
    });
});