// Validación de formularios y pequeños comportamientos de los formularios de BookVerse.
// Patrón módulo: todo vive dentro de la función y solo se expone iniciar(); así no se crean variables
// globales que puedan chocar con otros scripts. El servidor vuelve a validar siempre lo mismo.
const Formularios = (function () {

  // Reglas reutilizables. Cada una devuelve un objeto { cumple, mensaje } que Validador sabe aplicar.
  const Reglas = {
    obligatorio(mensaje) {
      return { cumple: valor => valor !== '', mensaje };
    },
    longitud(min, max, mensaje) {
      return { cumple: valor => valor.length >= min && valor.length <= max, mensaje };
    },
    minimo(min, mensaje) {
      return { cumple: valor => valor.length >= min, mensaje };
    },
    maximo(max, mensaje) {
      return { cumple: valor => valor.length <= max, mensaje };
    },
    patron(expresion, mensaje) {
      return { cumple: valor => expresion.test(valor), mensaje };
    }
  };

  const PATRON_EMAIL = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

  // Objeto propio que guarda los errores de un formulario y sabe mostrarlos.
  class Validador {
    constructor(formulario, alMostrarErrores) {
      this.formulario = formulario;
      this.errores = [];
      this.cajaErrores = null;
      this.alMostrarErrores = alMostrarErrores;
    }

    // Texto del campo, recortado salvo que se pida lo contrario (las contraseñas no se recortan)
    valor(campo, recortar = true) {
      const texto = String(campo.value ?? '');
      return recortar ? texto.trim() : texto;
    }

    // Aplica las reglas en orden y se queda con el primer error, para no repetir avisos del mismo campo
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

    // Para comprobaciones que no son de un solo campo (contraseñas iguales, casilla marcada…)
    comprobar(condicion, mensaje) {
      if (!condicion) {
        this.errores.push(mensaje);
      }
    }

    hayErrores() {
      return this.errores.length > 0;
    }

    // La lista se construye con nodos y textContent, nunca con HTML en texto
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

    limpiarErrores() {
      this.errores = [];
      if (this.cajaErrores) {
        this.cajaErrores.hidden = true;
        this.cajaErrores.replaceChildren();
      }
    }

    // Engancha la validación al envío: si hay errores, el formulario no se manda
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

  // Login y registro comparten formulario; el registro tiene además nombre, confirmación y términos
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

  function prepararLibro() {
    const formulario = document.querySelector('.form-page #proposal-form');
    if (!formulario) return;

    const campoPortada = document.getElementById('cover');
    const FORMATOS_PORTADA = ['image/jpeg', 'image/png', 'image/webp'];
    const PESO_MAXIMO_MB = 5;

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

  // Formularios con data-confirm piden confirmación antes de enviarse (por ejemplo, borrar)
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

  // En "Mis listas", cambiar el estado en el desplegable guarda el formulario sin pulsar ningún botón
  function prepararAutoguardado() {
    document.querySelectorAll('form[data-autosave] select').forEach(desplegable => {
      desplegable.addEventListener('change', () => desplegable.form.submit());
    });
  }

  function iniciar() {
    prepararAcceso();
    prepararLibro();
    prepararConfirmaciones();
    prepararAutoguardado();
  }

  return { iniciar, Validador, Reglas };
})();

document.addEventListener('DOMContentLoaded', Formularios.iniciar);
