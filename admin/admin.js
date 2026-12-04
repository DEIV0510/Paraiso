/* =====================================================================
   PARAISOS — panel de administración
   - Colores: selector y código sincronizados, muestra en vivo y aviso de
     contraste (el servidor vuelve a comprobarlo al guardar)
   - Confirmación antes de acciones que cambian mucho
   - Personas con la página abierta, actualizado cada 20 s
   - Tarifas con puntos de miles mientras se escriben
   ===================================================================== */
(function () {
  'use strict';

  /* ---------- Colores ---------- */
  const muestra = document.getElementById('muestra');
  const aviso = document.getElementById('coloresAviso');
  const valor = {};

  const lum = (hex) => {
    const c = [1, 3, 5].map((i) => parseInt(hex.slice(i, i + 2), 16) / 255)
      .map((v) => (v <= 0.03928 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4)));
    return 0.2126 * c[0] + 0.7152 * c[1] + 0.0722 * c[2];
  };
  const contraste = (a, b) => { const x = lum(a), y = lum(b); return (Math.max(x, y) + 0.05) / (Math.min(x, y) + 0.05); };
  const valido = (v) => /^#[0-9a-f]{6}$/i.test(v);

  function revisar() {
    if (!aviso) return;
    const p = [];
    if (valido(valor.naranja) && valido(valor.tinta) && contraste(valor.naranja, valor.tinta) < 4.5) p.push('El texto de los botones no se leería bien sobre ese naranja.');
    if (valido(valor.tinta) && contraste(valor.tinta, '#FFFFFF') < 4.5) p.push('La tinta es muy clara para el texto.');
    if (valido(valor.azul) && contraste(valor.azul, '#FFFFFF') < 4.5) p.push('El azul es muy claro para los enlaces.');
    aviso.textContent = p.join(' ');
    aviso.hidden = p.length === 0;
  }

  document.querySelectorAll('.adm-color').forEach((caja) => {
    const k = caja.getAttribute('data-color');
    const sel = caja.querySelector('input[type="color"]');
    const txt = caja.querySelector('input[type="text"]');
    if (!sel || !txt) return;
    const aplicar = (v) => {
      valor[k] = v;
      if (muestra && valido(v)) muestra.style.setProperty('--m-' + k, v);
      revisar();
    };
    sel.addEventListener('input', () => { txt.value = sel.value.toUpperCase(); aplicar(sel.value); });
    txt.addEventListener('input', () => {
      let v = txt.value.trim();
      if (v && v[0] !== '#') v = '#' + v;
      if (valido(v)) sel.value = v.toLowerCase();
      aplicar(v);
    });
    aplicar(txt.value.trim());
  });

  /* ---------- Confirmaciones ---------- */
  document.querySelectorAll('form[data-confirmar]').forEach((f) => {
    f.addEventListener('submit', (e) => {
      if (!window.confirm(f.getAttribute('data-confirmar'))) e.preventDefault();
    });
  });

  /* ---------- Total de visitas (barra fija y «Uso») y personas ahora ---------- */
  const ahora = document.querySelector('[data-ahora]');
  const totales = document.querySelectorAll('[data-total]');
  const totalTxts = document.querySelectorAll('[data-total-txt]');
  if (ahora || totales.length) {
    const leer = () => {
      if (document.hidden) return;
      fetch('../api/online.php', { cache: 'no-store' })
        .then((r) => (r.ok ? r.json() : null))
        .then((d) => {
          if (!d) return;
          if (ahora && typeof d.online === 'number') ahora.textContent = d.online.toLocaleString('es-CO');
          if (typeof d.total === 'number') {
            totales.forEach((el) => { el.textContent = d.total.toLocaleString('es-CO'); });
            totalTxts.forEach((el) => { el.textContent = d.total === 1 ? 'visita' : 'visitas'; });
          }
        })
        .catch(() => {});
    };
    setInterval(leer, 20000);
    document.addEventListener('visibilitychange', leer);
  }

  /* ---------- Copiar el enlace para pedir reseñas ---------- */
  document.querySelectorAll('[data-copiar]').forEach((b) => {
    const campo = document.getElementById(b.getAttribute('data-copiar'));
    if (!campo) return;
    const texto = b.textContent;
    const listo = () => {
      b.textContent = 'Copiado';
      setTimeout(() => { b.textContent = texto; }, 2000);
    };
    b.addEventListener('click', () => {
      campo.focus();
      campo.select();
      if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(campo.value).then(listo, () => {});
      } else {
        try { if (document.execCommand('copy')) listo(); } catch (e) { /* queda seleccionado para copiar a mano */ }
      }
    });
  });

  /* ---------- Tarifas: 999000 → 999.000 ---------- */
  document.querySelectorAll('input[data-precio]').forEach((inp) => {
    inp.addEventListener('blur', () => {
      const n = inp.value.replace(/\D/g, '');
      inp.value = n ? Number(n).toLocaleString('es-CO') : '';
    });
  });
})();
