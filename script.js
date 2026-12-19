// ── Sticky header on scroll ─────────────────────────────
const header = document.getElementById('main-header');
if (header) {
  window.addEventListener('scroll', () => {
    header.classList.toggle('scrolled', window.scrollY > 40);
  }, { passive: true });
}

// ── Hero bg subtle parallax + load animation ────────────
const heroBg = document.getElementById('hero-bg');
if (heroBg) {
  heroBg.style.backgroundImage =
    "url('https://images.unsplash.com/photo-1506744038136-46273834b3fb?auto=format&fit=crop&w=1800&q=80')";
  heroBg.style.backgroundSize = 'cover';
  heroBg.style.backgroundPosition = 'center';
  setTimeout(() => heroBg.classList.add('loaded'), 100);

  window.addEventListener('scroll', () => {
    const y = window.scrollY;
    heroBg.style.transform = `scale(1) translateY(${y * 0.25}px)`;
  }, { passive: true });
}

// ── Smooth scroll for nav (FIXED) ───────────────────────
document.querySelectorAll('a[href^="#"]').forEach(link => {
  link.addEventListener('click', e => {
    const href = link.getAttribute('href');

    // ✅ ignore invalid or empty links
    if (!href || href === '#' || href.length < 2) return;

    try {
      const target = document.querySelector(href);
      if (!target) return;

      e.preventDefault();
      const offset = 64;
      const top = target.getBoundingClientRect().top + window.scrollY - offset;
      window.scrollTo({ top, behavior: 'smooth' });
    } catch (err) {
      console.warn("Invalid selector:", href);
    }
  });
});
// ── Active nav link on scroll ───────────────────────────
const sections = document.querySelectorAll('section[id]');
const navLinks = document.querySelectorAll('nav a');

const observer = new IntersectionObserver(entries => {
  entries.forEach(entry => {
    if (entry.isIntersecting) {
      navLinks.forEach(a => {
        a.classList.toggle('active', a.getAttribute('href') === '#' + entry.target.id);
      });
    }
  });
}, { rootMargin: '-50% 0px -50% 0px' });

sections.forEach(s => observer.observe(s));

// ── Scroll reveal animations ────────────────────────────
const revealObserver = new IntersectionObserver(entries => {
  entries.forEach((entry, i) => {
    if (entry.isIntersecting) {
      setTimeout(() => {
        entry.target.classList.add('visible');
      }, i * 80);
      revealObserver.unobserve(entry.target);
    }
  });
}, { threshold: 0.1 });

document.querySelectorAll('.reveal').forEach(el => revealObserver.observe(el));

// ── Contact form handling ───────────────────────────────
const form = document.getElementById('contact-form');
const successMsg = document.getElementById('form-success');

if (form) {
  form.addEventListener('submit', e => {
    //e.preventDefault();
    const btn = form.querySelector('button[type="submit"]');
    btn.textContent = 'Sending…';
    btn.disabled = true;

    setTimeout(() => {
      form.style.display = 'none';
      if (successMsg) successMsg.classList.add('visible');
    }, 900);
  });
}

// ── Modal system ────────────────────────────────────────
function openModal(id) {
  const m = document.getElementById(id);
  if (m) { m.classList.add('open'); document.body.style.overflow = 'hidden'; }
}

function closeModal(id) {
  const m = document.getElementById(id);
  if (m) { m.classList.remove('open'); document.body.style.overflow = ''; }
}

document.getElementById('login-btn')?.addEventListener('click', e => {
  e.preventDefault();
  openModal('login-modal');
});

document.getElementById('register-btn')?.addEventListener('click', e => {
  e.preventDefault();
  openModal('register-modal');
});

// Close buttons
document.querySelectorAll('.modal-close').forEach(btn => {
  btn.addEventListener('click', () => closeModal(btn.dataset.close));
});

// Switch modals
document.querySelectorAll('.modal-switch').forEach(link => {
  link.addEventListener('click', e => {
    e.preventDefault();
    closeModal(link.dataset.close);
    setTimeout(() => openModal(link.dataset.open), 200);
  });
});

// Close backdrop
document.querySelectorAll('.modal-backdrop').forEach(backdrop => {
  backdrop.addEventListener('click', e => {
    if (e.target === backdrop) closeModal(backdrop.id);
  });
});

// ESC key close
document.addEventListener('keydown', e => {
  if (e.key === 'Escape') {
    document.querySelectorAll('.modal-backdrop.open')
      .forEach(m => closeModal(m.id));
  }
});

// Mobile menu
const menuToggle = document.getElementById('menu-toggle');
if (menuToggle) {
  menuToggle.addEventListener('click', () => {
    const nav = document.querySelector('nav ul');
    if (!nav) return;
    const open = nav.style.display === 'flex';
    nav.style.display = open ? 'none' : 'flex';
    nav.style.flexDirection = 'column';
    nav.style.position = 'absolute';
    nav.style.top = '64px';
    nav.style.left = '0';
    nav.style.right = '0';
    nav.style.background = 'rgba(26,46,30,0.97)';
    nav.style.padding = '1.5rem 2rem';
    nav.style.gap = '1.25rem';
  });
}

const isLoggedIn = document.body.dataset.logged === "true";

if (!isLoggedIn) {
  document.addEventListener('click', function(e) {

    const target = e.target.closest('a, button');
    if (!target) return;

    if (target.closest('#contact-form')) return;

    // allow login/register buttons
    if (target.id === 'login-btn' || target.id === 'register-btn') return;

    // allow inside modal
    if (target.closest('.modal')) return;

    // 🔥 block everything else
    e.preventDefault();
    openModal('login-modal');

  }, true);
}


// 🔥 AUTO OPEN LOGIN AFTER REGISTER
window.addEventListener('DOMContentLoaded', () => {
  const params = new URLSearchParams(window.location.search);

  if (params.get('login') === '1') {
    openModal('login-modal');
  }

  // clean URL
  if (window.location.search.includes('login')) {
    window.history.replaceState({}, document.title, window.location.pathname);
  }
});

// 🔥 CLEAR LOGIN FORM AFTER SUBMIT
const loginForm = document.getElementById('login-form');

if (loginForm) {
  loginForm.addEventListener('submit', () => {
    setTimeout(() => {
      loginForm.reset();
    }, 100);
  });
}

// 🔥 CLEAR REGISTER FORM AFTER SUBMIT
const registerForm = document.getElementById('register-form');

if (registerForm) {
  registerForm.addEventListener('submit', () => {
    setTimeout(() => {
      registerForm.reset();
    }, 100);
  });
}

