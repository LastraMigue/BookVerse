document.addEventListener('DOMContentLoaded', () => {
    const sonido = new Audio('../assets/audio/sonidopaginacion.mp3');

    document.querySelectorAll('.book-card-link').forEach((enlace) => {
        enlace.addEventListener('click', (evento) => {
            evento.preventDefault();
            sonido.currentTime = 0;
            sonido.play();

            setTimeout(() => {
                window.location.href = enlace.href;
            }, 1100);
        });
    });
});