/**
 * @file Modo claro y oscuro de BookVerse.
 *
 * Usa el patrón Singleton: solo existe un gestor del tema en toda la página y se consigue con
 * GestorTema.getInstance(). La elección se guarda en una cookie para las próximas visitas.
 *
 * Este archivo no es un módulo a propósito: va en el <head> sin defer para poner el tema antes
 * de que se pinte la página (si no, se vería un momento en claro). Los módulos siempre esperan
 * a que el HTML esté leído, así que llegarían tarde.
 */
class GestorTema {
  /** La única instancia. */
  static instancia;

  constructor() {
    // Nombre de la cookie donde se guarda el tema
    this.nombreCookie = 'bookverse_tema';
    // Cuántos días dura la cookie
    this.diasGuardado = 365;
    // Tema guardado o, si no hay, el claro
    this.tema = this.leerCookie() || 'light';
    // Lo aplica en cuanto se crea
    this.aplicar(this.tema);
  }

  /**
   * Devuelve siempre el mismo gestor; la primera vez lo crea.
   * @returns {GestorTema}
   */
  static getInstance() {
    // Solo se crea la primera vez; las demás se devuelve la misma
    if (!GestorTema.instancia) {
      GestorTema.instancia = new GestorTema();
    }
    return GestorTema.instancia;
  }

  /**
   * Lee el tema guardado. document.cookie devuelve todas las cookies juntas («a=1; b=2»),
   * así que las separamos y las recorremos hasta encontrar la nuestra.
   * @returns {('light'|'dark'|null)} null si no hay cookie o tiene un valor raro.
   */
  leerCookie() {
    // Separa las cookies una a una
    const cookies = document.cookie.split('; ');

    for (let i = 0; i < cookies.length; i++) {
      // Parte cada cookie en nombre y valor
      const [clave, valor] = cookies[i].split('=');
      // Si es la nuestra y tiene un valor válido, la devuelve
      if (clave === this.nombreCookie && (valor === 'light' || valor === 'dark')) {
        return valor;
      }
    }

    return null;
  }

  /**
   * Guarda el tema durante un año. max-age va en segundos, por eso pasamos los días a segundos.
   * SameSite=Lax hace que el navegador no la mande desde otras webs.
   * @param {('light'|'dark')} tema
   */
  guardarCookie(tema) {
    // Días a segundos
    const segundos = Number(this.diasGuardado) * 24 * 60 * 60;
    // Escribe la cookie; path=/ la hace válida en todas las páginas
    document.cookie = `${this.nombreCookie}=${tema}; max-age=${segundos}; path=/; SameSite=Lax`;
  }

  /**
   * Escribe data-theme en <html>, que es lo que mira dark.css. data-bs-theme hace que Bootstrap
   * también cambie sus colores (ventana de reseña, alertas, campos).
   * @param {('light'|'dark')} tema
   */
  aplicar(tema) {
    // Atributo para nuestros estilos (dark.css)
    document.documentElement.dataset.theme = tema;
    // Atributo para los colores de Bootstrap
    document.documentElement.dataset.bsTheme = tema;
  }

  /** @returns {('light'|'dark')} El tema que se está viendo. */
  actual() {
    return this.tema;
  }

  /**
   * Pasa al tema contrario y lo guarda.
   * @returns {('light'|'dark')} El tema nuevo.
   */
  cambiar() {
    // Si era oscuro pasa a claro, y al revés
    this.tema = this.tema === 'dark' ? 'light' : 'dark';
    // Lo aplica y lo guarda para la próxima visita
    this.aplicar(this.tema);
    this.guardarCookie(this.tema);
    return this.tema;
  }

  /**
   * Conecta el botón de sol y luna de la cabecera. aria-pressed y aria-label cambian para que
   * un lector de pantalla sepa en qué modo está.
   */
  prepararBoton() {
    // Busca el botón de la cabecera; si no está, no hace nada
    const boton = document.querySelector('.theme-toggle');
    if (!boton) return;

    // Pone el aria-pressed y el texto del botón según el tema actual
    const actualizarBoton = () => {
      const oscuro = this.tema === 'dark';
      boton.setAttribute('aria-pressed', String(oscuro));
      boton.setAttribute('aria-label', oscuro ? 'Cambiar a modo claro' : 'Cambiar a modo oscuro');
    };

    // Estado inicial del botón
    actualizarBoton();
    // Al pulsar: cambia el tema y actualiza el botón
    boton.addEventListener('click', () => {
      this.cambiar();
      actualizarBoton();
    });
  }
}

// El tema se aplica ya; el botón se conecta cuando existe en la página
const Tema = GestorTema.getInstance();
document.addEventListener('DOMContentLoaded', () => Tema.prepararBoton());
