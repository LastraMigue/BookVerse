/**
 * @file Validación de los formularios de BookVerse: login, registro, propuesta de libro y reseña.
 * También pide confirmación antes de borrar y guarda solo el estado en «Mis listas».
 *
 * Es un módulo (se carga con type="module"): importa las reglas de reglas.js y lo de aquí dentro
 * no se ve desde fuera. El servidor vuelve a validar siempre lo mismo; esto es para avisar antes.
 */
import { Reglas, PATRON_EMAIL } from './reglas.js';

/**
 * Valida un formulario y muestra los errores en una caja encima de él.
 * Se crea uno por formulario y las reglas se le pasan en alEnviar().
 */
export class Validador {
  /**
   * @param {HTMLFormElement} formulario
   * @param {function(HTMLElement): void} [alMostrarErrores] Qué hacer después de pintar los errores.
   */
  constructor(formulario, alMostrarErrores) {
    // Formulario que se valida
    this.formulario = formulario;
    // Mensajes de error que se van juntando
    this.errores = [];
    // Caja roja de errores (se crea al primer fallo)
    this.cajaErrores = null;
    // Función opcional que se ejecuta tras enseñar los errores
    this.alMostrarErrores = alMostrarErrores;
  }

  /**
   * Texto del campo, sin espacios al principio ni al final. Las contraseñas no se recortan,
   * porque un espacio puede ser parte de ellas.
   * @param {HTMLInputElement|HTMLTextAreaElement|HTMLSelectElement} campo
   * @param {boolean} [recortar=true]
   * @returns {string}
   */
  valor(campo, recortar = true) {
    return recortar ? campo.value.trim() : campo.value;
  }

  /**
   * Aplica las reglas en orden y apunta solo el primer error, para no dar dos avisos del mismo
   * campo. Si el campo no existe en la página (el nombre en el login, por ejemplo), no hace nada.
   * @param {HTMLElement|null} campo
   * @param {import('./reglas.js').Regla[]} reglas
   * @param {boolean} [recortar=true]
   */
  validarCampo(campo, reglas, recortar = true) {
    // Si el campo no está en la página, no hay nada que validar
    if (!campo) return;

    // Valor del campo (recortado o no)
    const valor = this.valor(campo, recortar);
    // Prueba las reglas una a una; al primer fallo, apunta el error y para
    for (const regla of reglas) {
      if (!regla.cumple(valor)) {
        this.errores.push(regla.mensaje);
        return;
      }
    }
  }

  /**
   * Para comprobaciones de más de un campo: que coincidan las contraseñas, que la casilla esté
   * marcada, que la portada sea una imagen…
   * @param {boolean} condicion
   * @param {string} mensaje
   */
  comprobar(condicion, mensaje) {
    if (!condicion) {
      this.errores.push(mensaje);
    }
  }

  /** @returns {boolean} */
  hayErrores() {
    return this.errores.length > 0;
  }

  /**
   * Pinta los errores en una caja de alerta encima del formulario (la crea la primera vez).
   * Cada error va con textContent, nunca como HTML, para que no se pueda colar código.
   */
  mostrarErrores() {
    // Primera vez: crea la caja roja y la coloca justo encima del formulario
    if (!this.cajaErrores) {
      this.cajaErrores = document.createElement('div');
      this.cajaErrores.className = 'alert alert-danger';
      this.cajaErrores.setAttribute('role', 'alert');
      this.formulario.parentNode.insertBefore(this.cajaErrores, this.formulario);
    }

    // Lista con un <li> por error
    const lista = document.createElement('ul');
    lista.className = 'mb-0';
    this.errores.forEach(error => {
      const elemento = document.createElement('li');
      elemento.textContent = error;
      lista.appendChild(elemento);
    });

    // Vacía la caja, mete la lista nueva y la enseña
    this.cajaErrores.innerHTML = '';
    this.cajaErrores.appendChild(lista);
    this.cajaErrores.style.display = '';

    // Si se pasó una función extra (poner el foco, hacer scroll...), se ejecuta
    if (typeof this.alMostrarErrores === 'function') {
      this.alMostrarErrores(this.cajaErrores);
    }
  }

