/**
 * @file Sonido de pasar página al abrir un libro del catálogo.
 *
 * Es un módulo: sus variables no se ven desde fuera. El enlace espera a que suene el efecto y
 * luego va a la ficha; si el JavaScript falla, la tarjeta sigue siendo un enlace normal.
 */

/** Lo que dura el sonido, más o menos. */
const ESPERA_MS = 1100;

/**
 * Engancha el sonido a cada tarjeta. Con Ctrl, Cmd, Shift o Alt, o con el botón central, el
 * usuario quiere abrir otra pestaña: en ese caso no hacemos nada y lo dejamos al navegador.
 */
function iniciar() {
  const sonido = new Audio('../assets/audio/sonidopaginacion.mp3');

  document.querySelectorAll('.book-card-link').forEach(enlace => {
    enlace.addEventListener('click', evento => {
      if (evento.button !== 0 || evento.ctrlKey || evento.metaKey || evento.shiftKey || evento.altKey) return;

      evento.preventDefault();
      sonido.currentTime = 0;
      // Si el navegador no deja reproducir el audio, se cambia de página igual
      sonido.play().catch(() => {});

      setTimeout(() => {
        window.location.href = enlace.href;
      }, ESPERA_MS);
    });
  });
}

document.addEventListener('DOMContentLoaded', iniciar);
