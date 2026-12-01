/**
 * @file Reglas de validación que usan los formularios.
 *
 * Es un módulo: solo exporta lo que los demás archivos necesitan (Reglas y PATRON_EMAIL).
 * Reglas funciona como una pequeña fábrica: cada método crea y devuelve un objeto regla
 * listo para usar, así no hay que escribir la misma comprobación en cada formulario.
 */

/**
 * Una regla: la comprobación y el mensaje que sale si no se cumple.
 * @typedef {Object} Regla
 * @property {function(string): boolean} cumple Recibe el valor del campo y dice si vale.
 * @property {string} mensaje Texto del error.
 */

/** Algo@algo.algo, sin espacios. */
export const PATRON_EMAIL = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

// Objeto con un método por cada tipo de regla
export const Reglas = {
  /**
   * El campo no puede quedar vacío.
   * @param {string} mensaje
   * @returns {Regla}
   */
  obligatorio(mensaje) {
    return { cumple: valor => valor !== '', mensaje };
  },

  /**
   * El texto tiene que medir entre min y max caracteres.
   * @param {number} min
   * @param {number} max
   * @param {string} mensaje
   * @returns {Regla}
   */
  longitud(min, max, mensaje) {
    return { cumple: valor => valor.length >= min && valor.length <= max, mensaje };
  },

  /**
   * Longitud máxima. Es la misma que comprueba PHP.
   * @param {number} max
   * @param {string} mensaje
   * @returns {Regla}
   */
  maximo(max, mensaje) {
    return { cumple: valor => valor.length <= max, mensaje };
  },

  /**
   * El texto tiene que encajar con una expresión regular.
   * @param {RegExp} expresion
   * @param {string} mensaje
   * @returns {Regla}
   */
  patron(expresion, mensaje) {
    return { cumple: valor => expresion.test(valor), mensaje };
  }
};
