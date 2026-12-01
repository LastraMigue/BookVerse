/**
 * @file Tema claro u oscuro de BookVerse.
 *
 * Se carga en el <head> sin defer para aplicar el tema antes de que se pinte la página y que no
 * haya un parpadeo de blanco a oscuro. La elección se guarda en una cookie; si no hay ninguna,
 * se usa el tema del sistema operativo.
 *
 * Patrón módulo: todo queda dentro de la función y solo se expone el objeto Tema.
 */

/**
 * @namespace Tema
 */
const Tema = (function () {
  const NOMBRE_COOKIE = 'bookverse_tema';
  const DIAS_GUARDADO = 365;
  const TEMAS_VALIDOS = ['light', 'dark'];
  const raiz = document.documentElement;

  /**
   * Lee una cookie por su nombre. document.cookie devuelve todas juntas («a=1; b=2»),
   * así que se separan y se recorren hasta dar con la que buscamos.
   * @param {string} nombre
   * @returns {string|null} Su valor, o null si no existe.
   */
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

  /**
   * Guarda una cookie para toda la web. max-age va en segundos, por eso se convierten los días;
   * SameSite=Lax evita que el navegador la mande en peticiones que vengan de otras webs.
   * @param {string} nombre
   * @param {string} valor
   * @param {number} dias Cuánto tiempo se guarda.
   * @returns {void}
   */
  function guardarCookie(nombre, valor, dias) {
    const segundos = Number(dias) * 24 * 60 * 60;
    document.cookie = `${nombre}=${encodeURIComponent(valor)}; max-age=${segundos}; path=/; SameSite=Lax`;
  }

  /**
   * Tema elegido antes por el usuario. Si la cookie tiene un valor raro (alguien la ha tocado
   * a mano), se ignora.
   * @returns {('light'|'dark'|null)}
   */
  function temaGuardado() {
    const valor = leerCookie(NOMBRE_COOKIE);
    return TEMAS_VALIDOS.includes(valor) ? valor : null;
  }

  /**
   * Aplica un tema escribiendo data-theme en <html>, que es lo que mira dark.css.
   * data-bs-theme hace que Bootstrap también use sus colores oscuros (modal, alertas, campos).
   * @param {('light'|'dark')} tema
   * @returns {void}
   */
  function aplicar(tema) {
    raiz.dataset.theme = tema;
    raiz.dataset.bsTheme = tema;
  }

  /**
   * @memberof Tema
   * @returns {('light'|'dark')} El tema que se está viendo ahora.
   */
  function actual() {
    return raiz.dataset.theme;
  }

  /**
   * Pasa al tema contrario y lo guarda en la cookie para las próximas visitas.
   * @memberof Tema
   * @returns {('light'|'dark')} El tema nuevo.
   */
  function cambiar() {
    const nuevoTema = actual() === 'dark' ? 'light' : 'dark';
    aplicar(nuevoTema);
    guardarCookie(NOMBRE_COOKIE, nuevoTema, DIAS_GUARDADO);
    return nuevoTema;
  }

  /**
   * Conecta el botón de sol y luna de la cabecera. aria-pressed y aria-label se actualizan
   * para que un lector de pantalla sepa en qué modo está y qué hará el botón.
   * @returns {void}
   */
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

  // Se aplica nada más cargar el script; el botón se conecta cuando ya existe en la página
  const temaSistema = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
  aplicar(temaGuardado() || temaSistema);
  document.addEventListener('DOMContentLoaded', prepararBoton);

  return { actual, cambiar };
})();
