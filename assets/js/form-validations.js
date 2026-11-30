document.addEventListener('DOMContentLoaded', () => {
  initValidadorAcceso();
  initValidadorLibro();
  initConfirmaciones();
  initAutoguardado();
});

// En "Mis listas", cambiar el estado en el desplegable guarda el formulario sin pulsar ningún botón
function initAutoguardado() {
  document.querySelectorAll('form[data-autoguardar] select').forEach(desplegable => {
    desplegable.addEventListener('change', () => desplegable.form.submit());
  });
}

// Delegación de eventos para formularios que requieren confirmación antes de enviarse
function initConfirmaciones() {
  document.addEventListener('submit', evento => {
    const formulario = evento.target;
    if (!(formulario instanceof HTMLFormElement)) return;

    const mensaje = formulario.dataset.confirm;
    if (mensaje && !window.confirm(mensaje)) {
      evento.preventDefault();
    }
  });
}

// Construye la lista de errores usando nodos DOM seguros en lugar de HTML en texto
function renderizarListaErrores(cajaErrores, errores) {
  const ul = document.createElement('ul');
  ul.className = 'mb-0';

  errores.forEach(error => {
    const li = document.createElement('li');
    li.textContent = error;
    ul.appendChild(li);
  });

  cajaErrores.replaceChildren(ul);
}

function initValidadorAcceso() {
  const formulario = document.querySelector('.auth-page .auth-form');
  if (!formulario) return;

  const campoNombre = document.getElementById('nombre');
  const campoEmail = document.getElementById('email');
  const campoPassword = document.getElementById('password');
  const campoConfirmacion = document.getElementById('confirmacion-contrasena');
  const campoTerminos = document.getElementById('terms');

  const esRegistro = campoConfirmacion !== null;
  let cajaErrores = null;

  function mostrarErrores(errores) {
    if (!cajaErrores) {
      cajaErrores = document.createElement('div');
      cajaErrores.className = 'alert alert-danger';
      cajaErrores.setAttribute('role', 'alert');
      formulario.parentNode.insertBefore(cajaErrores, formulario);
    }

    renderizarListaErrores(cajaErrores, errores);
    cajaErrores.hidden = false;

    if (campoEmail) {
      campoEmail.focus();
    }
  }

  function limpiarErrores() {
    if (cajaErrores) {
      cajaErrores.hidden = true;
      cajaErrores.replaceChildren();
    }
  }

  function validar() {
    const errores = [];

    if (campoNombre) {
      const nombre = typeof campoNombre.value === 'string' ? campoNombre.value.trim() : '';
      if (nombre === '') {
        errores.push('Por favor, introduce tu nombre.');
      } else if (nombre.length < 2 || nombre.length > 100) {
        errores.push('El nombre debe tener entre 2 y 100 caracteres.');
      }
    }

    if (campoEmail) {
      const email = typeof campoEmail.value === 'string' ? campoEmail.value.trim() : '';
      const formatoInvalido = !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
      if (email === '') {
        errores.push('El correo electrónico es obligatorio.');
      } else if (formatoInvalido) {
        errores.push('El formato del correo electrónico no es válido.');
      } else if (email.length > 150) {
        errores.push('El correo electrónico no puede superar los 150 caracteres.');
      }
    }

    if (campoPassword) {
      const password = campoPassword.value;
      if (password === '') {
        errores.push('La contraseña es obligatoria.');
      } else if (esRegistro && password.length < 8) {
        errores.push('La contraseña debe tener al menos 8 caracteres.');
      }
    }

    if (campoConfirmacion && campoPassword && campoPassword.value !== campoConfirmacion.value) {
      errores.push('Las contraseñas no coinciden.');
    }

    if (campoTerminos && !campoTerminos.checked) {
      errores.push('Debes aceptar que guardemos tu nombre y tu correo para crear la cuenta.');
    }

    return errores;
  }

  formulario.addEventListener('submit', evento => {
    const errores = validar();

    if (errores.length > 0) {
      evento.preventDefault();
      mostrarErrores(errores);
    } else {
      limpiarErrores();
    }
  });

  if (campoConfirmacion && campoPassword) {
    campoConfirmacion.addEventListener('input', () => {
      const desajuste =
        campoConfirmacion.value !== '' &&
        campoConfirmacion.value !== campoPassword.value;
      campoConfirmacion.classList.toggle('is-invalid', desajuste);
    });
  }
}