  /** Vacía los errores y esconde la caja. */
  limpiarErrores() {
    this.errores = [];
    if (this.cajaErrores) {
      this.cajaErrores.style.display = 'none';
      this.cajaErrores.innerHTML = '';
    }
  }

  /**
   * Engancha la validación al submit: si hay errores, preventDefault() cancela el envío.
   * @param {function(Validador): void} validar Función con las reglas de este formulario.
   */
  alEnviar(validar) {
    this.formulario.addEventListener('submit', evento => {
      // Empieza sin errores y aplica las reglas del formulario
      this.errores = [];
      validar(this);

      // Con errores: no se envía y se enseñan; sin errores: se envía normal
      if (this.hayErrores()) {
        evento.preventDefault();
        this.mostrarErrores();
      } else {
        this.limpiarErrores();
      }
    });
  }
}

/** Login y registro comparten formulario; el registro tiene además nombre, confirmación y casilla. */
function prepararAcceso() {
  // Busca el formulario de login o registro; si no está, no hace nada
  const formulario = document.querySelector('.auth-page .auth-form');
  if (!formulario) return;

  // Los campos del formulario (los que no existan quedan en null)
  const campos = {
    nombre: document.getElementById('name'),
    email: document.getElementById('email'),
    password: document.getElementById('password'),
    confirmacion: document.getElementById('password-confirm'),
    terminos: document.getElementById('terms')
  };
  // Solo el registro tiene el campo de confirmar contraseña
  const esRegistro = campos.confirmacion !== null;

  // Tras enseñar errores, pone el cursor en el correo
  const validador = new Validador(formulario, () => campos.email.focus());

  validador.alEnviar(v => {
    // Nombre: obligatorio y de 2 a 30 caracteres (solo existe en el registro)
    v.validarCampo(campos.nombre, [
      Reglas.obligatorio('Por favor, introduce tu nombre.'),
      Reglas.longitud(2, 30, 'El nombre debe tener entre 2 y 30 caracteres.')
    ]);

    // Correo: obligatorio, con formato válido y como mucho 150 caracteres
    v.validarCampo(campos.email, [
      Reglas.obligatorio('El correo electrónico es obligatorio.'),
      Reglas.patron(PATRON_EMAIL, 'El formato del correo electrónico no es válido.'),
      Reglas.maximo(150, 'El correo electrónico no puede superar los 150 caracteres.')
    ]);

    // Contraseña: obligatoria; al registrarse, además de 8 a 72 caracteres
    const reglasPassword = [Reglas.obligatorio('La contraseña es obligatoria.')];
    if (esRegistro) {
      reglasPassword.push(Reglas.longitud(8, 72, 'La contraseña debe tener entre 8 y 72 caracteres.'));
    }
    // false: la contraseña no se recorta
    v.validarCampo(campos.password, reglasPassword, false);

    // Las dos contraseñas tienen que coincidir
    if (campos.confirmacion) {
      v.comprobar(campos.password.value === campos.confirmacion.value, 'Las contraseñas no coinciden.');
    }

    // Hay que aceptar que se guarden los datos
    if (campos.terminos) {
      v.comprobar(campos.terminos.checked, 'Debes aceptar que guardemos tu nombre y tu correo para crear la cuenta.');
    }
  });

  // Marca la confirmación en rojo mientras no coincide con la contraseña
  if (campos.confirmacion) {
    campos.confirmacion.addEventListener('input', () => {
      const distintas = campos.confirmacion.value !== '' && campos.confirmacion.value !== campos.password.value;
      campos.confirmacion.classList.toggle('is-invalid', distintas);
    });
  }
}

