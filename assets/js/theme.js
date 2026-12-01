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
    this.nombreCookie = 'bookverse_tema';
    this.diasGuardado = 365;
    this.tema = this.leerCookie() || 'light';
    this.aplicar(this.tema);
  }

  /**
   * Devuelve siempre el mismo gestor; la primera vez lo crea.
   * @returns {GestorTema}
   */
  static getInstance() {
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
    const cookies = document.cookie.split('; ');

    for (let i = 0; i < cookies.length; i++) {
      const [clave, valor] = cookies[i].split('=');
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
    const segundos = Number(this.diasGuardado) * 24 * 60 * 60;
    document.cookie = `${this.nombreCookie}=${tema}; max-age=${segundos}; path=/; SameSite=Lax`;
  }

  /**
   * Escribe data-theme en <html>, que es lo que mira dark.css. data-bs-theme hace que Bootstrap
   * también cambie sus colores (ventana de reseña, alertas, campos).
   * @param {('light'|'dark')} tema
   */
  aplicar(tema) {
    document.documentElement.dataset.theme = tema;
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
    this.tema = this.tema === 'dark' ? 'light' : 'dark';
    this.aplicar(this.tema);
    this.guardarCookie(this.tema);
    return this.tema;
  }

  /**
   * Conecta el botón de sol y luna de la cabecera. aria-pressed y aria-label cambian para que
   * un lector de pantalla sepa en qué modo está.
   */
  prepararBoton() {
    const boton = document.querySelector('.theme-toggle');
    if (!boton) return;

    const actualizarBoton = () => {
      const oscuro = this.tema === 'dark';
      boton.setAttribute('aria-pressed', String(oscuro));
      boton.setAttribute('aria-label', oscuro ? 'Cambiar a modo claro' : 'Cambiar a modo oscuro');
    };

    actualizarBoton();
    boton.addEventListener('click', () => {
      this.cambiar();
      actualizarBoton();
    });
  }
}

// El tema se aplica ya; el botón se conecta cuando existe en la página
const Tema = GestorTema.getInstance();
document.addEventListener('DOMContentLoaded', () => Tema.prepararBoton());
