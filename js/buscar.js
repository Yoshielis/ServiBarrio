import { buscarProfesionales } from './api.js';

const form  = document.querySelector('#form-buscar');
const lista = document.querySelector('#resultados');

/** Escapa texto antes de insertarlo como HTML. */
function esc(valor) {
  return String(valor ?? '').replace(/[&<>"']/g, c => ({
    '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
  }[c]));
}

async function pintar() {
  lista.innerHTML = '<li class="cargando">Cargando…</li>';
  try {
    const datos = await buscarProfesionales({
      q: form.q.value,
      categoria: form.categoria.value
    });
    lista.innerHTML = datos.length
      ? datos.map(p => `
          <li class="tarjeta">
<<<<<<< HEAD
<<<<<<< HEAD
            <h3><a href="perfil_publico.php?id=${encodeURIComponent(p.id)}">${esc(p.nombre)}</a>
              <span class="nivel nivel-${Number(p.nivel) || 0}">Nivel ${Number(p.nivel) || 0}</span></h3>
            <p>${esc(p.categoria)} · ${esc(p.zona)}</p>
            <p>${esc((p.descripcion || '').slice(0, 120))}…</p>
=======
=======
>>>>>>> parent of 7a602c0 (Merge pull request #4 from Yoshielis/refactorización)
            <h3><a href="perfil_publico.php?id=${encodeURIComponent(p.id)}">${p.nombre}</a>
              <span class="nivel nivel-${p.nivel}">Nivel ${p.nivel}</span></h3>
            <p>${p.categoria} · ${p.zona}</p>
            <p>${(p.descripcion || '').slice(0, 120)}…</p>
>>>>>>> parent of 7a602c0 (Merge pull request #4 from Yoshielis/refactorización)
            <p class="precio">Desde $${Number(p.tarifa_desde ?? 0).toFixed(2)}</p>
          </li>`).join('')
      : '<li class="vacio">No hay profesionales que coincidan.</li>';
  } catch (e) {
    lista.innerHTML = `<li class="error">${esc(e.message)}</li>`;
  }
}

form.addEventListener('submit', ev => { ev.preventDefault(); pintar(); });
pintar();
