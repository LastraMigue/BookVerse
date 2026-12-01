/**
 * @file Sonido de pasar página al abrir un libro del catálogo.
 *
 * El enlace espera a que suene el efecto y luego navega a la ficha. Si el JavaScript falla,
 * la tarjeta sigue siendo un enlace normal. Patrón módulo, como el resto de scripts:
 * nada queda en el ámbito global.
 */
(function () {
  /** Lo que dura el sonido, más o menos; se espera eso antes de cambiar de página. */
  const ESPERA_MS = 1100;

  /**
   * Engancha el sonido a cada tarjeta del catálogo.
   * Ctrl, Cmd, Shift o Alt + clic y el botón central abren otra pestaña: en esos casos no se
   * hace nada y se deja al navegador, para no romper lo que el usuario espera.
   * @returns {void}
   */
  function iniciar() {
    const sonido = new Audio('../assets/audio/sonidopaginacion.mp3');

    document.querySelectorAll('.book-card-link').forEach(enlace => {
      enlace.addEventListener('click', evento => {
        if (evento.button !== 0 || evento.ctrlKey || evento.metaKey || evento.shiftKey || evento.altKey) return;

        evento.preventDefault();
        sonido.currentTime = 0;
        // Si el navegador bloquea el audio, se navega igualmente
        sonido.play().catch(() => {});

        setTimeout(() => {
          window.location.href = enlace.href;
        }, ESPERA_MS);
      });
    });
  }

  document.addEventListener('DOMContentLoaded', iniciar);
})();