function initValidadorLibro() {
  const formulario = document.querySelector('.form-page #formulario-libro');
  if (!formulario) return;

  const campoTitulo = document.getElementById('titulo');
  const campoAutor = document.getElementById('autor');
  const campoGenero = document.getElementById('genero_id');
  const campoIsbn = document.getElementById('isbn');
  const campoDescripcion = document.getElementById('descripcion');
  const campoPortada = document.getElementById('portada');

  let cajaErrores = null;

  function mostrarErrores(errores) {
    if (!cajaErrores) {
      cajaErrores = document.createElement('div');
      cajaErrores.className = 'alert alert-danger';
      cajaErrores.setAttribute('role', 'alert');
      formulario.parentNode.insertBefore(cajaErrores, formulario);
    }

    renderizarListaErrores(cajaErrores, errores);
    cajaErrores.hidden = false;
    cajaErrores.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
  }

  function limpiarErrores() {
    if (cajaErrores) {
      cajaErrores.hidden = true;
      cajaErrores.replaceChildren();
    }
  }

  function validar() {
    const errores = [];

    if (campoTitulo) {
      const titulo = typeof campoTitulo.value === 'string' ? campoTitulo.value.trim() : '';
      if (titulo === '') {
        errores.push('El título del libro es obligatorio.');
      } else if (titulo.length > 255) {
        errores.push('El título no puede superar los 255 caracteres.');
      }
    }

    if (campoAutor) {
      const autor = typeof campoAutor.value === 'string' ? campoAutor.value.trim() : '';
      if (autor === '') {
        errores.push('El autor o autora es obligatorio.');
      } else if (autor.length > 150) {
        errores.push('El nombre del autor no puede superar los 150 caracteres.');
      }
    }

    if (campoGenero) {
      const genero = campoGenero.value.trim();
      if (genero === '') {
        errores.push('Selecciona un género para el libro.');
      }
    }

    if (campoIsbn) {
      const isbn = typeof campoIsbn.value === 'string' ? campoIsbn.value.trim() : '';
      if (isbn === '') {
        errores.push('El ISBN es obligatorio.');
      } else if (isbn.length > 20) {
        errores.push('El ISBN no puede superar los 20 caracteres.');
      }
    }

    if (campoDescripcion) {
      const descripcion = typeof campoDescripcion.value === 'string' ? campoDescripcion.value.trim() : '';
      if (descripcion === '') {
        errores.push('La descripción del libro es obligatoria.');
      } else if (descripcion.length > 1500) {
        errores.push('La descripción no puede superar los 1500 caracteres.');
      }
    }

    if (campoPortada && campoPortada.files && campoPortada.files.length > 0) {
      const archivo = campoPortada.files[0];
      const formatosPermitidos = ['image/jpeg', 'image/png', 'image/webp'];
      const pesoMaximoMB = 5;

      if (!formatosPermitidos.includes(archivo.type)) {
        errores.push('La portada debe ser una imagen JPG, PNG o WebP.');
      } else if (archivo.size > pesoMaximoMB * 1024 * 1024) {
        errores.push(`La portada no puede superar los ${pesoMaximoMB} MB.`);
      }
    }

    return errores;
  }

  formulario.addEventListener('submit', evento => {
    const errores = validar();

    if (errores.length > 0) {
      evento.preventDefault();
      mostrarErrores(errores);
    } else {
      limpiarErrores();
    }
  });
}