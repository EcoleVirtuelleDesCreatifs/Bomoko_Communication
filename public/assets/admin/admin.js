/* Tableau de bord BOMOKO : compteurs, confirmations, éditeur, analyse SEO en direct, tri. */
(() => {
  const $ = (s, c = document) => c.querySelector(s), $$ = (s, c = document) => [...c.querySelectorAll(s)];
  const csrf = $('meta[name="csrf-token"]')?.content;

  /* Confirmation avant suppression */
  $$('form[data-confirm]').forEach(f => f.addEventListener('submit', e => { if (!confirm(f.dataset.confirm)) e.preventDefault(); }));

  /* Menu sur téléphone ; l'entrée active est toujours visible */
  const burger = $('#admBurger'), menu = open => { document.body.classList.toggle('side-open', open); burger?.setAttribute('aria-expanded', open); };
  burger?.addEventListener('click', () => menu(!document.body.classList.contains('side-open')));
  $('#admVeil')?.addEventListener('click', () => menu(false));
  document.addEventListener('keydown', e => { if (e.key === 'Escape') menu(false); });
  const side = $('#admSide'), on = $('.adm-side a.on');
  if (side && on && on.offsetTop + on.offsetHeight > side.clientHeight) side.scrollTop = on.offsetTop - side.clientHeight / 2;

  /* Ligne de tableau cliquable ; le lien du nom reste utilisable au clavier et dans un nouvel onglet */
  $$('tr .row-link').forEach(a => { const tr = a.closest('tr'); tr.classList.add('go'); tr.addEventListener('click', e => { if (!e.target.closest('a,button') && !getSelection().toString()) a.click(); }); });

  /* Tableau plus large que l'écran : défilement possible au clavier */
  $$('.table-a,.table-responsive').forEach(t => { if (t.scrollWidth > t.clientWidth + 1) t.tabIndex = 0; });

  /* Onglets : ouverts par l'adresse (#t-legal), gardés après enregistrement, et sur le champ en erreur */
  const showTab = pane => { const b = pane && $(`[data-bs-target="#${pane.id}"]`); if (b && window.bootstrap) bootstrap.Tab.getOrCreateInstance(b).show(); };
  const openHash = () => { if (/^#t-\w+$/.test(location.hash)) showTab($(location.hash)); };
  $$('[data-bs-toggle="tab"]').forEach(b => b.addEventListener('shown.bs.tab', () => { history.replaceState(null, '', b.dataset.bsTarget); sessionStorage.setItem('adm-tab', b.dataset.bsTarget); }));
  if ($('.tab-pane')) {
    const bad = $('.tab-pane .is-invalid');
    if (bad) showTab(bad.closest('.tab-pane'));
    else if (location.hash) openHash();
    else if ($('.alert-success[role=status]') && sessionStorage.getItem('adm-tab')) showTab($(sessionStorage.getItem('adm-tab')));
    addEventListener('hashchange', openHash);
    document.addEventListener('invalid', e => showTab(e.target.closest('.tab-pane')), true);
  }

  /* Veille des appels d'offres : passage lancé à la main, une source à la fois */
  const headers = {'X-CSRF-TOKEN': csrf, 'Accept': 'application/json'};
  const run = $('#veilleRun'), live = $('#veilleLive');
  let working = false;
  const wait = ms => new Promise(k => setTimeout(k, ms));
  const state = (text, busy) => { $('#veilleState').textContent = text; live.classList.toggle('busy', busy); };
  const search = async auto => {
    if (working) return;
    working = true;
    const box = $('#veilleProgress'), say = t => { $('#veilleText').textContent = t; };
    const show = () => { run.disabled = true; box.classList.remove('d-none'); state('Recherche en cours…', true); };
    const stop = text => { working = false; run.disabled = false; state(text, false); };
    if (!auto) { show(); say('Lecture de la première source…'); }
    for (let fails = 0; ;) {
      try {
        const r = await fetch(run.dataset.url, {method: 'POST', headers: {...headers, 'Content-Type': 'application/json'}, body: JSON.stringify({auto: auto ? 1 : 0})});
        if ([401, 403, 419].includes(r.status)) { stop('Session expirée : rechargez la page'); return; }
        if (!r.ok) throw 0;
        const j = await r.json(); fails = 0;
        if (j.idle) { working = false; return; }                 // rien à faire avant la prochaine échéance
        show();
        $('#veilleFill').style.width = (j.total ? j.done / j.total * 100 : 100) + '%'; $('#veilleCount').textContent = `${j.done} / ${j.total}`;
        if (j.finished) {
          say('Terminé : ' + j.message); stop('Radar actif'); $('#veilleLast').textContent = 'Dernière recherche à l\'instant';
          if (!auto) { setTimeout(() => location.reload(), 1800); return; }
          if (j.fresh) { const n = $('#veilleNew'); n.textContent = j.fresh > 1 ? `${j.fresh} nouvelles offres : afficher` : '1 nouvelle offre : afficher'; n.classList.remove('d-none'); }
          setTimeout(() => { if (!working) box.classList.add('d-none'); }, 8000);
          return;
        }
        say(`${j.message} En cours : ${j.next || '…'}`);
        await wait(j.busy ? 3000 : 300);
      } catch {
        if (++fails > 3) { say('La recherche s\'est interrompue. Elle reprendra toute seule où elle en était.'); stop('Recherche interrompue'); return; }
        await wait(3000);
      }
    }
  };
  run?.addEventListener('click', () => search(false));
  if (run && live?.dataset.auto) { search(true); setInterval(() => search(true), 300000); }   // page laissée ouverte : vérification toutes les 5 minutes
  /* Retenir ou écarter une offre sans recharger la page */
  $$('form[data-tender]').forEach(f => f.addEventListener('submit', async e => {
    if (!e.submitter) return;
    e.preventDefault();
    const card = f.closest('.tender'), fd = new FormData(f); fd.set('status', e.submitter.value);
    try {
      const r = await fetch(f.action, {method: 'POST', body: fd, headers});
      if (!r.ok) throw 0;
      const j = await r.json();
      f.innerHTML = `<span class="st st-${j.status === 'kept' ? 'done' : 'draft'}" role="status">${j.label}</span>`;
      if (j.status === 'dismissed') setTimeout(() => card.remove(), 700);
      card.classList.toggle('opacity-50', j.status === 'dismissed');
    } catch { alert('Le changement n\'a pas été enregistré. Rechargez la page et réessayez.'); }
  }));
  $$('[data-check]').forEach(b => b.addEventListener('click', () => $$('.country-grid input').forEach(i => { i.checked = b.dataset.check === '1'; })));
  $$('#catalogue [data-direct]').forEach(b => b.addEventListener('click', () => { const f = b.closest('fieldset'); $$('select', f).forEach(s => { s.value = 'direct'; }); f.dispatchEvent(new Event('input', {bubbles: true})); }));
  /* Essai d'une source avant enregistrement */
  $('#sourceTest')?.addEventListener('click', async e => {
    const f = $('#sourceForm'), out = $('#sourceResult'), b = e.currentTarget;
    if (!f.reportValidity()) return;
    const p = (t, c = '') => { const x = document.createElement('p'); x.className = c; x.textContent = t; return x; };
    b.disabled = true; out.replaceChildren(p('Lecture du site en cours…', 'text-muted small'));
    try {
      const fd = new FormData(f); fd.delete('_method');
      const r = await fetch(f.dataset.test, {method: 'POST', body: fd, headers}), j = await r.json();
      out.replaceChildren(p(j.errors ? Object.values(j.errors)[0][0] : j.message, r.ok ? 'small' : 'small text-danger'));
      (j.items || []).forEach(i => {
        const d = document.createElement('div'); d.className = 'test-item small';
        const a = document.createElement('a'); a.textContent = i.title; a.href = /^https?:/.test(i.url) ? i.url : '#'; a.target = '_blank'; a.rel = 'noopener noreferrer';
        d.append(a, p(`${i.country} · ${i.published ? 'publiée le ' + i.published : 'publication non indiquée'} · ${i.deadline ? 'date limite ' + i.deadline : 'date limite non trouvée'} · note ${i.score}`, 'text-muted mb-0')); out.append(d);
      });
    } catch { out.replaceChildren(p('Le site met trop de temps à répondre. Réessayez.', 'small text-danger')); }
    b.disabled = false;
  });

  /* Modifications non enregistrées : prévenir avant de quitter la page */
  $$('form[data-guard]').forEach(f => {
    let dirty = false;
    f.addEventListener('input', e => { if (e.isTrusted) dirty = true; });
    f.addEventListener('submit', () => { dirty = false; });
    addEventListener('beforeunload', e => { if (dirty) e.preventDefault(); });
  });

  /* Compteurs de caractères (min-max) */
  const counters = () => $$('[data-counter]').forEach(el => {
    const [min, max] = el.dataset.counter.split('-').map(Number);
    const out = $(`.counter[data-for="${el.id}"]`);
    const upd = () => {
      const n = (el.value || el.placeholder || '').length, own = el.value.length;
      if (!out) return;
      out.textContent = own ? `${n} caractères (idéal : ${min} à ${max})` : `Vide : ${el.placeholder ? 'valeur par défaut utilisée (' + n + ' car.)' : 'à compléter'}`;
      out.className = 'form-text counter ' + (n >= min && n <= max ? 'ok' : 'ko');
    };
    el.addEventListener('input', upd); upd();
  });
  counters();

  /* Aperçu des images avant envoi */
  $$('input[type=file][data-preview]').forEach(inp => inp.addEventListener('change', () => {
    const img = $(inp.dataset.preview); const f = inp.files[0];
    if (img && f) { img.src = URL.createObjectURL(f); img.classList.remove('d-none'); }
  }));

  /* Adresse (slug) générée depuis le titre tant qu'elle n'a pas été modifiée à la main */
  const slugify = s => s.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase().replace(/['’]/g, '-').replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '').slice(0, 80);
  const title = $('#f-title'), slug = $('#f-slug');
  if (title && slug) {
    let touched = !!slug.value;
    slug.addEventListener('input', () => { touched = true; slug.value = slugify(slug.value); });
    title.addEventListener('input', () => { if (!touched) slug.placeholder = slugify(title.value); });
  }

  /* ---------------------------------------------------------- Éditeur de texte */
  const wrap = $('.editor-wrap');
  if (wrap) {
    const ed = $('.editor', wrap), src = $('.html-src', wrap), hidden = $('#f-content');
    ed.innerHTML = hidden.value.trim() || '<p><br></p>';
    const sync = () => { if (!src.classList.contains('d-none')) ed.innerHTML = src.value; hidden.value = ed.innerHTML.trim(); };
    const exec = (c, v = null) => { ed.focus(); document.execCommand(c, false, v); sync(); ed.dispatchEvent(new Event('input')); };
    let lastRange = null;
    const keep = () => { const s = getSelection(); if (s.rangeCount && ed.contains(s.anchorNode)) lastRange = s.getRangeAt(0).cloneRange(); };
    document.addEventListener('selectionchange', keep);
    /* Insère un bloc (image, vidéo, encadré) après le paragraphe courant, jamais à l'intérieur */
    const insertBlock = html => {
      let node = lastRange ? lastRange.startContainer : null;
      while (node && node.parentNode !== ed) node = node.parentNode;
      const t = document.createElement('template'); t.innerHTML = html.trim() + '<p><br></p>';
      const after = t.content.lastChild;
      if (node && node.parentNode === ed) ed.insertBefore(t.content, node.nextSibling); else ed.appendChild(t.content);
      const r = document.createRange(); r.setStart(after, 0); r.collapse(true); const sel = getSelection(); sel.removeAllRanges(); sel.addRange(r);
      sync(); ed.dispatchEvent(new Event('input'));
    };
    document.execCommand('defaultParagraphSeparator', false, 'p');
    $$('[data-cmd]', wrap).forEach(b => b.addEventListener('click', e => {
      e.preventDefault();
      const c = b.dataset.cmd;
      if (c === 'h2' || c === 'h3' || c === 'p' || c === 'blockquote') return exec('formatBlock', c.toUpperCase());
      if (c === 'link') { const u = prompt('Adresse du lien (https://… ou /analyses/…)'); if (u) exec('createLink', u); return; }
      if (c === 'callout') {
        const t = getSelection().toString() || 'À retenir : …';
        return insertBlock(`<div class="callout"><strong>${t.replace(/</g, '&lt;')}</strong></div>`);
      }
      if (c === 'video') {
        const u = prompt('Lien YouTube ou Vimeo'); if (!u) return;
        const yt = u.match(/(?:youtu\.be\/|v=|embed\/)([\w-]{11})/), vm = u.match(/vimeo\.com\/(\d+)/);
        const em = yt ? `https://www.youtube-nocookie.com/embed/${yt[1]}` : vm ? `https://player.vimeo.com/video/${vm[1]}` : null;
        if (em) insertBlock(`<iframe src="${em}"></iframe>`); else alert('Lien non reconnu.');
        return;
      }
      if (c === 'image') return $('#editorImage').click();
      if (c === 'html') {
        const show = src.classList.contains('d-none');
        if (show) { src.value = ed.innerHTML; } else { ed.innerHTML = src.value; }
        src.classList.toggle('d-none', !show); ed.classList.toggle('d-none', show); b.classList.toggle('on', show); sync(); return;
      }
      exec(c);
    }));
    $('#editorImage')?.addEventListener('change', async e => {
      const f = e.target.files[0]; if (!f) return;
      const fd = new FormData(); fd.append('file', f);
      const r = await fetch(wrap.dataset.upload, {method: 'POST', body: fd, headers: {'X-CSRF-TOKEN': csrf, 'Accept': 'application/json'}});
      const j = await r.json();
      if (!r.ok) return alert(j.message || 'Téléversement impossible.');
      const alt = prompt("Texte alternatif de l'image (décrivez-la en quelques mots, utile au référencement)") || '';
      const esc = alt.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/"/g, '&quot;');
      insertBlock(`<figure><img src="${j.url}" alt="${esc}" loading="lazy">${esc ? `<figcaption>${esc}</figcaption>` : ''}</figure>`);
      e.target.value = '';
    });
    ed.addEventListener('input', sync);
    src.addEventListener('input', () => { hidden.value = src.value; hidden.dispatchEvent(new Event('input')); });
    ed.addEventListener('paste', e => { // coller en texte propre (évite les styles de Word)
      const html = e.clipboardData.getData('text/html');
      if (!html) return;
      e.preventDefault();
      const d = document.createElement('div'); d.innerHTML = html;
      d.querySelectorAll('*').forEach(n => { [...n.attributes].forEach(a => { if (!['href', 'src', 'alt'].includes(a.name)) n.removeAttribute(a.name); }); });
      d.querySelectorAll('style,script,meta,link,o\\:p').forEach(n => n.remove());
      document.execCommand('insertHTML', false, d.innerHTML.replace(/<\/?(span|font)[^>]*>/g, ''));
    });
    wrap.closest('form').addEventListener('submit', sync);
  }

  /* ---------------------------------------------------------- Analyse SEO en direct */
  const seoBox = $('#seoLive');
  if (seoBox) {
    const form = seoBox.closest('form') || document.forms[0];
    const val = n => form.querySelector(`[name="${n}"]`)?.value || '';
    const site = seoBox.dataset.site;
    let timer;
    const serp = () => {
      const t = val('seo_title') || val('title') || 'Titre de l’analyse';
      const d = val('seo_description') || val('excerpt') || ($('#f-content')?.value || '').replace(/<[^>]+>/g, ' ').trim().slice(0, 158);
      $('#serpT').textContent = (t + seoBox.dataset.suffix).slice(0, 70);
      $('#serpD').textContent = d.slice(0, 160) || 'Ajoutez une méta-description.';
      $('#serpU').textContent = site + '/analyses/' + (val('slug') || slugify(val('title')) || '…');
    };
    const run = () => {
      clearTimeout(timer);
      timer = setTimeout(async () => {
        serp();
        const fd = new FormData();
        ['title', 'slug', 'excerpt', 'seo_title', 'seo_description', 'focus_keyword', 'cover_alt'].forEach(n => fd.append(n, val(n)));
        fd.append('content', $('#f-content')?.value || '');
        fd.append('has_cover', seoBox.dataset.cover || (form.querySelector('[name=cover]')?.files.length ? 1 : 0) || (val('cover_image_url') ? 1 : 0));
        const r = await fetch(seoBox.dataset.url, {method: 'POST', body: fd, headers: {'X-CSRF-TOKEN': csrf, 'Accept': 'application/json'}});
        if (!r.ok) return;
        const j = await r.json();
        const c = j.score >= 80 ? 'success' : j.score >= 50 ? 'warning' : 'danger';
        $('#seoScore').className = 'score score-' + c; $('#seoScore').textContent = j.score;
        $('#seoWords').textContent = j.words + ' mots · ' + Math.max(1, Math.ceil(j.words / 220)) + ' min de lecture';
        const ic = {good: 'check-circle-fill', warn: 'exclamation-circle-fill', bad: 'x-circle-fill'};
        $('#seoChecks').innerHTML = j.checks.map(x => `<li class="${x.level}"><i class="bi bi-${ic[x.level]}"></i><span>${x.msg}</span></li>`).join('');
      }, 500);
    };
    form.addEventListener('input', run); form.addEventListener('change', run); run();
  }

  /* ---------------------------------------------------------- Tri par glisser-déposer */
  const sortable = $('tbody[data-sortable]');
  if (sortable) {
    let drag = null;
    $$('tr', sortable).forEach(tr => {
      tr.draggable = true;
      tr.addEventListener('dragstart', () => { drag = tr; tr.classList.add('dragging'); });
      tr.addEventListener('dragend', () => {
        tr.classList.remove('dragging');
        fetch(sortable.dataset.sortable, {method: 'POST', headers: {'X-CSRF-TOKEN': csrf, 'Content-Type': 'application/json', 'Accept': 'application/json'},
          body: JSON.stringify({ids: $$('tr', sortable).map(r => +r.dataset.id)})})
          .then(r => { if (!r.ok) throw 0; }).catch(() => alert("Le nouvel ordre n'a pas été enregistré. Rechargez la page et réessayez."));
      });
      tr.addEventListener('dragover', e => {
        e.preventDefault(); if (!drag || drag === tr) return;
        const after = e.clientY > tr.getBoundingClientRect().top + tr.offsetHeight / 2;
        tr.parentNode.insertBefore(drag, after ? tr.nextSibling : tr);
      });
    });
  }
})();
