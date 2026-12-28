/* BOMOKO — script commun à toutes les pages (v4)
   Navigation · apparitions · filtres · formulaire en 3 étapes · carrousels · newsletter */
document.addEventListener('DOMContentLoaded', () => {
  const $ = s => document.querySelector(s), $$ = s => document.querySelectorAll(s);
  /* Version anglaise (Google Traduction) : la page est servie par *.translate.goog.
     Les formulaires visent l'adresse d'origine (data-endpoint) et « FR » ramène au site. */
  const translated = /\.translate\.goog$/.test(location.hostname);
  const post = form => fetch(translated ? form.dataset.endpoint : form.action, {method: 'POST', body: new FormData(form), headers: {'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest'}})
    .then(r => r.json().then(j => ({ok: r.ok, j})));
  if (translated) {
    const fr = $('[data-lang="fr"]'), en = $('[data-lang="en"]');
    if (fr && en) {
      fr.classList.remove('on'); fr.removeAttribute('aria-current'); en.classList.add('on'); en.setAttribute('aria-current', 'true');
      fr.addEventListener('click', e => { e.preventDefault(); e.stopImmediatePropagation(); (window.top || window).location.href = fr.dataset.home; }, true);
      en.addEventListener('click', e => e.preventDefault());
    }
  }
  const y = $('#year'); if (y) y.textContent = new Date().getFullYear();

  /* Navigation : fond au défilement, retour haut, lien actif (sections) */
  const nav = $('#nav'), toTop = $('#toTop'), wa = $('#waFloat'), readbar = $('#readbar');
  const hero = $('.hs'); const heroEnd = () => hero ? hero.offsetHeight * .75 : 300;
  const spySections = [...$$('[data-spy] section[id], [data-spy] [id].spy')];
  const spyLinks = $$('.subnav a, .side-nav a, .toc a');
  const onScroll = () => {
    const sy = scrollY;
    nav && nav.classList.toggle('scrolled', sy > 40);
    toTop && toTop.classList.toggle('show', sy > 700);
    wa && wa.classList.toggle('show', sy > heroEnd());   /* pas de chevauchement avec le carrousel */
    if (readbar) { const art = $('article.prose') || document.body; const r = art.getBoundingClientRect(); readbar.style.width = Math.min(Math.max(-r.top / (r.height - innerHeight) * 100, 0), 100) + '%'; }
    if (spySections.length) {
      let cur = ''; spySections.forEach(s => { if (s.getBoundingClientRect().top < 160) cur = s.id; });
      spyLinks.forEach(a => a.classList.toggle('active', a.getAttribute('href') === '#' + cur));
    }
  };
  addEventListener('scroll', onScroll, {passive:true}); onScroll();
  toTop && toTop.addEventListener('click', () => scrollTo({top:0, behavior:'smooth'}));
  $$('#menu .nav-link').forEach(a => a.addEventListener('click', () => window.bootstrap && bootstrap.Collapse.getInstance($('#menu'))?.hide()));

  /* Apparitions + compteurs */
  const io = new IntersectionObserver(es => es.forEach(e => {
    if (!e.isIntersecting) return;
    e.target.classList.add('in');
    e.target.querySelectorAll('.count').forEach(c => {
      const to = +c.dataset.to, t0 = performance.now();
      const tick = t => { const p = Math.min((t - t0) / 1500, 1); c.textContent = Math.round(to * (1 - Math.pow(1 - p, 3))); if (p < 1) requestAnimationFrame(tick); };
      requestAnimationFrame(tick);
    });
    io.unobserve(e.target);
  }), {threshold:.12});
  $$('.rv').forEach(el => io.observe(el));

  /* Filtres (références, analyses) + recherche */
  /* Plusieurs groupes de filtres peuvent viser la même grille : ils se cumulent */
  $$('[data-filter-group]').forEach((group, gi) => {
    const scope = $(group.dataset.filterGroup);
    scope._f ??= {}; scope._f[gi] = '*';
    const search = group.dataset.search ? $(group.dataset.search) : null;
    if (search) scope._search = search;
    const empty = scope.parentElement.querySelector('.empty-state');
    const apply = () => {
      const q = (scope._search?.value || '').toLowerCase().trim();
      let n = 0;
      scope.querySelectorAll('.filter-item').forEach(it => {
        const cats = it.dataset.cat.split(' ');
        const okCat = Object.values(scope._f).every(f => f === '*' || cats.includes(f));
        const okQ = !q || it.textContent.toLowerCase().includes(q);
        it.classList.toggle('hide', !(okCat && okQ)); if (okCat && okQ) n++;
      });
      if (empty) empty.style.display = n ? 'none' : 'block';
    };
    group.querySelectorAll('button').forEach(b => b.addEventListener('click', () => {
      group.querySelectorAll('button').forEach(x => { x.classList.toggle('on', x === b); x.setAttribute('aria-pressed', x === b); });
      scope._f[gi] = b.dataset.f; apply();
    }));
    search && search.addEventListener('input', apply);
  });

  /* Formulaire qualifiant en 3 étapes (modale et page Contact) */
  $$('.q-form').forEach(form => {
    let step = 1;
    const steps = form.querySelectorAll('.form-step'), dots = form.querySelectorAll('.step-dots span');
    const prev = form.querySelector('.q-prev'), next = form.querySelector('.q-next'), navq = form.querySelector('.q-nav');
    const show = n => {
      step = n;
      steps.forEach(s => s.classList.toggle('on', +s.dataset.step === n));
      dots.forEach((d, i) => d.classList.toggle('on', i < n));
      prev.style.visibility = n > 1 && n < 4 ? 'visible' : 'hidden';
      next.innerHTML = n === 3 ? 'Envoyer <i class="bi bi-send ms-1"></i>' : 'Continuer <i class="bi bi-arrow-right ms-1"></i>';
      navq.classList.toggle('d-none', n === 4);
    };
    next.addEventListener('click', () => {
      const fs = form.querySelector(`.form-step[data-step="${step}"]`);
      const fields = [...fs.querySelectorAll('[required]')];
      const ok = fields.every(f => f.type === 'radio' ? fs.querySelector(`[name="${f.name}"]:checked`) : f.checkValidity());
      fields.forEach(f => { if (f.type !== 'radio') f.classList.toggle('is-invalid', !f.checkValidity()); });
      if (!ok) { fs.animate([{transform:'translateX(-4px)'},{transform:'translateX(4px)'},{transform:'none'}],{duration:250}); return; }
      if (step < 3) return show(step + 1);
      /* Étape 3 → 4 : envoi au tableau de bord (route contact.store) */
      const err = form.querySelector('.q-error');
      err && err.classList.add('d-none');
      next.disabled = true; next.innerHTML = 'Envoi… <span class="spinner-border spinner-border-sm ms-1"></span>';
      post(form)
        .then(({ok, j}) => {
          if (!ok) throw new Error(j.message || (j.errors ? Object.values(j.errors)[0][0] : 'Envoi impossible.'));
          show(4); window.gtag && gtag('event', 'generate_lead', {form: form.id});
        })
        .catch(e => { if (err) { err.textContent = e.message || 'Envoi impossible, réessayez ou écrivez-nous sur WhatsApp.'; err.classList.remove('d-none'); } })
        .finally(() => { next.disabled = false; if (step === 3) show(3); });
    });
    prev.addEventListener('click', () => show(step - 1));
    const modal = form.closest('.modal');
    modal && modal.addEventListener('hidden.bs.modal', () => { form.reset(); show(1); });
  });

  /* Rendez-vous : le visiteur propose un jour ouvré et une heure */
  $$('.rdv-form').forEach(form => {
    const date = form.querySelector('[name=date]'), btn = form.querySelector('button'), err = form.querySelector('.q-error');
    const checkDay = () => { const d = new Date(date.value + 'T00:00:00Z').getUTCDay(); date.setCustomValidity(date.value && (d === 0 || d === 6) ? 'week-end' : ''); };
    date.addEventListener('change', () => { checkDay(); date.classList.toggle('is-invalid', !date.checkValidity()); });
    form.addEventListener('submit', e => {
      e.preventDefault(); checkDay();
      const fields = [...form.querySelectorAll('[required]')];
      fields.forEach(f => f.classList.toggle('is-invalid', !f.checkValidity()));
      const bad = fields.find(f => !f.checkValidity());
      if (bad) return bad.focus();
      err.classList.add('d-none'); btn.disabled = true;
      post(form).then(({ok, j}) => {
        if (!ok) throw new Error(j.errors ? Object.values(j.errors)[0][0] : (j.message || 'Envoi impossible.'));
        const p = document.createElement('p'); p.className = 'rdv-ok'; p.setAttribute('role', 'status'); p.textContent = j.message; form.replaceWith(p);
        window.gtag && gtag('event', 'generate_lead', {form: 'rendez-vous'});
      }).catch(x => { err.textContent = x.message || 'Envoi impossible, réessayez ou écrivez-nous.'; err.classList.remove('d-none'); btn.disabled = false; });
    });
  });

  /* Carrousels d'en-tête : barres de progression, compteur, pause, clavier */
  const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
  $$('.hs .carousel').forEach(el => {
    const hs = el.closest('.hs');
    const items = el.querySelectorAll('.carousel-item');
    const bars = hs.querySelectorAll('.hs-bars button');
    const count = hs.querySelector('.hs-count b');
    const pauseBtn = hs.querySelector('.hs-pause');
    const interval = +el.dataset.bsInterval || 7000;
    if (!window.bootstrap || items.length < 2) return;
    const car = bootstrap.Carousel.getOrCreateInstance(el, {interval: reduce ? false : interval, pause: false, ride: reduce ? false : 'carousel', touch: true, keyboard: true});
    let anim = null, paused = reduce, ready = false;
    /* Économie de données : seule la photo de la diapositive suivante est chargée à l'avance */
    const warm = i => { const im = items[(i + items.length) % items.length].querySelector('img[loading="lazy"]'); if (im) im.loading = 'eager'; };
    hs.querySelector('.hs-controls')?.addEventListener('pointerenter', () => items.forEach((_, i) => warm(i)), {once: true});
    addEventListener('load', () => setTimeout(() => { ready = true; warm(1); }, 800));
    const run = i => {
      if (ready) { warm(i); warm(i + 1); }
      bars.forEach((b, k) => { b.classList.toggle('active', k === i); b.classList.toggle('done', k < i); b.setAttribute('aria-current', k === i); const f = b.querySelector('.fill'); f.getAnimations().forEach(a => a.cancel()); f.style.width = k < i ? '100%' : '0'; });
      if (count) count.textContent = String(i + 1).padStart(2, '0');
      const fill = bars[i]?.querySelector('.fill');
      if (!fill) return;
      anim = fill.animate([{width:'0%'},{width:'100%'}], {duration: interval, easing:'linear', fill:'forwards'});
      if (paused) anim.pause();
    };
    el.addEventListener('slide.bs.carousel', e => run(e.to));
    bars.forEach((b, k) => b.addEventListener('click', () => car.to(k)));
    hs.querySelector('.hs-prev')?.addEventListener('click', () => car.prev());
    hs.querySelector('.hs-next')?.addEventListener('click', () => car.next());
    const setPaused = p => {
      paused = p; p ? car.pause() : car.cycle(); p ? anim?.pause() : anim?.play();
      if (pauseBtn) { pauseBtn.innerHTML = p ? '<i class="bi bi-play-fill"></i>' : '<i class="bi bi-pause-fill"></i>'; pauseBtn.setAttribute('aria-label', p ? 'Relancer le diaporama' : 'Mettre le diaporama en pause'); }
    };
    pauseBtn?.addEventListener('click', () => setPaused(!paused));
    hs.addEventListener('mouseenter', () => { if (!paused) { car.pause(); anim?.pause(); } });
    hs.addEventListener('mouseleave', () => { if (!paused) { car.cycle(); anim?.play(); } });
    document.addEventListener('visibilitychange', () => { if (document.hidden) anim?.pause(); else if (!paused) anim?.play(); });
    run(0); if (reduce) setPaused(true);
  });

  /* Photo indisponible : on la retire et le fond brun de la charte prend le relais
     (pas d'attribut onerror dans le HTML, compatible avec la politique de sécurité CSP) */
  const drop = img => img.remove();
  $$('.ph-img img, .hs-media img, .thumb img').forEach(img => {
    img.addEventListener('error', () => drop(img), {once: true});
    /* image déjà en échec avant le chargement du script (les images différées ne sont pas concernées) */
    if (img.loading !== 'lazy' && img.complete && img.naturalWidth === 0) drop(img);
  });

  /* Newsletter */
  $$('.nl').forEach(f => f.addEventListener('submit', e => {
    e.preventDefault(); if (!f.checkValidity()) return;
    const btn = f.querySelector('button'); btn && (btn.disabled = true);
    post(f)
      .then(({ok, j}) => {
        if (!ok) throw new Error(j.errors ? Object.values(j.errors)[0][0] : (j.message || 'Inscription impossible.'));
        f.innerHTML = '<p class="mb-0 fw-semibold" style="color:var(--or)"><i class="bi bi-check-circle me-1"></i>' + (j.message || 'Merci, inscription confirmée.') + '</p>';
        window.gtag && gtag('event', 'sign_up', {method: 'newsletter'});
      })
      .catch(err => { btn && (btn.disabled = false); const inp = f.querySelector('input[type=email]'); inp.setCustomValidity(err.message); inp.reportValidity(); setTimeout(() => inp.setCustomValidity(''), 3000); });
  }));

  /* Copier le lien (article) */
  $$('[data-copy]').forEach(b => b.addEventListener('click', () => {
    navigator.clipboard?.writeText(location.href);
    b.innerHTML = '<i class="bi bi-check2"></i>'; setTimeout(() => b.innerHTML = '<i class="bi bi-link-45deg"></i>', 1800);
  }));
});
