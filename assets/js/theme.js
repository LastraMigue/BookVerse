// Tema claro u oscuro. Se carga en el <head> sin defer para aplicar el tema antes de pintar (sin parpadeo).
// La elección se guarda en una cookie; si no hay ninguna, se usa el tema del sistema.
// Patrón módulo: todo queda dentro de la función y solo se expone el objeto Tema.
const Tema = (function () {
  const NOMBRE_COOKIE = 'bookverse_tema';
  const DIAS_GUARDADO = 365;
  const TEMAS_VALIDOS = ['light', 'dark'];
  const raiz = document.documentElement;

  // document.cookie devuelve todas las cookies juntas: "a=1; b=2". Se recorren hasta dar con la nuestra.
  function leerCookie(nombre) {
    const cookies = document.cookie.split('; ');

    for (let i = 0; i < cookies.length; i++) {
      const [clave, valor] = cookies[i].split('=');
      if (clave === nombre) {
        return decodeURIComponent(valor);
      }
    }

    return null;
  }

  // max-age va en segundos; SameSite=Lax evita que se envíe desde otras webs.
  function guardarCookie(nombre, valor, dias) {
    const segundos = Number(dias) * 24 * 60 * 60;
    document.cookie = `${nombre}=${encodeURIComponent(valor)}; max-age=${segundos}; path=/; SameSite=Lax`;
  }

  function temaGuardado() {
    const valor = leerCookie(NOMBRE_COOKIE);
    return TEMAS_VALIDOS.includes(valor) ? valor : null;
  }

  // data-bs-theme hace que Bootstrap también use sus colores oscuros (modal, alertas, campos)
  function aplicar(tema) {
    raiz.dataset.theme = tema;
    raiz.dataset.bsTheme = tema;
  }

  function actual() {
    return raiz.dataset.theme;
  }

  function cambiar() {
    const nuevoTema = actual() === 'dark' ? 'light' : 'dark';
    aplicar(nuevoTema);
    guardarCookie(NOMBRE_COOKIE, nuevoTema, DIAS_GUARDADO);
    return nuevoTema;
  }

  function prepararBoton() {
    const boton = document.querySelector('.theme-toggle');
    if (!boton) return;

    function actualizarBoton() {
      const oscuro = actual() === 'dark';
      boton.setAttribute('aria-pressed', String(oscuro));
      boton.setAttribute('aria-label', oscuro ? 'Cambiar a modo claro' : 'Cambiar a modo oscuro');
    }

    actualizarBoton();
    boton.addEventListener('click', () => {
      cambiar();
      actualizarBoton();
    });
  }

  const temaSistema = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
  aplicar(temaGuardado() || temaSistema);
  document.addEventListener('DOMContentLoaded', prepararBoton);

  return { actual, cambiar };
})();
