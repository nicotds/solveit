/* =====================================================================
   SolveIt — Inicio de sesión y registro (js/acceso.js)
   ---------------------------------------------------------------------
   Solo mejora la experiencia: sin JavaScript los formularios funcionan
   igual y toda la validación de verdad la sigue haciendo PHP.
     1. Botón para mostrar u ocultar la contraseña.
     2. Aviso de "Bloq Mayús" en los campos de contraseña.
     3. Ayudas en vivo del registro: largo mínimo y que las contraseñas
        coincidan. No bloquean el envío (si algo está mal, PHP lo dice).
     4. Estado "enviando" del botón (y evita el doble clic).
     5. Si PHP mostró un error, se lleva el foco al aviso para leerlo.
   ===================================================================== */
(function () {
  'use strict';

  const formulario = document.querySelector('.acc-form');
  if (!formulario) return;

  // ---------- 1. Mostrar u ocultar la contraseña ----------
  const botonesVer = Array.from(formulario.querySelectorAll('.acc-ver'));
  botonesVer.forEach((boton) => {
    const campo = document.getElementById(boton.getAttribute('aria-controls'));
    boton.hidden = false;   // el botón está oculto en el HTML por si no hay JavaScript
    boton.addEventListener('click', () => {
      const mostrar = campo.type === 'password';
      campo.type = mostrar ? 'text' : 'password';
      boton.setAttribute('aria-pressed', String(mostrar));
      boton.setAttribute('aria-label', mostrar ? 'Ocultar contraseña' : 'Mostrar contraseña');
    });
  });

  // ---------- 2. Aviso de Bloq Mayús ----------
  formulario.querySelectorAll('input[type="password"]').forEach((campo) => {
    const aviso = campo.closest('.acc-campo').querySelector('[data-acc-mayus]');
    if (!aviso) return;
    const poner = (texto) => { if (aviso.textContent !== texto) aviso.textContent = texto; };
    const revisar = (evento) => {
      if (evento.getModifierState) poner(evento.getModifierState('CapsLock') ? 'Bloq Mayús está activado.' : '');
    };
    campo.addEventListener('keydown', revisar);
    campo.addEventListener('keyup', revisar);
    campo.addEventListener('blur', () => poner(''));
  });

  // ---------- 3. Ayudas en vivo del registro ----------
  // Largo mínimo: la nota cambia a verde con un ✓ cuando se cumple
  const notaLargo = formulario.querySelector('[data-acc-largo]');
  if (notaLargo) {
    const campo = notaLargo.closest('.acc-campo').querySelector('input');
    const minimo = Number(notaLargo.dataset.accLargo);
    const revisarLargo = () => notaLargo.classList.toggle('is-ok', campo.value.length >= minimo);
    campo.addEventListener('input', revisarLargo);
    revisarLargo();
  }
  // ¿Coinciden las contraseñas? Solo se muestra cuando ya se escribió en "Repite la contraseña"
  const notaIgual = formulario.querySelector('[data-acc-igual]');
  if (notaIgual) {
    const original = document.getElementById(notaIgual.dataset.accIgual);
    const repetida = notaIgual.closest('.acc-campo').querySelector('input');
    const revisarIgual = () => {
      const iguales = repetida.value !== '' && repetida.value === original.value;
      const texto = repetida.value === '' ? '' : (iguales ? 'Las contraseñas coinciden.' : 'Todavía no coinciden.');
      if (notaIgual.textContent !== texto) notaIgual.textContent = texto;   // así el lector de pantalla no repite
      notaIgual.classList.toggle('is-ok', iguales);
      notaIgual.classList.toggle('acc-nota--aviso', texto !== '' && !iguales);
    };
    repetida.addEventListener('input', revisarIgual);
    original.addEventListener('input', revisarIgual);
    revisarIgual();
  }

  // ---------- 4. Estado "enviando" ----------
  const enviar = formulario.querySelector('.acc-enviar');
  const textoEnviar = enviar.querySelector('.acc-enviar-texto');
  const textoOriginal = textoEnviar.textContent;

  // El evento "submit" solo ocurre si el navegador ya aceptó los campos (required, minlength…)
  formulario.addEventListener('submit', () => {
    // Las contraseñas vuelven a ocultarse antes de enviar (así el navegador puede ofrecer guardarlas)
    botonesVer.forEach((boton) => { if (boton.getAttribute('aria-pressed') === 'true') boton.click(); });
    enviar.classList.add('is-enviando');
    enviar.setAttribute('aria-busy', 'true');
    textoEnviar.textContent = formulario.dataset.enviando || 'Enviando…';
    // Se desactiva un instante después para no interferir con el envío que ya empezó
    setTimeout(() => { enviar.disabled = true; }, 0);
  });

  // Si se vuelve con "Atrás", el navegador puede mostrar la página tal como quedó: se restaura el botón
  window.addEventListener('pageshow', (evento) => {
    if (!evento.persisted) return;
    enviar.disabled = false;
    enviar.classList.remove('is-enviando');
    enviar.removeAttribute('aria-busy');
    textoEnviar.textContent = textoOriginal;
  });

  // ---------- 5. Foco en el aviso de error de PHP ----------
  const aviso = document.querySelector('.acc-aviso');
  if (aviso) aviso.focus();
})();