/** Proponer o editar un libro, con la portada opcional (JPG, PNG o WebP de hasta 2 MB). */
function prepararLibro() {
  // Solo actúa en la página del formulario de libro
  const formulario = document.querySelector('.form-page #proposal-form');
  if (!formulario) return;

  // Campo de la portada y sus límites
  const campoPortada = document.getElementById('cover');
  const FORMATOS_PORTADA = ['image/jpeg', 'image/png', 'image/webp'];
  const PESO_MAXIMO_MB = 2;

  // El campo de archivo está escondido tras el botón: enseñamos el nombre del archivo elegido
  const nombrePortada = document.getElementById('cover-file-name');
  if (campoPortada && nombrePortada) {
    campoPortada.addEventListener('change', () => {
      nombrePortada.textContent = campoPortada.files.length > 0 ? campoPortada.files[0].name : '';
    });
  }

  // Tras enseñar errores, la página baja suave hasta la caja
  const validador = new Validador(formulario, caja => caja.scrollIntoView({ behavior: 'smooth', block: 'nearest' }));

  validador.alEnviar(v => {
    // Título, autor, género, ISBN y descripción, con los mismos límites que PHP
    v.validarCampo(document.getElementById('title'), [
      Reglas.obligatorio('El título del libro es obligatorio.'),
      Reglas.maximo(100, 'El título no puede superar los 100 caracteres.')
    ]);
    v.validarCampo(document.getElementById('author'), [
      Reglas.obligatorio('El autor o autora es obligatorio.'),
      Reglas.maximo(60, 'El nombre del autor no puede superar los 60 caracteres.')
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
    if (campoPortada && campoPortada.files.length > 0) {
      // Tamaño del archivo pasado a megas
      const archivo = campoPortada.files[0];
      const pesoMB = archivo.size / (1024 * 1024);

      // Primero el tipo de imagen y, si vale, el peso
      if (!FORMATOS_PORTADA.includes(archivo.type)) {
        v.comprobar(false, 'La portada debe ser una imagen JPG, PNG o WebP.');
      } else {
        v.comprobar(pesoMB <= PESO_MAXIMO_MB, `La portada no puede superar los ${PESO_MAXIMO_MB} MB.`);
      }
    }
  });
}

/** Formulario de la ventana de reseña en la ficha del libro. */
function prepararResena() {
  // Solo actúa si la página tiene la ventana de reseña
  const formulario = document.getElementById('review-form');
  if (!formulario) return;

  const validador = new Validador(formulario);

  validador.alEnviar(v => {
    // Puntuación obligatoria y texto de 5 a 1000 caracteres
    v.validarCampo(document.getElementById('review-rating'), [
      Reglas.obligatorio('Elige una puntuación de 1 a 5 estrellas.')
    ]);
    v.validarCampo(document.getElementById('review-text'), [
      Reglas.obligatorio('Escribe tu opinión sobre el libro.'),
      Reglas.longitud(5, 1000, 'La reseña debe tener entre 5 y 1000 caracteres.')
    ]);
  });
}

/**
 * Los formularios con data-confirm piden confirmación con el aviso del navegador antes de
 * enviarse (rechazar, eliminar, quitar de la lista…). Se escucha en document una sola vez.
 */
function prepararConfirmaciones() {
  // Un único listener en document recoge el envío de cualquier formulario
  document.addEventListener('submit', evento => {
    const formulario = evento.target;
    if (!(formulario instanceof HTMLFormElement)) return;

    // Mensaje del atributo data-confirm (si lo tiene)
    const mensaje = formulario.dataset.confirm;
    // Si el usuario pulsa «Cancelar», el formulario no se envía
    if (mensaje && !window.confirm(mensaje)) {
      evento.preventDefault();
    }
  });
}

/**
 * En «Mis listas», cambiar el estado en el desplegable envía el formulario sin pulsar nada.
 * Sin JavaScript sale un botón «Guardar» dentro de noscript.
 */
function prepararAutoguardado() {
  // Cada desplegable de los formularios con data-autosave
  document.querySelectorAll('form[data-autosave] select').forEach(desplegable => {
    // Al cambiar de opción, envía su formulario
    desplegable.addEventListener('change', () => desplegable.form.submit());
  });
}

/** Cada función comprueba si su formulario está en la página, así el mismo archivo vale para todas. */
function iniciar() {
  prepararAcceso();
  prepararLibro();
  prepararResena();
  prepararConfirmaciones();
  prepararAutoguardado();
}

// Arranca todo cuando el HTML ya está cargado
document.addEventListener('DOMContentLoaded', iniciar);
