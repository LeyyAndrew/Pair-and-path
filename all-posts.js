/* all-posts.js — travel destinations page */
document.addEventListener('DOMContentLoaded', function () {
  var $  = function (s, c) { return (c || document).querySelector(s); };
  var $$ = function (s, c) { return Array.prototype.slice.call((c || document).querySelectorAll(s)); };

  /* ── Nav turns solid on scroll ── */
  var nav = $('#nav');
  function onScroll() { nav.classList.toggle('solid', window.scrollY > 60); }
  window.addEventListener('scroll', onScroll, { passive: true });
  onScroll();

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

  /* ── Photo viewer (post.php in an overlay) ── */
  var viewer = $('#viewer'), frame = $('#viewer-frame');
  function openViewer(url) { frame.src = url; viewer.hidden = false; document.body.style.overflow = 'hidden'; }
  function closeViewer()   { viewer.hidden = true; frame.src = 'about:blank'; document.body.style.overflow = ''; }

  $$('[data-open]').forEach(function (el) {
    el.addEventListener('click', function (e) {
      if (e.metaKey || e.ctrlKey || e.shiftKey) return;
      e.preventDefault();
      openViewer(el.getAttribute('href'));
    });
    var vid = $('video', el);
    if (vid) {
      el.addEventListener('mouseenter', function () { vid.play().catch(function () {}); });
      el.addEventListener('mouseleave', function () { vid.pause(); });
    }
  });
  window.addEventListener('message', function (e) { if (e.data === 'closePostModal') closeViewer(); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !viewer.hidden) closeViewer(); });

  /* ── Featured rail arrows ── */
  var rail = $('#rail');
  function step(dir) { rail.scrollBy({ left: dir * 362, behavior: 'smooth' }); }
  if (rail) {
    $('#prev').addEventListener('click', function () { step(-1); });
    $('#next').addEventListener('click', function () { step(1); });
  }

  /* ── Filtering: search box ── */
  var search = $('#search-input'), heroSearch = $('#hero-search');
  var tiles = $$('.tile'), noMatch = $('#no-match'), count = $('#count');
  var note = $('#filter-note'), clearBtn = $('#clear');

  function applyFilter() {
    var q = (search.value || '').toLowerCase().trim();
    var shown = 0;
    tiles.forEach(function (t) {
      var text = t.dataset.title || '';
      var okQ  = !q || text.indexOf(q) !== -1;
      var ok = okQ;
      t.style.display = ok ? '' : 'none';
      if (ok) shown++;
    });
    count.textContent = shown;
    if (noMatch) noMatch.hidden = shown !== 0;
    note.textContent = '';
    clearBtn.hidden = !q;
  }

  function goToGallery() { document.getElementById('gallery').scrollIntoView({ behavior: 'smooth' }); }

  if (search) {
    search.addEventListener('input', applyFilter);

    clearBtn.addEventListener('click', function () {
      search.value = '';
      applyFilter();
    });

    function heroGo() { search.value = heroSearch.value; applyFilter(); goToGallery(); }
    $('#hero-go').addEventListener('click', heroGo);
    heroSearch.addEventListener('keydown', function (e) { if (e.key === 'Enter') heroGo(); });
  }
});