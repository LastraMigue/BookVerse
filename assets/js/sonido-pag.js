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
  // Carga el sonido una sola vez para todas las tarjetas
  const sonido = new Audio('../assets/audio/sonidopaginacion.mp3');

  // Cada tarjeta del catálogo es un enlace a la ficha
  document.querySelectorAll('.book-card-link').forEach(enlace => {
    enlace.addEventListener('click', evento => {
      // Clic con modificador o botón que no es el izquierdo: lo hace el navegador
      if (evento.button !== 0 || evento.ctrlKey || evento.metaKey || evento.shiftKey || evento.altKey) return;

      // Frena el cambio de página para que dé tiempo a oír el sonido
      evento.preventDefault();
      // Vuelve al principio por si ya había sonado
      sonido.currentTime = 0;
      // Si el navegador no deja reproducir el audio, se cambia de página igual
      sonido.play().catch(() => {});

      // Pasado ese tiempo, va a la ficha del libro
      setTimeout(() => {
        window.location.href = enlace.href;
      }, ESPERA_MS);
    });
  });
}

// Arranca cuando el HTML ya está cargado
document.addEventListener('DOMContentLoaded', iniciar);
