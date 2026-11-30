// Tema claro u oscuro. Se carga en el <head> sin defer para aplicar el tema antes de pintar (sin parpadeo).
// Si el usuario ya eligió, se usa lo guardado; si no, el tema del sistema.
(function () {
  const raiz = document.documentElement;

  function leerGuardado() {
    try {
      return localStorage.getItem('tema');
    } catch (error) {
      return null;
    }
  }

  function guardar(tema) {
    try {
      localStorage.setItem('tema', tema);
    } catch (error) {
      // Sin almacenamiento (modo privado): el tema solo dura esta visita
    }
  }

  // data-bs-theme hace que Bootstrap también use sus colores oscuros (modal, alertas, campos)
  function aplicarTema(tema) {
    raiz.dataset.theme = tema;
    raiz.dataset.bsTheme = tema;
  }

  const temaSistema = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
  aplicarTema(leerGuardado() || temaSistema);

  document.addEventListener('DOMContentLoaded', () => {
    const boton = document.querySelector('.theme-toggle');
    if (!boton) return;

    function actualizarBoton() {
      const oscuro = raiz.dataset.theme === 'dark';
      boton.setAttribute('aria-pressed', String(oscuro));
      boton.setAttribute('aria-label', oscuro ? 'Cambiar a modo claro' : 'Cambiar a modo oscuro');
    }

    actualizarBoton();

    boton.addEventListener('click', () => {
      const nuevoTema = raiz.dataset.theme === 'dark' ? 'light' : 'dark';
      aplicarTema(nuevoTema);
      guardar(nuevoTema);
      actualizarBoton();
    });
  });
})();
