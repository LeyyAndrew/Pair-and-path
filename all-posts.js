/* all-posts.js — Trail Log page */
document.addEventListener('DOMContentLoaded', function () {
  var $  = function (s, c) { return (c || document).querySelector(s); };
  var $$ = function (s, c) { return Array.prototype.slice.call((c || document).querySelectorAll(s)); };

  /* ── Header: solid after scrolling; mobile menu ── */
  var header = $('#main-header'), menuBtn = $('#menu-toggle');
  function onScroll() { header.classList.toggle('scrolled', window.scrollY > 40); }
  window.addEventListener('scroll', onScroll, { passive: true });
  onScroll();
  if (menuBtn) menuBtn.addEventListener('click', function () { header.classList.toggle('menu-open'); });
  $$('nav a', header).forEach(function (a) {
    a.addEventListener('click', function () { header.classList.remove('menu-open'); });
  });

  /* ── Hero slideshow ── */
  var slides = $$('.slide'), dots = $$('#dots button'), now = $('#now'), nowTitle = $('#now-title');
  var cur = 0, timer;
  function show(i) {
    if (!slides.length) return;
    cur = (i + slides.length) % slides.length;
    slides.forEach(function (s, n) { s.classList.toggle('on', n === cur); });
    dots.forEach(function (d, n) { d.classList.toggle('on', n === cur); });
    if (nowTitle) nowTitle.textContent = slides[cur].dataset.title;
    if (now) now.setAttribute('href', slides[cur].dataset.href);
  }
  function auto() { clearInterval(timer); if (slides.length > 1) timer = setInterval(function () { show(cur + 1); }, 6000); }
  dots.forEach(function (d, n) { d.addEventListener('click', function () { show(n); auto(); }); });
  show(0); auto();

  /* ── Post viewer overlay (post.php in an iframe) ── */
  var overlay = $('#post-overlay'), frame = $('#post-iframe');
  function openViewer(url) {
    frame.classList.remove('loaded');
    frame.onload = function () { requestAnimationFrame(function () { frame.classList.add('loaded'); }); };
    frame.src = url;
    overlay.classList.add('active');
    document.body.classList.add('overlay-open');
  }
  function closeViewer() {
    frame.classList.remove('loaded');
    setTimeout(function () {
      overlay.classList.remove('active');
      frame.onload = null;
      frame.src = 'about:blank';
      document.body.classList.remove('overlay-open');
    }, 300);
  }

  $$('[data-open]').forEach(function (el) {
    el.addEventListener('click', function (e) {
      if (e.metaKey || e.ctrlKey || e.shiftKey) return;
      var href = el.getAttribute('href');
      if (!href || href === '#') { e.preventDefault(); return; }
      e.preventDefault();
      openViewer(href);
    });
    var vid = $('video', el);
    if (vid) {
      el.addEventListener('mouseenter', function () { vid.play().catch(function () {}); });
      el.addEventListener('mouseleave', function () { vid.pause(); });
    }
  });
  overlay.addEventListener('click', function (e) { if (e.target === overlay) closeViewer(); });
  window.addEventListener('message', function (e) { if (e.data === 'closePostModal') closeViewer(); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && overlay.classList.contains('active')) closeViewer(); });

  /* ── Featured rail arrows ── */
  var rail = $('#rail');
  if (rail) {
    var first = $('.card', rail);
    var stepBy = function (dir) {
      var w = first ? first.getBoundingClientRect().width + 24 : 362;
      rail.scrollBy({ left: dir * w, behavior: 'smooth' });
    };
    $('#prev').addEventListener('click', function () { stepBy(-1); });
    $('#next').addEventListener('click', function () { stepBy(1); });
  }

  /* ── Search / filter ── */
  var search = $('#search-input'), heroSearch = $('#hero-search');
  var tiles = $$('.tile'), noMatch = $('#no-match'), count = $('#count');
  var note = $('#filter-note'), clearBtn = $('#clear');
  var chips = $$('.chips button'), activeCat = '';

  function applyFilter() {
    var q = (search.value || '').toLowerCase().trim();
    var shown = 0;
    tiles.forEach(function (t) {
      var ok = (!q || (t.dataset.title || '').indexOf(q) !== -1) &&
               (!activeCat || (t.dataset.cat || '') === activeCat);
      t.style.display = ok ? '' : 'none';
      if (ok) shown++;
    });
    count.textContent = shown;
    if (noMatch) noMatch.hidden = shown !== 0;
    var parts = [];
    if (activeCat) parts.push(' in ' + activeCat);
    if (q) parts.push(' matching “' + search.value.trim() + '”');
    note.textContent = parts.join('');
    clearBtn.hidden = !q && !activeCat;
  }

  if (search) {
    search.addEventListener('input', applyFilter);
    chips.forEach(function (chip) {
      chip.addEventListener('click', function () {
        activeCat = chip.dataset.cat || '';
        chips.forEach(function (c) { c.classList.toggle('on', c === chip); });
        applyFilter();
      });
    });
    clearBtn.addEventListener('click', function () {
      search.value = '';
      activeCat = '';
      chips.forEach(function (c) { c.classList.toggle('on', !c.dataset.cat); });
      applyFilter();
    });
    function heroGo() {
      search.value = heroSearch.value;
      applyFilter();
      document.getElementById('gallery').scrollIntoView({ behavior: 'smooth' });
    }
    $('#hero-go').addEventListener('click', heroGo);
    heroSearch.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); heroGo(); } });
  }
});