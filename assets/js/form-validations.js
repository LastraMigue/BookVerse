/**
 * @file Validación de los formularios de BookVerse y pequeños comportamientos de formulario
 * (confirmar antes de borrar y guardar solo el estado en «Mis listas»).
 *
 * Usa el patrón módulo: todo vive dentro de la función y solo se expone el objeto Formularios,
 * así no se crean variables globales que puedan chocar con otros scripts.
 * Esto es una ayuda para el usuario: el servidor vuelve a validar siempre lo mismo.
 */

/**
 * Una regla de validación: una comprobación y el mensaje que se muestra si no se cumple.
 * @typedef {Object} Regla
 * @property {function(string): boolean} cumple Recibe el valor del campo y dice si es válido.
 * @property {string} mensaje Texto del error.
 */

const Formularios = (function () {

  /**
   * Fábrica de reglas reutilizables. Cada método devuelve una {@link Regla}.
   * @namespace Reglas
   */
  const Reglas = {
    /**
     * El campo no puede quedar vacío.
     * @param {string} mensaje
     * @returns {Regla}
     */
    obligatorio(mensaje) {
      return { cumple: valor => valor !== '', mensaje };
    },
    /**
     * El texto tiene que medir entre min y max caracteres, ambos incluidos.
     * @param {number} min
     * @param {number} max
     * @param {string} mensaje
     * @returns {Regla}
     */
    longitud(min, max, mensaje) {
      return { cumple: valor => valor.length >= min && valor.length <= max, mensaje };
    },
    /**
     * Longitud mínima, por ejemplo para la contraseña.
     * @param {number} min
     * @param {string} mensaje
     * @returns {Regla}
     */
    minimo(min, mensaje) {
      return { cumple: valor => valor.length >= min, mensaje };
    },
    /**
     * Longitud máxima. Coincide con el tamaño de la columna en la base de datos.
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

  /** Algo@algo.algo, sin espacios. Es la misma idea que FILTER_VALIDATE_EMAIL en PHP, más sencilla. */
  const PATRON_EMAIL = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

  /**
   * Valida un formulario y muestra sus errores en una caja encima de él.
   * Se crea uno por formulario; las reglas concretas se le pasan en {@link Validador#alEnviar}.
   *
   * @example
   * const v = new Validador(formulario);
   * v.alEnviar(v => v.validarCampo(campoEmail, [Reglas.obligatorio('Falta el correo.')]));
   */
  class Validador {
    /**
     * @param {HTMLFormElement} formulario Formulario que se va a vigilar.
     * @param {function(HTMLElement): void} [alMostrarErrores] Qué hacer tras pintar los errores
     *   (por ejemplo, llevar el foco a un campo o hacer scroll hasta la caja).
     */
    constructor(formulario, alMostrarErrores) {
      this.formulario = formulario;
      this.errores = [];
      this.cajaErrores = null;
      this.alMostrarErrores = alMostrarErrores;
    }

    /**
     * Texto del campo, sin espacios al principio ni al final salvo que se pida lo contrario
     * (las contraseñas no se recortan: un espacio puede formar parte de ellas).
     * @param {HTMLInputElement|HTMLTextAreaElement|HTMLSelectElement} campo
     * @param {boolean} [recortar=true]
     * @returns {string}
     */
    valor(campo, recortar = true) {
      const texto = String(campo.value ?? '');
      return recortar ? texto.trim() : texto;
    }

    /**
     * Aplica las reglas en orden y apunta solo el primer error, para no dar dos avisos del mismo campo.
     * Si el campo no existe en la página (por ejemplo, «nombre» en el login), no hace nada.
     * @param {HTMLElement|null} campo
     * @param {Regla[]} reglas
     * @param {boolean} [recortar=true] Pasa false para las contraseñas.
     * @returns {void}
     */
    validarCampo(campo, reglas, recortar = true) {
      if (!campo) return;

      const valor = this.valor(campo, recortar);
      for (const regla of reglas) {
        if (!regla.cumple(valor)) {
          this.errores.push(regla.mensaje);
          return;
        }
      }
    }

    /**
     * Para comprobaciones que no dependen de un solo campo: que las contraseñas coincidan,
     * que la casilla esté marcada, que la portada sea una imagen…
     * @param {boolean} condicion Lo que tiene que cumplirse.
     * @param {string} mensaje Error que se apunta si no se cumple.
     * @returns {void}
     */
    comprobar(condicion, mensaje) {
      if (!condicion) {
        this.errores.push(mensaje);
      }
    }

    /** @returns {boolean} true si se ha apuntado algún error. */
    hayErrores() {
      return this.errores.length > 0;
    }

    /**
     * Pinta los errores en una caja de alerta encima del formulario (la crea la primera vez).
     * La lista se construye con createElement y textContent, nunca con HTML en texto,
     * para que ningún mensaje pueda colar código.
     * @returns {void}
     */
    mostrarErrores() {
      if (!this.cajaErrores) {
        this.cajaErrores = document.createElement('div');
        this.cajaErrores.className = 'alert alert-danger';
        this.cajaErrores.setAttribute('role', 'alert');
        this.formulario.parentNode.insertBefore(this.cajaErrores, this.formulario);
      }

      const lista = document.createElement('ul');
      lista.className = 'mb-0';
      this.errores.forEach(error => {
        const elemento = document.createElement('li');
        elemento.textContent = error;
        lista.appendChild(elemento);
      });

      this.cajaErrores.replaceChildren(lista);
      this.cajaErrores.hidden = false;

      if (typeof this.alMostrarErrores === 'function') {
        this.alMostrarErrores(this.cajaErrores);
      }
    }

    /**
     * Vacía la lista de errores y esconde la caja.
     * @returns {void}
     */
    limpiarErrores() {
      this.errores = [];
      if (this.cajaErrores) {
        this.cajaErrores.hidden = true;
        this.cajaErrores.replaceChildren();
      }
    }

    /**
     * Engancha la validación al evento submit. Si hay errores, se cancela el envío con
     * preventDefault() y se muestran; si no, el formulario se manda al servidor.
     * @param {function(Validador): void} validar Función que aplica las reglas de este formulario.
     * @returns {void}
     */
    alEnviar(validar) {
      this.formulario.addEventListener('submit', evento => {
        this.errores = [];
        validar(this);

        if (this.hayErrores()) {
          evento.preventDefault();
          this.mostrarErrores();
        } else {
          this.limpiarErrores();
        }
      });
    }
  }

  /**
   * Validación del login y del registro, que comparten formulario. El registro tiene además
   * nombre, confirmación de contraseña y casilla de términos, y pide 8 caracteres de contraseña.
   * @returns {void}
   */
  function prepararAcceso() {
    const formulario = document.querySelector('.auth-page .auth-form');
    if (!formulario) return;

    const campos = {
      nombre: document.getElementById('name'),
      email: document.getElementById('email'),
      password: document.getElementById('password'),
      confirmacion: document.getElementById('password-confirm'),
      terminos: document.getElementById('terms')
    };
    const esRegistro = campos.confirmacion !== null;

    const validador = new Validador(formulario, () => campos.email && campos.email.focus());

    validador.alEnviar(v => {
      v.validarCampo(campos.nombre, [
        Reglas.obligatorio('Por favor, introduce tu nombre.'),
        Reglas.longitud(2, 100, 'El nombre debe tener entre 2 y 100 caracteres.')
      ]);

      v.validarCampo(campos.email, [
        Reglas.obligatorio('El correo electrónico es obligatorio.'),
        Reglas.patron(PATRON_EMAIL, 'El formato del correo electrónico no es válido.'),
        Reglas.maximo(150, 'El correo electrónico no puede superar los 150 caracteres.')
      ]);

      const reglasPassword = [Reglas.obligatorio('La contraseña es obligatoria.')];
      if (esRegistro) {
        reglasPassword.push(Reglas.minimo(8, 'La contraseña debe tener al menos 8 caracteres.'));
      }
      v.validarCampo(campos.password, reglasPassword, false);

      if (campos.confirmacion && campos.password) {
        v.comprobar(campos.password.value === campos.confirmacion.value, 'Las contraseñas no coinciden.');
      }

      if (campos.terminos) {
        v.comprobar(campos.terminos.checked, 'Debes aceptar que guardemos tu nombre y tu correo para crear la cuenta.');
      }
    });

    // Marca la confirmación en rojo mientras no coincide con la contraseña
    if (campos.confirmacion && campos.password) {
      campos.confirmacion.addEventListener('input', () => {
        const desajuste = campos.confirmacion.value !== '' && campos.confirmacion.value !== campos.password.value;
        campos.confirmacion.classList.toggle('is-invalid', desajuste);
      });
    }
  }

  /**
   * Validación del formulario para proponer o editar un libro, incluida la portada opcional
   * (JPG, PNG o WebP de hasta 2 MB, los mismos límites que comprueba el servidor).
   * @returns {void}
   */
  function prepararLibro() {
    const formulario = document.querySelector('.form-page #proposal-form');
    if (!formulario) return;

    const campoPortada = document.getElementById('cover');
    const FORMATOS_PORTADA = ['image/jpeg', 'image/png', 'image/webp'];
    const PESO_MAXIMO_MB = 2;

    // El campo de archivo está oculto tras el botón: se muestra el nombre elegido para confirmar la selección
    const nombrePortada = document.getElementById('cover-file-name');
    if (campoPortada && nombrePortada) {
      campoPortada.addEventListener('change', () => {
        nombrePortada.textContent = campoPortada.files.length > 0 ? campoPortada.files[0].name : '';
      });
    }

    const validador = new Validador(formulario, caja => caja.scrollIntoView({ behavior: 'smooth', block: 'nearest' }));

    validador.alEnviar(v => {
      v.validarCampo(document.getElementById('title'), [
        Reglas.obligatorio('El título del libro es obligatorio.'),
        Reglas.maximo(255, 'El título no puede superar los 255 caracteres.')
      ]);
      v.validarCampo(document.getElementById('author'), [
        Reglas.obligatorio('El autor o autora es obligatorio.'),
        Reglas.maximo(150, 'El nombre del autor no puede superar los 150 caracteres.')
      ]);
      v.validarCampo(document.getElementById('genre'), [
        Reglas.obligatorio('Selecciona un género para el libro.')
      ]);
      v.validarCampo(document.getElementById('isbn'), [
        Reglas.obligatorio('El ISBN es obligatorio.'),
        Reglas.maximo(20, 'El ISBN no puede superar los 20 caracteres.')
      ]);
      v.validarCampo(document.getElementById('description'), [
        Reglas.obligatorio('La descripción del libro es obligatoria.'),
        Reglas.maximo(1500, 'La descripción no puede superar los 1500 caracteres.')
      ]);

      // La portada es opcional: solo se revisa si se ha elegido un archivo
      if (campoPortada && campoPortada.files && campoPortada.files.length > 0) {
        const archivo = campoPortada.files[0];
        const pesoMB = archivo.size / (1024 * 1024);

        if (!FORMATOS_PORTADA.includes(archivo.type)) {
          v.comprobar(false, 'La portada debe ser una imagen JPG, PNG o WebP.');
        } else {
          v.comprobar(pesoMB <= PESO_MAXIMO_MB, `La portada no puede superar los ${PESO_MAXIMO_MB} MB.`);
        }
      }
    });
  }

  /**
   * Cualquier formulario con el atributo data-confirm pide confirmación con el aviso del navegador
   * antes de enviarse (rechazar, eliminar, quitar de la lista…). Se escucha en document una sola
   * vez en lugar de en cada formulario.
   * @returns {void}
   */
  function prepararConfirmaciones() {
    document.addEventListener('submit', evento => {
      const formulario = evento.target;
      if (!(formulario instanceof HTMLFormElement)) return;

      const mensaje = formulario.dataset.confirm;
      if (mensaje && !window.confirm(mensaje)) {
        evento.preventDefault();
      }
    });
  }

  /**
   * En «Mis listas», cambiar el estado en el desplegable envía el formulario sin pulsar ningún botón.
   * Sin JavaScript aparece un botón «Guardar» dentro de noscript.
   * @returns {void}
   */
  function prepararAutoguardado() {
    document.querySelectorAll('form[data-autosave] select').forEach(desplegable => {
      desplegable.addEventListener('change', () => desplegable.form.submit());
    });
  }

  /**
   * Punto de entrada: prepara lo que haya en la página. Cada función comprueba si su formulario
   * existe, así que el mismo script sirve para todas las vistas.
   * @memberof Formularios
   * @returns {void}
   */
  function iniciar() {
    prepararAcceso();
    prepararLibro();
    prepararConfirmaciones();
    prepararAutoguardado();
  }

  return { iniciar, Validador, Reglas };
})();

document.addEventListener('DOMContentLoaded', Formularios.iniciar);
