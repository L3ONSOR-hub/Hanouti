/* Hanouti : comportements dynamiques (aucune dépendance hormis Bootstrap et Chart.js). */
(function () {
  'use strict';
  var $ = function (sel, root) { return (root || document).querySelector(sel); };
  var $$ = function (sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); };
  var csrf = function () { var m = $('meta[name="csrf-token"]'); return m ? m.content : ''; };

  /* ---------- Notifications éclair (toasts) ---------- */
  function toast(message, type) {
    var stack = $('#toasts');
    if (!stack || !message) return;
    var ok = !type || type === 'success' || type === 'info';
    var el = document.createElement('div');
    el.className = 'kz-toast ' + (type || 'success');
    el.setAttribute('role', ok ? 'status' : 'alert');
    var icon = document.createElement('i'); icon.className = 'bi ' + (ok ? 'bi-check-circle-fill' : 'bi-exclamation-triangle-fill');
    var text = document.createElement('span'); text.textContent = message;
    var close = document.createElement('button'); close.type = 'button'; close.setAttribute('aria-label', 'Fermer'); close.innerHTML = '<i class="bi bi-x-lg"></i>';
    var life = ok ? 4000 : 6500;
    var timerBar = document.createElement('b'); timerBar.className = 'kz-toast-timer'; timerBar.style.animationDuration = life + 'ms';
    el.append(icon, text, close, timerBar);
    stack.appendChild(el);
    var gone = false, left = life, started = Date.now(), timer;
    var remove = function () { if (gone) return; gone = true; clearTimeout(timer); el.classList.add('leaving'); setTimeout(function () { el.remove(); }, 300); };
    close.addEventListener('click', remove);
    // Survol : le compte à rebours se met en pause, le message reste lisible
    el.addEventListener('mouseenter', function () { clearTimeout(timer); left -= Date.now() - started; el.classList.add('paused'); });
    el.addEventListener('mouseleave', function () { started = Date.now(); el.classList.remove('paused'); timer = setTimeout(remove, Math.max(600, left)); });
    timer = setTimeout(remove, life);
  }
  window.hnToast = toast;
  var flash = $('#flash-data');
  if (flash) { try { var f = JSON.parse(flash.textContent); toast(f.message, f.type); } catch (e) { /* ignoré */ } }

  /* ---------- Requêtes POST AJAX (jeton CSRF inclus) ---------- */
  function send(url, formData) {
    return fetch(url, { method: 'POST', body: formData, credentials: 'same-origin',
      headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-Token': csrf() } })
      .then(function (r) { return r.json().then(function (d) { d.status = r.status; return d; }); });
  }

  /* ---------- Fenêtre de confirmation (formulaires avec data-confirm) ---------- */
  var pendingForm = null;
  document.addEventListener('submit', function (e) {
    var form = e.target;
    if (!form.dataset || !form.dataset.confirm || form.dataset.confirmed) return;
    e.preventDefault(); e.stopImmediatePropagation();
    var modalEl = $('#confirm-modal');
    if (!modalEl || !window.bootstrap) { if (window.confirm(form.dataset.confirm)) { form.dataset.confirmed = '1'; form.requestSubmit(); } return; }
    pendingForm = form;
    $('#confirm-text').textContent = form.dataset.confirm;
    bootstrap.Modal.getOrCreateInstance(modalEl).show();
  }, true);
  var okBtn = $('#confirm-ok');
  if (okBtn) okBtn.addEventListener('click', function () {
    if (!pendingForm) return;
    var form = pendingForm; pendingForm = null;
    bootstrap.Modal.getInstance($('#confirm-modal')).hide();
    form.dataset.confirmed = '1';
    form.requestSubmit();
    delete form.dataset.confirmed;
  });

  /* ---------- Panier AJAX ---------- */
  function updateBadge(count) {
    var b = $('#cart-badge'); if (!b) return;
    if (String(b.textContent).trim() !== String(count) && window.hnRoll) window.hnRoll(b, count); else b.textContent = count;
    b.classList.remove('bump'); void b.offsetWidth; b.classList.add('bump');
  }
  function refreshCartPage(d) {
    var content = $('#cart-content'); if (!content) return;
    $$('[data-line]', content).forEach(function (line) {
      var info = d.lines && d.lines[line.dataset.line];
      if (!info) { if (window.hnCollapse) window.hnCollapse(line); else { line.classList.add('removing'); setTimeout(function () { line.remove(); }, 250); } return; }
      var sub = $('[data-sub]', line); if (sub) set(sub, info.sub);
      var qty = $('.qty-stepper input[type="number"]', line); if (qty) qty.value = info.qty;
    });
    // Montants : défilement doux de l'ancienne à la nouvelle valeur (voir hnTween plus bas)
    function set(el, v) { if (typeof el === 'string') el = $(el); if (!el) return; if (window.hnTween) window.hnTween(el, v); else el.textContent = v; }
    set('#sum-count', d.count); set('#sum-total', d.total); set('#sum-vat', d.vat);
    if (d.empty) setTimeout(function () { content.hidden = true; var empty = $('#cart-empty'); if (empty) empty.hidden = false; }, 420);
  }
  document.addEventListener('submit', function (e) {
    var form = e.target;
    if (!form.matches || !form.matches('form[data-ajax-cart]')) return;
    e.preventDefault();
    var btn = $('button[type="submit"], button:not([type])', form);
    var original = btn ? btn.innerHTML : '';
    if (btn) btn.classList.add('is-loading');
    send(form.getAttribute('action') || 'cart.php', new FormData(form)).then(function (d) {
      if (d.status === 401 && d.login) { window.location.href = d.login; return; }
      if (typeof d.count !== 'undefined') updateBadge(d.count);
      refreshCartPage(d);
      toast(d.message, d.type || (d.ok ? 'success' : 'warning'));
      if (btn && d.ok && form.querySelector('[name="action"][value="add"]')) {
        btn.classList.add('added'); btn.innerHTML = '<i class="bi bi-check2 me-2"></i>Ajouté';
        setTimeout(function () { btn.classList.remove('added'); btn.innerHTML = original; }, 1600);
      }
    }).catch(function () { toast('Connexion impossible. Réessayez.', 'danger'); })
      .then(function () { if (btn) btn.classList.remove('is-loading'); });
  });

  /* ---------- Sélecteur de quantité ---------- */
  var qtyTimer;
  document.addEventListener('click', function (e) {
    var b = e.target.closest('.qty-stepper [data-step]'); if (!b) return;
    var input = $('input[type="number"]', b.closest('.qty-stepper'));
    var min = parseInt(input.min || '1', 10), max = parseInt(input.max || '99', 10);
    input.value = Math.min(max, Math.max(min, (parseInt(input.value, 10) || min) + parseInt(b.dataset.step, 10)));
    input.dispatchEvent(new Event('change', { bubbles: true }));
  });
  document.addEventListener('change', function (e) {
    if (!e.target.matches || !e.target.matches('.qty-stepper input[type="number"]')) return;
    var form = e.target.closest('form');
    var act = form && form.querySelector('[name="action"]');
    if (act && act.value === 'update') { clearTimeout(qtyTimer); qtyTimer = setTimeout(function () { form.requestSubmit(); }, 350); }
  });

  /* ---------- Catalogue : recherche, tri et filtres sans rechargement ---------- */
  (function () {
    var form = $('#filters'), box = $('#catalog'); if (!form || !box) return;
    var timer, controller;
    function params() {
      var sp = new URLSearchParams();
      new FormData(form).forEach(function (v, k) { if (v !== '') sp.append(k, v); });
      return sp;
    }
    function load(sp) {
      if (controller) controller.abort();
      controller = new AbortController();
      var q = new URLSearchParams(sp); q.set('partial', '1');
      box.classList.add('loading');
      box.style.minHeight = box.offsetHeight + 'px';   // hauteur figée : la page ne saute pas pendant le chargement
      fetch('index.php?' + q.toString(), { signal: controller.signal, headers: { 'X-Requested-With': 'XMLHttpRequest' } })
        .then(function (r) { return r.text(); })
        .then(function (html) {
          box.innerHTML = html; box.classList.remove('loading');
          setTimeout(function () { box.style.minHeight = ''; }, 650);
          history.replaceState(null, '', (sp.toString() ? '?' + sp.toString() : location.pathname) + '#collection');
        })
        .catch(function (err) { if (err.name !== 'AbortError') { box.classList.remove('loading'); box.style.minHeight = ''; toast('Chargement impossible. Réessayez.', 'danger'); } });
    }
    function debounced() { clearTimeout(timer); timer = setTimeout(function () { load(params()); }, 300); }
    Array.prototype.forEach.call(form.elements, function (el) {
      if (!el.name || el.type === 'hidden' || el.type === 'submit') return;
      el.addEventListener(el.type === 'search' || el.type === 'number' || el.type === 'text' ? 'input' : 'change', debounced);
    });
    form.addEventListener('submit', function (e) { e.preventDefault(); clearTimeout(timer); load(params()); });
    function setCategory(id) {
      form.elements.c.value = id || '';
      $$('.pill[data-cat]', form).forEach(function (p) { p.classList.toggle('active', p.dataset.cat === String(id || '')); });
    }
    $$('.pill[data-cat]', form).forEach(function (p) {
      p.addEventListener('click', function (e) { e.preventDefault(); setCategory(p.dataset.cat); load(params()); });
    });
    document.addEventListener('click', function (e) {
      var reset = e.target.closest('[data-reset-filters]');
      if (reset) {
        e.preventDefault();
        Array.prototype.forEach.call(form.elements, function (el) {
          if (el.type === 'checkbox') el.checked = false;
          else if (el.tagName === 'SELECT') el.value = 'new';
          else if (el.type !== 'submit' && el.name) el.value = '';
        });
        setCategory(''); load(new URLSearchParams());
        return;
      }
      var link = e.target.closest('#catalog .page-link');
      if (link && link.getAttribute('href') && !link.closest('.disabled')) {
        e.preventDefault();
        load(new URLSearchParams(new URL(link.href, location.href).search));
        $('#collection').scrollIntoView({ behavior: 'smooth' });
      }
    });
  })();

  /* ---------- Notifications : compteur en direct et lecture AJAX ---------- */
  function setNotifBadge(n) {
    var b = $('#notif-badge'); if (!b) return;
    b.textContent = n; b.hidden = !n;
  }
  if (document.body.dataset.auth === '1') {
    var lastCount = parseInt(($('#notif-badge') || {}).textContent || '0', 10) || 0;
    setInterval(function () {
      if (document.hidden) return;
      fetch('notifications.php?count=1', { credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
        .then(function (r) { return r.ok ? r.json() : null; })
        .then(function (d) {
          if (!d) return;
          if (d.count > lastCount) toast('Vous avez ' + (d.count - lastCount) + ' nouvelle(s) notification(s).', 'info');
          lastCount = d.count; setNotifBadge(d.count);
        }).catch(function () {});
    }, 30000);
  }
  document.addEventListener('submit', function (e) {
    var form = e.target;
    if (!form.matches || !form.matches('form[data-ajax-notif]')) return;
    e.preventDefault();
    send('notifications.php', new FormData(form)).then(function (d) {
      if (!d.ok) return;
      setNotifBadge(d.count);
      if (form.dataset.ajaxNotif === 'all') $$('.notif.unread').forEach(function (n) { n.classList.remove('unread'); var f = $('form', n); if (f) f.remove(); });
      else { var n = form.closest('.notif'); n.classList.remove('unread'); form.remove(); }
    });
  });

  /* ---------- Formulaires : chargement, mots de passe, téléphone ---------- */
  document.addEventListener('submit', function (e) {
    var form = e.target;
    if (e.defaultPrevented || !form.matches || form.matches('[data-ajax-cart],[data-ajax-notif]')) return;
    var btn = $('button[data-submit-label]', form); if (!btn) return;
    var delay = parseInt(btn.dataset.delay || '0', 10);
    btn.classList.add('is-loading'); btn.dataset.original = btn.innerHTML; btn.textContent = btn.dataset.submitLabel;
    if (delay) { e.preventDefault(); setTimeout(function () { form.submit(); }, delay); }
  });
  document.addEventListener('click', function (e) {
    var eye = e.target.closest('[data-toggle-password]'); if (!eye) return;
    var input = $('input', eye.parentNode), show = input.type === 'password';
    input.type = show ? 'text' : 'password';
    eye.innerHTML = '<i class="bi ' + (show ? 'bi-eye-slash' : 'bi-eye') + '"></i>';
  });
  document.addEventListener('input', function (e) {
    var input = e.target;
    if (input.matches && input.matches('[data-phone]')) input.value = input.value.replace(/\D/g, '').slice(0, 10);
    if (input.matches && input.matches('[data-strength]')) {
      var v = input.value, score = 0;
      if (v.length >= 8) score++;
      if (/[a-z]/.test(v) && /[A-Z]/.test(v)) score++;
      if (/\d/.test(v)) score++;
      if (/[^A-Za-z0-9]/.test(v) || v.length >= 14) score++;
      if (!v) score = 0;
      var wrap = input.closest('.mb-3, div') || input.parentNode;
      var meter = $('.strength', wrap.parentNode) || $('.strength', wrap);
      if (meter) meter.dataset.level = score;
      var label = $('.strength-text', wrap.parentNode) || $('.strength-text', wrap);
      if (label) label.textContent = v ? ['Trop court', 'Faible', 'Moyen', 'Bon', 'Excellent'][score] : '';
    }
  });

  /* ---------- Diaporama de l'accueil ---------- */
  (function () {
    var slides = $$('.hero-slide'), dots = $$('.hero-dots button');
    if (slides.length < 2) return;
    var current = 0, timer;
    function show(n) {
      slides[current].classList.remove('active'); dots[current].classList.remove('active');
      current = (n + slides.length) % slides.length;
      slides[current].classList.add('active'); dots[current].classList.add('active');
    }
    function start() { clearInterval(timer); timer = setInterval(function () { show(current + 1); }, 4500); }
    dots.forEach(function (dot, n) { dot.addEventListener('click', function () { show(n); start(); }); });
    start();
  })();

  /* ---------- Carte de démonstration : mise en forme, aperçu et contrôle (rien n'est envoyé au serveur) ---------- */
  (function () {
    var form = $('#card-form'); if (!form) return;
    var name = $('#card-name'), number = $('#card-number'), date = $('#card-date'), cvv = $('#card-cvv');
    function luhn(digits) {
      var sum = 0;
      for (var i = 0; i < digits.length; i++) {
        var d = Number(digits[digits.length - 1 - i]);
        if (i % 2) { d *= 2; if (d > 9) d -= 9; }
        sum += d;
      }
      return sum % 10 === 0;
    }
    function check() {
      var digits = number.value.replace(/\s/g, '');
      number.setCustomValidity(digits.length === 16 && luhn(digits) ? '' : 'Numéro de carte invalide (16 chiffres).');
      var m = /^(0[1-9]|1[0-2])\/(\d{2})$/.exec(date.value);
      var valid = m && new Date(2000 + Number(m[2]), Number(m[1]), 1) > new Date();
      date.setCustomValidity(valid ? '' : 'Date au format MM/AA, non expirée.');
    }
    form.addEventListener('input', function () {
      number.value = number.value.replace(/\D/g, '').slice(0, 16).replace(/(\d{4})(?=\d)/g, '$1 ');
      var d = date.value.replace(/\D/g, '').slice(0, 4);
      date.value = d.length > 2 ? d.slice(0, 2) + '/' + d.slice(2) : d;
      cvv.value = cvv.value.replace(/\D/g, '');
      $('#card-preview-number').textContent = number.value || '•••• •••• •••• ••••';
      $('#card-preview-name').textContent = name.value.toUpperCase() || 'NOM DU TITULAIRE';
      $('#card-preview-date').textContent = date.value || 'MM/AA';
      check();
    });
    check();
  })();

  /* ---------- Retour en haut ---------- */
  var top = $('#back-to-top');
  if (top) {
    // Apparition en fondu (classe .show) plutôt qu'un affichage brutal
    top.hidden = false;
    var topScroll = function () { var on = window.scrollY > 600; top.classList.toggle('show', on); top.tabIndex = on ? 0 : -1; top.setAttribute('aria-hidden', on ? 'false' : 'true'); };
    topScroll(); window.addEventListener('scroll', topScroll, { passive: true });
    top.addEventListener('click', function () { window.scrollTo({ top: 0, behavior: 'smooth' }); });
  }

  /* ---------- Administration ---------- */
  $$('select[data-autosubmit]').forEach(function (s) { s.addEventListener('change', function () { s.form.submit(); }); });

  var productModal = $('#product-modal');
  if (productModal) {
    var f = $('#product-form'), preview = $('#img-preview');
    var fill = function (p) {
      p = p || { id: 0, nom: '', description: '', prix: '', category_id: '', stock: '', seuil_alerte: 5, image: '' };
      f.elements.id.value = p.id;
      f.elements.a.value = p.id ? 'prod_edit' : 'prod_add';
      ['nom', 'description', 'prix', 'stock', 'seuil_alerte', 'image'].forEach(function (k) { f.elements[k].value = p[k] == null ? '' : p[k]; });
      f.elements.category_id.value = p.category_id || '0';
      f.elements.photo.value = '';
      $('#product-modal-title').textContent = p.id ? 'Modifier le produit' : 'Nouveau produit';
      preview.hidden = !p.image; preview.src = p.image || '';
    };
    document.addEventListener('click', function (e) {
      var edit = e.target.closest('[data-edit-product]'), add = e.target.closest('[data-new-product]');
      if (!edit && !add) return;
      fill(edit ? JSON.parse(edit.dataset.editProduct) : null);
      bootstrap.Modal.getOrCreateInstance(productModal).show();
    });
    f.elements.image.addEventListener('input', function () { preview.hidden = !f.elements.image.value; preview.src = f.elements.image.value; });
    f.elements.photo.addEventListener('change', function () {
      var file = f.elements.photo.files[0];
      if (file) { preview.hidden = false; preview.src = URL.createObjectURL(file); }
    });
  }

  var dataEl = $('#chart-data');
  if (dataEl && window.Chart) {
    var d = JSON.parse(dataEl.textContent);
    var gold = '#c9a24b', dark = '#0f6b57';
    Chart.defaults.font.family = "'DM Sans', system-ui, sans-serif";
    Chart.defaults.color = '#68645d';
    new Chart($('#chart-revenue'), {
      data: {
        labels: d.days.labels,
        datasets: [
          { type: 'bar', label: 'Chiffre d’affaires (MAD)', data: d.days.revenue, backgroundColor: gold, borderRadius: 3, yAxisID: 'y' },
          { type: 'line', label: 'Commandes', data: d.days.orders, borderColor: dark, backgroundColor: dark, tension: .3, pointRadius: 3, yAxisID: 'y1' }
        ]
      },
      options: { maintainAspectRatio: false, interaction: { mode: 'index', intersect: false },
        scales: { y: { beginAtZero: true, grid: { color: '#eee9de' } }, y1: { beginAtZero: true, position: 'right', grid: { display: false }, ticks: { precision: 0 } }, x: { grid: { display: false } } },
        plugins: { legend: { position: 'bottom' } } }
    });
    new Chart($('#chart-status'), {
      type: 'doughnut',
      data: { labels: d.status.labels, datasets: [{ data: d.status.values, backgroundColor: ['#c9a24b', '#3f8f7a', '#0f6b57', '#b3261e'], borderWidth: 2, borderColor: '#fffefa' }] },
      options: { maintainAspectRatio: false, cutout: '62%', plugins: { legend: { position: 'bottom' } } }
    });
    new Chart($('#chart-top'), {
      type: 'bar',
      data: { labels: d.top.labels, datasets: [{ label: 'Unités vendues', data: d.top.values, backgroundColor: dark, borderRadius: 3 }] },
      options: { indexAxis: 'y', maintainAspectRatio: false, plugins: { legend: { display: false } },
        scales: { x: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#eee9de' } }, y: { grid: { display: false } } } }
    });
  }

  /* ======================================================================
     Hanouti v6 : favoris, aperçu rapide, en-tête, compteurs, apparitions
     ====================================================================== */
  document.documentElement.classList.add('js');

  /* ---------- En-tête qui se compacte au défilement ---------- */
  var nav = $('.site-navbar');
  // Seuils différents pour compacter (> 48 px) et rétablir (< 8 px) : l'en-tête ne clignote pas autour du seuil
  if (nav) { var onScroll = function () { var y = window.scrollY; if (y > 48) nav.classList.add('scrolled'); else if (y < 8) nav.classList.remove('scrolled'); }; onScroll(); window.addEventListener('scroll', onScroll, { passive: true }); }

  /* ---------- Favoris (stockés dans le navigateur) ---------- */
  var FAV_KEY = 'hanouti:favs';
  function readFavs() { try { return JSON.parse(localStorage.getItem(FAV_KEY)) || []; } catch (e) { return []; } }
  function writeFavs(list) { try { localStorage.setItem(FAV_KEY, JSON.stringify(list)); } catch (e) { /* stockage indisponible */ } }
  function cardData(card) { return { id: card.dataset.id, name: card.dataset.name, price: card.dataset.price, img: card.dataset.img }; }
  function renderFavs() {
    var favs = readFavs();
    var badge = $('#fav-badge'); if (badge) { badge.textContent = favs.length; badge.hidden = !favs.length; }
    $$('.product-card[data-id]').forEach(function (card) {
      var on = favs.some(function (f) { return f.id === card.dataset.id; });
      var btn = $('[data-fav]', card); if (!btn) return;
      btn.classList.toggle('on', on); btn.setAttribute('aria-pressed', on);
      btn.setAttribute('aria-label', on ? 'Retirer des favoris' : 'Ajouter aux favoris');
    });
    var list = $('#fav-list'), empty = $('#fav-empty'); if (!list) return;
    list.textContent = '';
    favs.forEach(function (f) {
      var row = document.createElement('div'); row.className = 'fav-item';
      var img = document.createElement('img'); img.src = f.img; img.alt = '';
      var info = document.createElement('div'); var a = document.createElement('a'); a.href = 'product.php?id=' + encodeURIComponent(f.id); a.textContent = f.name;
      var price = document.createElement('small'); price.textContent = f.price + ' MAD'; info.append(a, price);
      var rm = document.createElement('button'); rm.type = 'button'; rm.setAttribute('aria-label', 'Retirer ' + f.name); rm.dataset.removeFav = f.id; rm.innerHTML = '<i class="bi bi-trash3"></i>';
      row.append(img, info, rm); list.appendChild(row);
    });
    if (empty) empty.hidden = favs.length > 0;
  }
  document.addEventListener('click', function (e) {
    var fav = e.target.closest('[data-fav]');
    if (fav) {
      var card = fav.closest('.product-card'), d = cardData(card), favs = readFavs();
      var i = favs.findIndex(function (f) { return f.id === d.id; });
      if (i >= 0) { favs.splice(i, 1); toast('Retiré des favoris.', 'info'); } else { favs.push(d); toast('Ajouté aux favoris.', 'success'); }
      writeFavs(favs); renderFavs(); return;
    }
    var rm = e.target.closest('[data-remove-fav]');
    if (rm) { writeFavs(readFavs().filter(function (f) { return f.id !== rm.dataset.removeFav; })); renderFavs(); }
  });
  var catalogBox = $('#catalog');
  if (catalogBox && window.MutationObserver) new MutationObserver(function () { renderFavs(); revealAll(); chips(); }).observe(catalogBox, { childList: true });
  renderFavs();

  /* ---------- Aperçu rapide ---------- */
  document.addEventListener('click', function (e) {
    var btn = e.target.closest('[data-quick]'); if (!btn || !window.bootstrap) return;
    var c = btn.closest('.product-card'), modalEl = $('#quick-modal'); if (!c || !modalEl) return;
    var stock = parseInt(c.dataset.stock, 10) || 0;
    $('#quick-img').src = c.dataset.img; $('#quick-img').alt = c.dataset.name;
    $('#quick-cat').textContent = c.dataset.cat; $('#quick-name').textContent = c.dataset.name;
    $('#quick-price').textContent = c.dataset.price; $('#quick-desc').textContent = c.dataset.desc;
    $('#quick-id').value = c.dataset.id; $('#quick-link').href = 'product.php?id=' + encodeURIComponent(c.dataset.id);
    var q = $('#quick-qty'); q.value = 1; q.max = Math.max(1, stock);
    $('#quick-stock').innerHTML = stock <= 0 ? '<span class="stock-label out">Épuisé</span>' : stock <= 5 ? '<span class="stock-label low">Plus que ' + stock + ' en stock</span>' : '<span class="stock-label">En stock</span>';
    $('#quick-form').hidden = stock <= 0;
    bootstrap.Modal.getOrCreateInstance(modalEl).show();
  });
  document.addEventListener('submit', function (e) {
    if (e.target.getAttribute('id') !== 'quick-form') return;   // form.id renverrait le champ name="id"
    setTimeout(function () { var m = $('#quick-modal'); if (m && window.bootstrap) { var inst = bootstrap.Modal.getInstance(m); if (inst) inst.hide(); } }, 500);
  });

  /* ---------- Tuiles de catégories : filtre sans quitter la page ---------- */
  document.addEventListener('click', function (e) {
    var tile = e.target.closest('[data-cat-tile]'); if (!tile) return;
    var pill = $('.pill[data-cat="' + tile.dataset.catTile + '"]'); if (!pill) return;
    e.preventDefault(); pill.click();
    var target = $('#collection'); if (target) target.scrollIntoView({ behavior: 'smooth' });
  });

  /* ---------- Pastilles des filtres actifs ---------- */
  function chips() {
    var form = $('#filters'), box = $('#catalog'); if (!form || !box) return;
    var old = $('#active-chips'); if (old) old.remove();
    var items = [];
    var q = $('input[name="q"]', document.body); if (q && q.value.trim()) items.push(['q', 'Recherche : ' + q.value.trim()]);
    ['min', 'max'].forEach(function (n) { var el = form.elements[n]; if (el && el.value !== '') items.push([n, (n === 'min' ? 'Dès ' : 'Jusqu’à ') + el.value + ' MAD']); });
    var st = form.elements.stock; if (st && st.checked) items.push(['stock', 'En stock']);
    if (!items.length) return;
    var wrap = document.createElement('div'); wrap.id = 'active-chips'; wrap.className = 'active-chips';
    items.forEach(function (it) { var b = document.createElement('button'); b.type = 'button'; b.dataset.clear = it[0]; b.innerHTML = '<span></span><i class="bi bi-x-lg"></i>'; b.firstChild.textContent = it[1]; wrap.appendChild(b); });
    box.parentNode.insertBefore(wrap, box);
  }
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-clear]'); if (!b) return;
    var form = $('#filters'), name = b.dataset.clear, el = name === 'q' ? $('input[name="q"]') : form.elements[name];
    if (!el) return;
    if (el.type === 'checkbox') el.checked = false; else el.value = '';
    el.dispatchEvent(new Event(el.type === 'checkbox' ? 'change' : 'input', { bubbles: true }));
  });
  document.addEventListener('input', function () { setTimeout(chips, 0); });
  document.addEventListener('change', function () { setTimeout(chips, 0); });

  /* ---------- Apparition douce au défilement ---------- */
  var io = 'IntersectionObserver' in window ? new IntersectionObserver(function (entries) {
    entries.forEach(function (en) { if (en.isIntersecting) { en.target.classList.add('in'); io.unobserve(en.target); } });
  }, { threshold: .08 }) : null;
  function revealAll() {
    $$('.product-card, .cat-tile, .trust-strip > div, .section-heading').forEach(function (el, i) {
      if (el.classList.contains('reveal')) return;
      el.classList.add('reveal'); el.style.transitionDelay = (i % 4) * 70 + 'ms';
      if (io) io.observe(el); else el.classList.add('in');
    });
  }
  revealAll();
})();

/* =====================================================================
   Hanouti v7 : animations (progression, cartes 3D, envol vers le panier, onde, parallaxe, loupe)
   ===================================================================== */
(function () {
  'use strict';
  var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var finePointer = window.matchMedia && window.matchMedia('(pointer: fine)').matches;

  /* ---------- Barre de progression du défilement ---------- */
  var bar = document.createElement('div'); bar.className = 'hn-progress'; document.body.appendChild(bar);
  var ticking = false;
  function progress() {
    var h = document.documentElement.scrollHeight - window.innerHeight;
    bar.style.transform = 'scaleX(' + (h > 0 ? Math.min(1, window.scrollY / h) : 0) + ')'; ticking = false;
  }
  window.addEventListener('scroll', function () { if (!ticking) { ticking = true; requestAnimationFrame(progress); } }, { passive: true });
  progress();

  if (reduce) return;

  /* ---------- Cartes produits : inclinaison 3D qui suit la souris ---------- */
  if (finePointer) {
    document.addEventListener('mousemove', function (e) {
      var card = e.target.closest && e.target.closest('.product-card'); if (!card) return;
      var r = card.getBoundingClientRect(), x = (e.clientX - r.left) / r.width, y = (e.clientY - r.top) / r.height;
      card.style.transform = 'perspective(900px) rotateX(' + ((0.5 - y) * 6).toFixed(2) + 'deg) rotateY(' + ((x - 0.5) * 8).toFixed(2) + 'deg) translateY(-6px)';
      card.style.setProperty('--mx', (x * 100).toFixed(1) + '%'); card.style.setProperty('--my', (y * 100).toFixed(1) + '%');
    });
    document.addEventListener('mouseout', function (e) {
      var card = e.target.closest && e.target.closest('.product-card');
      if (card && !card.contains(e.relatedTarget)) card.style.transform = '';
    });
  }

  /* ---------- Onde au clic sur les boutons ---------- */
  document.addEventListener('pointerdown', function (e) {
    var btn = e.target.closest && e.target.closest('.btn'); if (!btn || btn.disabled) return;
    var r = btn.getBoundingClientRect(), size = Math.max(r.width, r.height);
    var s = document.createElement('span'); s.className = 'hn-ripple';
    s.style.width = s.style.height = size + 'px';
    s.style.left = (e.clientX - r.left - size / 2) + 'px'; s.style.top = (e.clientY - r.top - size / 2) + 'px';
    btn.appendChild(s); setTimeout(function () { s.remove(); }, 650);
  });

  /* ---------- Ajout au panier : l'image du produit s'envole vers l'icône du panier ---------- */
  document.addEventListener('submit', function (e) {
    var form = e.target;
    if (!form.matches || !form.matches('form[data-ajax-cart]') || !form.querySelector('[name="action"][value="add"]')) return;
    var holder = form.closest('.product-card, .product-detail-grid, .modal-content');
    var img = holder && holder.querySelector('img');
    var cart = document.querySelector('.cart-link:not([href="notifications.php"])') || document.getElementById('cart-badge');
    if (!img || !cart) return;
    var a = img.getBoundingClientRect(), b = cart.getBoundingClientRect();
    var fly = img.cloneNode(); fly.className = 'hn-fly'; fly.removeAttribute('loading');
    fly.style.left = a.left + 'px'; fly.style.top = a.top + 'px'; fly.style.width = a.width + 'px'; fly.style.height = a.height + 'px';
    document.body.appendChild(fly);
    requestAnimationFrame(function () { requestAnimationFrame(function () {
      fly.style.transform = 'translate(' + (b.left + b.width / 2 - a.left - 20) + 'px,' + (b.top + b.height / 2 - a.top - 20) + 'px) rotate(18deg)';
      fly.style.width = '40px'; fly.style.height = '40px'; fly.style.opacity = '.2';
    }); });
    setTimeout(function () { fly.remove(); cart.classList.remove('hn-shake'); void cart.offsetWidth; cart.classList.add('hn-shake'); }, 820);
  }, true);

  /* ---------- Catalogue : cartes qui apparaissent en cascade après chaque recherche ---------- */
  var box = document.getElementById('catalog');
  function stagger() {
    if (!box) return;
    box.querySelectorAll('.product-card').forEach(function (c, i) { c.style.setProperty('--i', i); });
    box.classList.remove('catalog-enter'); void box.offsetWidth; box.classList.add('catalog-enter');
  }
  if (box && window.MutationObserver) new MutationObserver(function (m) { if (m.some(function (x) { return x.addedNodes.length; })) stagger(); }).observe(box, { childList: true });

  /* ---------- Accueil : parallaxe des produits à la une ---------- */
  var show = document.querySelector('.hero-showcase'), hero = document.querySelector('.hero-hn');
  if (show && hero && finePointer) {
    hero.addEventListener('mousemove', function (e) {
      var r = hero.getBoundingClientRect(), x = (e.clientX - r.left) / r.width - 0.5, y = (e.clientY - r.top) / r.height - 0.5;
      show.style.transform = 'translate(' + (x * 18).toFixed(1) + 'px,' + (y * 14).toFixed(1) + 'px)';
    });
    hero.addEventListener('mouseleave', function () { show.style.transform = ''; });
  }

  /* ---------- Fiche produit : loupe qui suit la souris ---------- */
  document.querySelectorAll('.detail-zoom').forEach(function (z) {
    z.addEventListener('mousemove', function (e) {
      var r = z.getBoundingClientRect();
      z.style.setProperty('--zx', ((e.clientX - r.left) / r.width * 100).toFixed(1) + '%');
      z.style.setProperty('--zy', ((e.clientY - r.top) / r.height * 100).toFixed(1) + '%');
    });
  });
})();

/* =====================================================================
   Hanouti v12 : fluidité (transitions de pages, chargement, montants animés,
   micro-interactions, formulaires). Aucune dépendance. Tout est désactivé
   ou réduit au strict nécessaire avec « prefers-reduced-motion ».
   ===================================================================== */
(function () {
  'use strict';
  var $ = function (sel, root) { return (root || document).querySelector(sel); };
  var $$ = function (sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); };
  var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var html = document.documentElement;
  var crossDocVT = 'onpagereveal' in window;          // transitions natives entre pages (Chrome, Edge, Safari récents)

  /* ---------- Barre de chargement (navigation, formulaires, requêtes AJAX) ---------- */
  var loadbar = document.createElement('div'); loadbar.className = 'hn-loadbar'; loadbar.setAttribute('aria-hidden', 'true');
  document.body.appendChild(loadbar);
  var pending = 0, showTimer, trickle, safety, value = 0;
  function paint(v) { value = v; loadbar.style.transform = 'scaleX(' + v + ')'; }
  var load = {
    start: function () {
      pending++;
      if (pending > 1) return;
      clearTimeout(showTimer); clearTimeout(safety);
      showTimer = setTimeout(function () {           // rien ne s'affiche pour une réponse quasi instantanée
        loadbar.classList.remove('done'); loadbar.classList.add('on'); document.body.classList.add('hn-busy'); paint(.08);
        requestAnimationFrame(function () { paint(.3); });
        clearInterval(trickle);
        trickle = setInterval(function () { if (value < .9) paint(value + (.9 - value) * .12); }, 260);
      }, 140);
      safety = setTimeout(load.reset, 9000);           // jamais bloquée (téléchargement, erreur réseau…)
    },
    done: function () {
      if (pending > 0) pending--;
      if (pending) return;
      clearTimeout(showTimer); clearInterval(trickle); clearTimeout(safety);
      if (!loadbar.classList.contains('on')) return;
      paint(1); loadbar.classList.add('done');
      setTimeout(function () { loadbar.classList.remove('on', 'done'); document.body.classList.remove('hn-busy'); paint(0); }, 380);
    },
    reset: function () { pending = 1; load.done(); }
  };
  window.hnLoad = load;
  if (window.fetch) {
    var nativeFetch = window.fetch;
    window.fetch = function (input) {
      var url = typeof input === 'string' ? input : (input && input.url) || '';
      var quiet = /[?&]count=1\b/.test(url);          // le compteur de notifications (toutes les 30 s) reste discret
      var p = nativeFetch.apply(this, arguments);
      if (!quiet) { load.start(); p.then(load.done, load.done); }
      return p;
    };
  }

  /* ---------- Transitions entre les pages ---------- */
  function samePath(u) { return u.pathname.replace(/index\.php$/, '') === location.pathname.replace(/index\.php$/, '') && u.search === location.search; }
  function internalLink(a, e) {
    if (!a || e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return false;
    var href = a.getAttribute('href');
    if (!href || href.charAt(0) === '#' || /^(mailto|tel|javascript):/i.test(href)) return false;
    if (a.target && a.target !== '_self') return false;
    if (a.hasAttribute('download') || a.dataset.bsToggle || a.hasAttribute('data-no-transition')) return false;
    var url = new URL(a.href, location.href);
    if (url.origin !== location.origin) return false;
    if (/invoice\.php|\.pdf$/i.test(url.pathname)) return false;          // facture PDF : pas de navigation de page
    if (samePath(url) && url.hash) return false;                         // ancre de la page courante
    return url;
  }
  // Image partagée : la photo du produit cliqué « glisse » jusqu'à la fiche produit
  function clearMorph() { $$('[data-hn-morph]').forEach(function (img) { img.style.viewTransitionName = ''; img.removeAttribute('data-hn-morph'); }); }
  function setMorph(img) { if (!img) return; clearMorph(); img.style.viewTransitionName = 'hn-product'; img.setAttribute('data-hn-morph', '1'); }
  document.addEventListener('click', function (e) {
    var a = e.target.closest && e.target.closest('a[href]');
    var url = internalLink(a, e); if (!url) return;
    if (!reduce && /product\.php$/.test(url.pathname)) {
      var holder = a.closest('.product-card, .hero-card, .cart-line, .fav-item');
      setMorph(holder && holder.querySelector('img'));
    }
    load.start();
    if (crossDocVT || reduce) return;                                    // le navigateur s'occupe du fondu
    // Repli pour les navigateurs sans transitions natives : court fondu de sortie puis navigation
    e.preventDefault();
    document.body.classList.add('hn-leaving');
    setTimeout(function () { location.href = url.href; }, 170);
  });
  // Formulaires classiques (connexion, commande…) : la barre de chargement démarre à l'envoi
  document.addEventListener('submit', function (e) {
    setTimeout(function () { if (!e.defaultPrevented && !e.target.matches('[data-ajax-cart],[data-ajax-notif],#filters')) load.start(); }, 0);
  });
  // Retour arrière (cache du navigateur) : on remet la page dans son état normal
  window.addEventListener('pageshow', function (e) {
    document.body.classList.remove('hn-leaving'); load.reset();
    if (e.persisted) clearMorph();
  });
  // Transition native à l'arrivée : on évite le double fondu et on prépare l'animation retour vers la carte produit
  window.addEventListener('pagereveal', function (e) {
    if (!e.viewTransition) return;
    html.classList.add('hn-vt');
    try {
      var from = navigation.activation && navigation.activation.from && new URL(navigation.activation.from.url);
      var m = from && /product\.php$/.test(from.pathname) && from.searchParams.get('id');
      if (m && !/product\.php$/.test(location.pathname)) {
        var card = $('.product-card[data-id="' + m + '"] img');
        if (card) { setMorph(card); e.viewTransition.finished.then(clearMorph, clearMorph); }
      }
    } catch (err) { /* API absente : simple fondu */ }
  });

  // Chrome / Edge : la fiche produit est préparée au survol d'un lien (affichage quasi instantané)
  if (HTMLScriptElement.supports && HTMLScriptElement.supports('speculationrules')) {
    var rules = document.createElement('script'); rules.type = 'speculationrules';
    rules.textContent = JSON.stringify({ prerender: [{ where: { or: [
      { href_matches: { pathname: '*/product.php' } }, { href_matches: { pathname: '*/index.php' } }, { href_matches: { pathname: '*/credits.php' } }
    ] }, eagerness: 'moderate' }] });
    document.head.appendChild(rules);
  }

  /* ---------- Montants qui défilent (panier, récapitulatif) ---------- */
  function parseNum(t) { var m = String(t).replace(/[\s\u00a0\u202f]/g, '').match(/-?\d+(?:,\d+)?/); return m ? parseFloat(m[0].replace(',', '.')) : NaN; }
  function fmt(n, decimals) {
    var parts = n.toFixed(decimals).split('.');
    parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, ' ');
    return parts.join(',');
  }
  window.hnTween = function (el, target) {
    target = String(target);
    var from = parseNum(el.textContent), to = parseNum(target);
    if (reduce || isNaN(from) || isNaN(to) || from === to) { el.textContent = target; return; }
    var tail = target.match(/^[\d\s\u00a0\u202f,.-]*\d(.*)$/);      // « 1 299,00 MAD » : on garde « MAD » et son espace
    var decimals = /,\d{2}/.test(target) ? 2 : 0, suffix = tail ? tail[1] : '';
    var t0 = performance.now(), dur = 520;
    el.classList.remove('hn-flash'); void el.offsetWidth; el.classList.add('hn-flash');
    cancelAnimationFrame(el._hnRaf);
    (function step(now) {
      var k = Math.min(1, (now - t0) / dur), ease = 1 - Math.pow(1 - k, 3);
      el.textContent = k < 1 ? fmt(from + (to - from) * ease, decimals) + suffix : target;
      if (k < 1) el._hnRaf = requestAnimationFrame(step);
    })(t0);
  };
  // Pastille du panier : le chiffre glisse vers le haut (ou le bas) au lieu de changer d'un coup
  window.hnRoll = function (el, value) {
    if (reduce) { el.textContent = value; return; }
    var up = (parseInt(value, 10) || 0) >= (parseInt(el.textContent, 10) || 0);
    el.classList.remove('roll-up', 'roll-down'); void el.offsetWidth;
    el.textContent = value; el.classList.add(up ? 'roll-up' : 'roll-down');
  };
  // Ligne du panier supprimée : elle se replie en douceur, les suivantes remontent sans saut
  window.hnCollapse = function (el) {
    if (reduce || !el.animate) { el.remove(); return; }
    var h = el.offsetHeight; el.style.overflow = 'hidden';
    var anim = el.animate([
      { height: h + 'px', opacity: 1, transform: 'none' },
      { height: h + 'px', opacity: 0, transform: 'translateX(28px)', offset: .45 },
      { height: '0px', opacity: 0, transform: 'translateX(28px)', paddingTop: '0px', paddingBottom: '0px', borderBottomWidth: '0px' }
    ], { duration: 420, easing: 'cubic-bezier(.2,.7,.2,1)', fill: 'forwards' });
    anim.onfinish = function () { el.remove(); };
  };

  /* ---------- Images : apparition douce une fois chargées ---------- */
  var IMG_SEL = '.product-image-wrap img, .cart-thumb img, .fav-item img, .credit-card img, .hero-card img';
  function prepImages(root) {
    if (reduce) return;
    $$(IMG_SEL, root).forEach(function (img) {
      if (img.dataset.hnImg) return; img.dataset.hnImg = '1';
      if (img.complete && img.naturalWidth) return;                     // déjà en cache : affichage immédiat
      img.classList.add('hn-fade');
      var done = function () { img.classList.add('is-loaded'); };
      img.addEventListener('load', done, { once: true }); img.addEventListener('error', done, { once: true });
      setTimeout(done, 5000);                                           // sécurité : jamais d'image invisible
    });
  }
  prepImages(document);
  if (window.MutationObserver) new MutationObserver(function (list) {
    list.forEach(function (m) { m.addedNodes.forEach(function (n) { if (n.nodeType === 1) prepImages(n.parentNode || n); }); });
  }).observe(document.body, { childList: true, subtree: true });

  /* ---------- Favoris : petite gerbe de particules sur le cœur ---------- */
  document.addEventListener('click', function (e) {
    var btn = e.target.closest && e.target.closest('[data-fav]');
    if (!btn || reduce || !btn.classList.contains('on') || !btn.animate) return;
    for (var i = 0; i < 8; i++) {
      var p = document.createElement('span'); p.className = 'hn-spark';
      var a = (Math.PI * 2 * i) / 8, d = 22 + (i % 2) * 8;
      btn.appendChild(p);
      p.animate([{ transform: 'translate(-50%,-50%) scale(1)', opacity: 1 },
                 { transform: 'translate(calc(-50% + ' + (Math.cos(a) * d).toFixed(1) + 'px), calc(-50% + ' + (Math.sin(a) * d).toFixed(1) + 'px)) scale(.2)', opacity: 0 }],
                { duration: 560, easing: 'cubic-bezier(.2,.7,.2,1)' }).onfinish = (function (el) { return function () { el.remove(); }; })(p);
    }
  });
  // Panneau des favoris : les articles arrivent les uns après les autres
  var favPanel = $('#fav-panel');
  if (favPanel) favPanel.addEventListener('show.bs.offcanvas', function () {
    $$('.fav-item', favPanel).forEach(function (it, i) { it.style.setProperty('--i', i); });
    favPanel.classList.remove('stagger'); void favPanel.offsetWidth; favPanel.classList.add('stagger');
  });

  /* ---------- Sélecteur de quantité : le chiffre réagit au clic ---------- */
  document.addEventListener('click', function (e) {
    var b = e.target.closest && e.target.closest('.qty-stepper [data-step]'); if (!b || reduce) return;
    var input = $('input[type="number"]', b.closest('.qty-stepper')); if (!input) return;
    var cls = b.dataset.step > 0 ? 'nudge-up' : 'nudge-down';
    input.classList.remove('nudge-up', 'nudge-down'); void input.offsetWidth; input.classList.add(cls);
  });

  /* ---------- Formulaires : champ invalide signalé, libellé actif, œil animé ---------- */
  var lastShake = 0;
  document.addEventListener('invalid', function (e) {
    var f = e.target; if (!f.classList) return;
    f.classList.add('hn-invalid');
    var now = Date.now();
    if (now - lastShake > 400) {                                        // un seul champ secoué à la fois (le premier)
      lastShake = now;
      if (!reduce) { f.classList.remove('hn-shake'); void f.offsetWidth; f.classList.add('hn-shake'); }
    }
    load.reset();
  }, true);
  document.addEventListener('input', function (e) {
    var f = e.target; if (!f.classList || !f.classList.contains('hn-invalid')) return;
    if (f.checkValidity()) f.classList.remove('hn-invalid');
  });
  document.addEventListener('animationend', function (e) { if (e.target.classList) e.target.classList.remove('hn-shake', 'nudge-up', 'nudge-down', 'roll-up', 'roll-down', 'hn-flash'); });
  document.addEventListener('click', function (e) {
    var eye = e.target.closest && e.target.closest('[data-toggle-password]'); if (!eye || reduce) return;
    eye.classList.remove('blink'); void eye.offsetWidth; eye.classList.add('blink');
  });

  /* ---------- Paiement : la carte se retourne pour le CVV, la marque s'allume ---------- */
  (function () {
    var card = $('.hn-card-flip'), cvv = $('#card-cvv'), number = $('#card-number'); if (!card || !cvv) return;
    var out = $('#card-preview-cvv');
    cvv.addEventListener('focus', function () { card.classList.add('flipped'); });
    cvv.addEventListener('blur', function () { card.classList.remove('flipped'); });
    cvv.addEventListener('input', function () { if (out) out.textContent = cvv.value ? cvv.value.replace(/./g, '•') : '•••'; });
    var visa = $('.hn-card-visa'), master = $('.hn-card-master');
    if (number) number.addEventListener('input', function () {
      var d = number.value.charAt(0);
      if (visa) visa.classList.toggle('on', d === '4');
      if (master) master.classList.toggle('on', d === '5' || d === '2');
      card.classList.toggle('is-visa', d === '4'); card.classList.toggle('is-master', d === '5' || d === '2');
    });
  })();

  /* ---------- Suivi de commande et étapes : l'avancement se dessine à l'apparition ---------- */
  var drawIO = 'IntersectionObserver' in window ? new IntersectionObserver(function (entries) {
    entries.forEach(function (en) { if (en.isIntersecting) { en.target.classList.add('drawn'); drawIO.unobserve(en.target); } });
  }, { threshold: .3 }) : null;
  $$('.track, .checkout-steps').forEach(function (el) {
    if (reduce || !drawIO) { el.classList.add('drawn'); return; }
    el.classList.add('will-draw'); drawIO.observe(el);
  });

  /* ---------- Ancres internes : défilement doux sous l'en-tête collant ---------- */
  document.addEventListener('click', function (e) {
    var a = e.target.closest && e.target.closest('a[href*="#"]'); if (!a || e.defaultPrevented || a.dataset.bsToggle) return;
    var url = new URL(a.href, location.href);
    if (!samePath(url) || !url.hash || url.hash.length < 2) return;
    var target = document.getElementById(decodeURIComponent(url.hash.slice(1))); if (!target) return;
    e.preventDefault();
    var navH = ($('.site-navbar') || { offsetHeight: 0 }).offsetHeight;
    window.scrollTo({ top: target.getBoundingClientRect().top + window.scrollY - navH - 12, behavior: reduce ? 'auto' : 'smooth' });
    history.replaceState(null, '', url.hash);
    var nav = $('#mainNav.show'); if (nav && window.bootstrap) bootstrap.Collapse.getOrCreateInstance(nav).hide();
  });
})();
