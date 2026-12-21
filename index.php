<?php session_start(); ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Pair &amp; Path | Two of us, one trail</title>
  <meta name="description" content="A travel and camping blog written by two people who explore together. Trail stories, campsite notes and honest guides.">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Great+Vibes&family=Fraunces:ital,opsz,wght@0,9..144,400;0,9..144,500;0,9..144,600;1,9..144,400&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
  <style>
    :root {
      --forest: #14302a;
      --moss: #2d5b4c;
      --gold: #e3a83b;
      --gold-d: #c98f26;
      --mist: #f3f6f2;
      --white: #ffffff;
      --ink: #14221f;
      --muted: #5d6c67;
      --line: #e1e7e1;
      --radius: 16px;
      --shadow: 0 10px 30px rgba(20, 48, 42, .10);
      --display: 'Fraunces', Georgia, serif;
      --body: 'Plus Jakarta Sans', system-ui, sans-serif;
      --wrap: 1180px;
    }
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
    html { scroll-behavior: smooth; scroll-padding-top: 80px; }
    body { font-family: var(--body); color: var(--ink); background: var(--white); line-height: 1.7; font-size: 1rem; -webkit-font-smoothing: antialiased; }
    body.overlay-open { overflow: hidden; }
    img, video { display: block; max-width: 100%; }
    a { color: inherit; }
    :focus-visible { outline: 3px solid var(--gold); outline-offset: 3px; }
    .wrap { max-width: var(--wrap); margin: 0 auto; }

    /* Buttons */
    .btn, .btn-login, .btn-register {
      display: inline-flex; align-items: center; justify-content: center; gap: .5rem;
      font: 600 .92rem var(--body); text-decoration: none; cursor: pointer;
      padding: .85rem 1.7rem; border-radius: 999px; border: 1.5px solid transparent;
      transition: background .2s, color .2s, border-color .2s, transform .2s;
    }
    .btn:hover { transform: translateY(-2px); }
    .btn-primary { background: var(--gold); color: var(--forest); }
    .btn-primary:hover { background: #efba57; }
    .btn-ghost { color: #fff; border-color: rgba(255,255,255,.55); background: rgba(255,255,255,.08); backdrop-filter: blur(6px); }
    .btn-ghost:hover { background: #fff; color: var(--forest); }
    .btn-dark { background: var(--forest); color: #fff; }
    .btn-dark:hover { background: var(--moss); }

    /* Header: transparent over the hero, solid after scrolling */
    #main-header {
      --h-fg: #fff;
      position: fixed; inset: 0 0 auto 0; z-index: 100; min-height: 76px;
      display: flex; align-items: center; justify-content: space-between; gap: 2rem;
      padding: .6rem clamp(1.25rem, 5vw, 3.5rem);
      color: var(--h-fg); background: transparent;
      transition: background .3s, box-shadow .3s, color .3s;
    }
    #main-header.scrolled, #main-header.menu-open {
      --h-fg: var(--ink); background: rgba(255,255,255,.96); backdrop-filter: blur(12px);
      box-shadow: 0 1px 0 var(--line), 0 8px 24px rgba(20,48,42,.06);
    }
    .logo { display: flex; align-items: center; gap: .65rem; text-decoration: none; }
    .logo-mark { height: 54px; width: auto; flex: none; color: inherit; overflow: visible; }
    .logo-text { font: 400 2.1rem/1 'Great Vibes', var(--display); letter-spacing: 0; }
    .logo-text em { font-style: normal; color: var(--gold); }

    nav ul { display: flex; gap: 2.2rem; list-style: none; }
    nav a { text-decoration: none; font-weight: 500; font-size: .93rem; padding: .35rem 0; border-bottom: 2px solid transparent; opacity: .9; transition: border-color .2s, opacity .2s; }
    nav a:hover, nav a.active { border-color: var(--gold); opacity: 1; }

    .header-actions { display: flex; align-items: center; gap: .6rem; }
    .header-user { font-size: .85rem; opacity: .8; }
    .btn-login { color: var(--h-fg); border-color: currentColor; padding: .55rem 1.2rem; font-size: .85rem; }
    .btn-login:hover { background: var(--h-fg); color: var(--forest); }
    #main-header.scrolled .btn-login:hover, #main-header.menu-open .btn-login:hover { color: #fff; }
    .btn-register { background: var(--gold); color: var(--forest); padding: .55rem 1.2rem; font-size: .85rem; }
    .btn-register:hover { background: #efba57; }

    .menu-toggle { display: none; background: none; border: 0; width: 42px; height: 42px; cursor: pointer; flex-direction: column; justify-content: center; align-items: center; gap: 5px; }
    .menu-toggle span { width: 22px; height: 2px; background: var(--h-fg); border-radius: 2px; }

    /* Hero */
    .hero { position: relative; min-height: 100svh; display: flex; align-items: center; padding: 8rem clamp(1.25rem, 6vw, 5rem) 6rem; color: #fff; overflow: hidden; }
    .hero-bg { position: absolute; inset: 0; background: url('https://images.unsplash.com/photo-1469474968028-56623f02e42e?auto=format&fit=crop&w=2000&q=80') center/cover; }
    .hero-overlay { position: absolute; inset: 0; background: linear-gradient(180deg, rgba(10,24,20,.55) 0%, rgba(10,24,20,.25) 40%, rgba(10,24,20,.8) 100%); }
    .hero-content { position: relative; max-width: var(--wrap); width: 100%; margin: 0 auto; }
    .hero-title { font: 500 clamp(3rem, 8vw, 6.4rem)/1.02 var(--display); letter-spacing: -.025em; max-width: 12ch; margin-bottom: 1.5rem; }
    .hero-title em { font-weight: 400; color: var(--gold); }
    .hero-sub { max-width: 54ch; font-size: 1.15rem; color: rgba(255,255,255,.88); margin-bottom: 2.4rem; }
    .hero-actions { display: flex; flex-wrap: wrap; gap: .9rem; }
    .hero-badge { position: absolute; right: clamp(1.25rem, 5vw, 4rem); bottom: 2.5rem; padding: 1rem 1.4rem; border: 1px solid rgba(255,255,255,.3); border-radius: var(--radius); background: rgba(255,255,255,.1); backdrop-filter: blur(10px); font-size: .82rem; text-align: center; }
    .hero-badge strong { display: block; font: 500 2rem/1.1 var(--display); }

    /* Sections */
    section { padding: clamp(4.5rem, 9vw, 7.5rem) clamp(1.25rem, 5vw, 3.5rem); }
    .section-header { max-width: var(--wrap); margin: 0 auto 3rem; display: flex; align-items: flex-end; justify-content: space-between; gap: 1.5rem; flex-wrap: wrap; }
    .section-label { font: 600 .85rem var(--body); color: var(--moss); margin-bottom: .6rem; display: flex; align-items: center; gap: .7rem; }
    .section-label::before { content: ''; width: 28px; height: 2px; background: var(--gold); }
    .section-title { font: 500 clamp(2rem, 4.2vw, 3.1rem)/1.1 var(--display); letter-spacing: -.02em; max-width: 20ch; }

    /* What you will find */
    .intro { background: var(--mist); padding-block: clamp(3.5rem, 6vw, 5rem); }
    .intro-grid { max-width: var(--wrap); margin: 0 auto; display: grid; grid-template-columns: repeat(3, 1fr); gap: 1.5rem; }
    .intro-item { background: #fff; border-radius: var(--radius); padding: 2rem; box-shadow: var(--shadow); }
    .intro-icon { width: 48px; height: 48px; border-radius: 12px; background: var(--forest); color: var(--gold); display: grid; place-items: center; margin-bottom: 1.2rem; }
    .intro-icon svg { width: 24px; height: 24px; stroke: currentColor; fill: none; stroke-width: 1.7; stroke-linecap: round; stroke-linejoin: round; }
    .intro-item h3 { font: 500 1.35rem/1.25 var(--display); margin-bottom: .5rem; }
    .intro-item p { color: var(--muted); font-size: .96rem; }

    /* Blog */
    .featured-post { position: relative; max-width: var(--wrap); margin: 0 auto 2.5rem; min-height: 460px; border-radius: 24px; overflow: hidden; color: #fff; display: flex; align-items: flex-end; box-shadow: var(--shadow); }
    .featured-img { position: absolute; inset: 0; }
    .featured-img img { width: 100%; height: 100%; object-fit: cover; }
    .featured-img::after { content: ''; position: absolute; inset: 0; background: linear-gradient(180deg, transparent 25%, rgba(10,24,20,.88)); }
    .featured-tag { position: absolute; top: 1.4rem; left: 1.4rem; z-index: 2; background: var(--gold); color: var(--forest); font-weight: 700; font-size: .78rem; padding: .35rem .9rem; border-radius: 999px; }
    .featured-body { position: relative; z-index: 1; padding: clamp(1.5rem, 4vw, 3rem); max-width: 760px; }
    .featured-eyebrow { color: var(--gold); font-size: .88rem; font-weight: 600; margin-bottom: .5rem; }
    .featured-title { font: 500 clamp(1.8rem, 3.6vw, 2.8rem)/1.12 var(--display); margin-bottom: .8rem; }
    .featured-excerpt { color: rgba(255,255,255,.85); }

    .blog-grid { max-width: var(--wrap); margin: 0 auto; display: grid; grid-template-columns: repeat(3, 1fr); gap: 2rem; }
    .blog-card { display: flex; flex-direction: column; background: #fff; border: 1px solid var(--line); border-radius: var(--radius); overflow: hidden; transition: box-shadow .3s, transform .3s; }
    .blog-card:hover { box-shadow: var(--shadow); transform: translateY(-4px); }
    .blog-card-img { position: relative; aspect-ratio: 4/3; background: var(--mist); overflow: hidden; }
    .blog-card-img img, .blog-card-img video { width: 100%; height: 100%; object-fit: cover; transition: transform .6s; }
    .blog-card:hover .blog-card-img img { transform: scale(1.05); }
    .card-category { position: absolute; top: .9rem; left: .9rem; background: rgba(255,255,255,.95); color: var(--forest); font-size: .75rem; font-weight: 700; padding: .25rem .8rem; border-radius: 999px; }
    .card-content { padding: 1.5rem 1.5rem 1.7rem; display: flex; flex-direction: column; gap: .55rem; flex: 1; }
    .card-meta { font-size: .82rem; color: var(--muted); }
    .card-content h3 { font: 500 1.4rem/1.25 var(--display); }
    .card-content p:not(.card-meta) { color: var(--muted); font-size: .95rem; }
    .read-more { margin-top: auto; padding-top: .8rem; font-weight: 600; font-size: .9rem; color: var(--moss); text-decoration: none; display: inline-flex; gap: .4rem; }
    .read-more::after { content: '→'; transition: transform .2s; }
    .read-more:hover { color: var(--forest); }
    .read-more:hover::after { transform: translateX(4px); }
    .empty-state { grid-column: 1/-1; text-align: center; color: var(--muted); padding: 3rem 0; }

    /* About */
    .about { background: var(--mist); }
    .about-inner { max-width: var(--wrap); margin: 0 auto; display: grid; grid-template-columns: 1fr 1fr; gap: clamp(2.5rem, 7vw, 6rem); align-items: center; }
    .about-image { position: relative; padding: 0 2.5rem 3rem 0; }
    .about-img-main { width: 100%; aspect-ratio: 4/5; object-fit: cover; border-radius: 24px; box-shadow: var(--shadow); }
    .about-img-second { position: absolute; right: 0; bottom: 0; width: 48%; aspect-ratio: 1; object-fit: cover; border-radius: 20px; border: 6px solid var(--mist); box-shadow: var(--shadow); }
    .about-text { color: var(--muted); max-width: 54ch; margin-top: 1.2rem; }
    .about-text:first-of-type { margin-top: 1.6rem; }
    .about-stats { display: grid; grid-template-columns: repeat(3, 1fr); gap: 1.2rem; margin-top: 2.5rem; }
    .stat-item { background: #fff; border-radius: 14px; padding: 1.2rem 1.1rem; box-shadow: var(--shadow); }
    .stat-number { font: 500 2.2rem/1 var(--display); color: var(--moss); }
    .stat-label { font-size: .82rem; color: var(--muted); margin-top: .5rem; line-height: 1.4; }

    /* Contact */
    .contact { position: relative; background: var(--forest); color: #fff; overflow: hidden; }
    .contact::before { content: ''; position: absolute; width: 520px; height: 520px; right: -160px; top: -200px; border-radius: 50%; background: radial-gradient(circle, rgba(227,168,59,.22), transparent 68%); }
    .contact-inner { position: relative; max-width: var(--wrap); margin: 0 auto; display: grid; grid-template-columns: 1fr 1.05fr; gap: clamp(2.5rem, 7vw, 6rem); align-items: center; }
    .contact .section-label { color: var(--gold); }
    .contact-tagline { color: rgba(255,255,255,.8); margin: 1.4rem 0 2rem; max-width: 44ch; }
    .contact-detail { display: flex; align-items: center; gap: .9rem; margin-bottom: 1rem; color: rgba(255,255,255,.9); }
    .contact-detail-icon { width: 42px; height: 42px; display: grid; place-items: center; border-radius: 50%; background: rgba(255,255,255,.1); }
    #contact-form { background: #fff; color: var(--ink); padding: clamp(1.5rem, 4vw, 2.5rem); border-radius: 24px; box-shadow: 0 24px 60px rgba(0,0,0,.25); }
    .form-group { margin-bottom: 1.15rem; }
    .form-group label { display: block; font-weight: 600; font-size: .85rem; margin-bottom: .4rem; }
    .form-group input, .form-group textarea { width: 100%; font: inherit; font-size: .95rem; padding: .85rem 1rem; border-radius: 10px; border: 1.5px solid var(--line); background: var(--mist); color: var(--ink); transition: border-color .2s, box-shadow .2s, background .2s; }
    .form-group input:focus, .form-group textarea:focus { outline: none; background: #fff; border-color: var(--moss); box-shadow: 0 0 0 4px rgba(45,91,76,.15); }
    #contact-form .btn { width: 100%; border: 0; background: var(--forest); color: #fff; }
    #contact-form .btn:hover { background: var(--moss); }
    .form-success { margin-top: 1.2rem; padding: 1.2rem 1.4rem; border-radius: 14px; background: rgba(255,255,255,.1); border: 1px solid rgba(227,168,59,.5); }
    .success-title { font: 500 1.25rem var(--display); }
    .success-text { color: rgba(255,255,255,.8); font-size: .95rem; }

    /* Footer */
    footer { background: #0d1f1b; color: rgba(255,255,255,.7); padding: 3.5rem clamp(1.25rem, 5vw, 3.5rem) 2rem; }
    .footer-inner { max-width: var(--wrap); margin: 0 auto; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1.5rem; }
    .footer-logo { display: flex; align-items: center; gap: .8rem; font: 400 2.3rem/1 'Great Vibes', var(--display); color: #fff; }
    .footer-logo .logo-mark { height: 64px; }
    .footer-logo em { font-style: normal; color: var(--gold); }
    .footer-links { display: flex; align-items: center; gap: 1.8rem; flex-wrap: wrap; }
    .footer-links a { text-decoration: none; font-size: .92rem; }
    .footer-links a:hover { color: var(--gold); }
    .footer-links a.footer-chat { display: inline-flex; align-items: center; gap: .5rem; padding: .55rem 1.3rem; border-radius: 999px; background: var(--gold); color: var(--forest); font-weight: 700; box-shadow: 0 6px 18px rgba(227,168,59,.25); transition: background .2s, transform .2s, box-shadow .2s; }
    .footer-links a.footer-chat:hover { background: #efba57; color: var(--forest); transform: translateY(-2px); box-shadow: 0 10px 24px rgba(227,168,59,.32); }
    .footer-chat svg { width: 18px; height: 18px; flex: none; }
    .footer-copy { max-width: var(--wrap); margin: 2.2rem auto 0; padding-top: 1.5rem; border-top: 1px solid rgba(255,255,255,.12); font-size: .82rem; }

    /* Modals (script.js adds .open) */
    .modal-backdrop { display: none; position: fixed; inset: 0; z-index: 500; align-items: center; justify-content: center; padding: 1rem; background: rgba(10,24,20,.7); backdrop-filter: blur(6px); }
    .modal-backdrop.open { display: flex; animation: fadeIn .25s ease; }
    @keyframes fadeIn { from { opacity: 0; } to { opacity: 1; } }
    .modal { width: min(440px, 100%); max-height: 94vh; overflow-y: auto; background: #fff; border-radius: 24px; box-shadow: 0 30px 80px rgba(0,0,0,.4); }
    .modal-header { position: relative; padding: 2.2rem 2.2rem 1.4rem; background: linear-gradient(135deg, var(--forest), var(--moss)); color: #fff; }
    .modal-eyebrow { color: var(--gold); font-size: .82rem; font-weight: 600; margin-bottom: .3rem; }
    .modal-title { font: 500 2rem/1.1 var(--display); }
    .modal-title em { font-weight: 400; color: var(--gold); }
    .modal-sub { color: rgba(255,255,255,.75); font-size: .93rem; margin-top: .4rem; }
    .modal-close { position: absolute; top: 1rem; right: 1rem; width: 36px; height: 36px; border-radius: 50%; border: 0; background: rgba(255,255,255,.15); color: #fff; cursor: pointer; }
    .modal-close:hover { background: rgba(255,255,255,.3); }
    .modal-body { padding: 1.8rem 2.2rem 2.2rem; }
    .modal-options { display: flex; justify-content: space-between; font-size: .86rem; margin-bottom: 1.4rem; }
    .checkbox-label { display: flex; gap: .4rem; align-items: center; color: var(--muted); }
    .forgot-link, .modal-link { color: var(--moss); font-weight: 600; }
    .modal-btn { width: 100%; background: var(--forest); color: #fff; border: 0; }
    .modal-btn:hover { background: var(--moss); }
    .modal-footer-text { text-align: center; margin-top: 1.3rem; font-size: .9rem; color: var(--muted); }

    /* Post viewer overlay */
    #post-overlay { display: none; position: fixed; inset: 0; z-index: 9999; background: rgba(10,24,20,.78); backdrop-filter: blur(6px); align-items: center; justify-content: center; }
    #post-overlay.active { display: flex; }
    #post-iframe { display: block; width: min(96vw, 1060px); height: min(92vh, 680px); border: 0; border-radius: 20px; background: #fff; box-shadow: 0 30px 80px rgba(0,0,0,.55); opacity: 0; transform: translateY(20px) scale(.97); transition: opacity .3s, transform .3s; }
    #post-iframe.loaded { opacity: 1; transform: none; }

    /* Responsive */
    @media (max-width: 960px) {
      #main-header { flex-wrap: wrap; gap: 0; }
      .menu-toggle { display: flex; }
      nav, .header-actions { display: none; width: 100%; }
      #main-header.menu-open nav { display: block; }
      #main-header.menu-open .header-actions { display: flex; padding: .5rem 0 1.2rem; }
      nav ul { flex-direction: column; gap: 0; padding-top: .5rem; }
      nav a { display: block; padding: .8rem 0; border-bottom: 1px solid var(--line); }
      .intro-grid, .blog-grid { grid-template-columns: repeat(2, 1fr); }
      .about-inner, .contact-inner { grid-template-columns: 1fr; }
      .hero-badge { display: none; }
    }
    @media (max-width: 640px) {
      .intro-grid, .blog-grid { grid-template-columns: 1fr; }
      .about-stats { grid-template-columns: 1fr; }
      .hero-actions .btn { width: 100%; }
      .featured-post { min-height: 380px; }
    }
    @media (prefers-reduced-motion: reduce) {
      html { scroll-behavior: auto; }
      *, *::before, *::after { transition: none !important; animation: none !important; }
    }
  </style>
  <style>
    /* Phone and tablet menu */
    @media (max-width: 960px) {
      #main-header { --h-fg: var(--ink); background: #fff !important; box-shadow: 0 1px 0 var(--line); flex-wrap: wrap; align-content: flex-start; justify-content: space-between; gap: 0; padding: .6rem 1rem; max-height: 100dvh; overflow-y: auto; }
      #main-header .logo { order: 1; min-height: 56px; }
      #main-header .logo-mark { height: 46px; }
      #main-header .logo-text { font-size: 1.8rem; }
      #main-header .menu-toggle { order: 2; display: flex; width: 48px; height: 48px; }
      #main-header nav, #main-header .header-actions { display: none; flex: 0 0 100%; background: #fff !important; }
      #main-header.menu-open nav { display: block; order: 3; border-top: 1px solid var(--line); margin-top: .6rem; }
      #main-header.menu-open .header-actions { display: flex; order: 4; flex-wrap: wrap; justify-content: center; gap: .7rem; padding: 1rem 0 .6rem; }
      #main-header nav ul { flex-direction: column; gap: 0; padding: 0; }
      #main-header nav a { display: block; padding: .9rem .25rem; font-size: 1rem; color: var(--ink); opacity: 1; border-bottom: 1px solid var(--line); }
      #main-header nav a.active { color: var(--moss); font-weight: 700; }
      #main-header .header-user { flex: 0 0 100%; order: -1; text-align: center; color: var(--muted); opacity: 1; }
      #main-header .header-actions a { flex: 1; min-height: 46px; color: var(--forest); }
      #main-header .header-actions .btn-login:hover { background: transparent; color: var(--forest); }
      .hero { padding-top: 7rem; }
    }
  </style>
  <style>
    /* Phone colors and readability */
    @media (max-width: 960px) {
      body { font-size: 1.05rem; line-height: 1.65; }
      .hero { min-height: 92svh; padding: 7rem 1.25rem 3rem; align-items: flex-end; }
      .hero-overlay { background: linear-gradient(180deg, rgba(27,39,71,.25), rgba(92,43,60,.45) 45%, rgba(27,22,45,.94)); }
      .hero-title { font-size: clamp(2.6rem, 12vw, 4rem); text-shadow: 0 2px 16px rgba(0,0,0,.4); }
      .hero-title em { color: #ffc56b; }
      .hero-sub { color: #fff; font-size: 1.08rem; }
      .btn-primary { background: linear-gradient(100deg, #ffc04d, #ff8a5b); color: #2b1a12; }
      section:not(.hero) { padding: 3.5rem 1.25rem; }
      .intro { background: #fff6e9; }
      .intro-item { border-top: 6px solid #f28a4b; }
      .intro-item:nth-child(2) { border-top-color: #3b8ec2; }
      .intro-item:nth-child(3) { border-top-color: #c85a7c; }
      .intro-item:nth-child(1) .intro-icon { background: #f28a4b; color: #fff; }
      .intro-item:nth-child(2) .intro-icon { background: #3b8ec2; color: #fff; }
      .intro-item:nth-child(3) .intro-icon { background: #c85a7c; color: #fff; }
      .intro-item p, .card-content p:not(.card-meta), .about-text { color: #3f4a52; font-size: 1.02rem; }
      .blog-section { background: #fff; }
      .section-label { color: #b4531f; }
      .section-header .btn-dark { width: 100%; background: #27476e; }
      .card-category { background: #ff8a5b; color: #2b1a12; }
      .read-more { color: #b4531f; }
      .about { background: #eaf4fb; }
      .about-img-second { border-color: #eaf4fb; }
      .stat-item:nth-child(1) .stat-number { color: #c4561c; }
      .stat-item:nth-child(2) .stat-number { color: #236c9e; }
      .stat-item:nth-child(3) .stat-number { color: #a83e62; }
      .contact { background: linear-gradient(165deg, #27476e, #6b3f68 60%, #a34f4a); }
      .contact .section-label { color: #ffd08a; }
      .contact-tagline { color: #fff; }
      #contact-form .btn { background: #b4531f; }
      footer { background: #1d2038; }
      #main-header nav a.active { color: #b4531f; border-bottom-color: #f28a4b; }
    }
  </style>

  <!-- Phone menu: a separate full-screen panel, matched to the main design -->
  <style>
    #pp-btn, #pp-menu { display: none; }
    @media (max-width: 960px) {
      #main-header, #main-header.scrolled, #main-header.menu-open { background: #fff !important; -webkit-backdrop-filter: none !important; backdrop-filter: none !important; max-height: none !important; overflow: visible !important; flex-wrap: nowrap !important; transition: none !important; }
      #main-header > nav, #main-header > .header-actions, #main-header > .menu-toggle { display: none !important; }

      /* Header trigger */
      #pp-btn { display: inline-flex; align-items: center; gap: .6rem; order: 5; border: 0; border-radius: 999px; padding: .7rem 1.15rem .7rem 1rem; background: var(--forest); color: #fff; font: 600 .9rem var(--body); cursor: pointer; }
      #pp-btn .pp-bars { display: grid; gap: 4px; }
      #pp-btn .pp-bars i { display: block; width: 16px; height: 2px; border-radius: 2px; background: var(--gold); }
      #pp-btn .pp-bars i:last-child { width: 10px; }

      /* Panel */
      #pp-menu.open {
        display: flex; flex-direction: column; position: fixed; inset: 0; z-index: 100000; overflow-y: auto;
        color: #fff; background:
          radial-gradient(120% 60% at 100% 0%, rgba(227,168,59,.16), transparent 60%),
          radial-gradient(90% 50% at 0% 100%, rgba(45,91,76,.9), transparent 70%),
          var(--forest);
        padding: max(1rem, env(safe-area-inset-top)) 1.5rem max(1.75rem, env(safe-area-inset-bottom));
        animation: ppIn .28s ease both;
      }
      #pp-menu .pp-top { display: flex; justify-content: space-between; align-items: center; min-height: 56px; margin-bottom: 1.25rem; }
      #pp-menu .pp-logo { display: flex; align-items: center; gap: .55rem; text-decoration: none; color: #fff; }
      #pp-menu .pp-mark { height: 42px; width: auto; color: #fff; overflow: visible; }
      #pp-menu .pp-logo-text { font: 400 1.8rem/1 'Great Vibes', var(--display); }
      #pp-menu .pp-logo-text em { font-style: normal; color: var(--gold); }
      #pp-close { display: grid; place-items: center; width: 46px; height: 46px; padding: 0; border-radius: 50%; border: 1.5px solid rgba(255,255,255,.35); background: rgba(255,255,255,.08); color: #fff; cursor: pointer; transition: background .2s, color .2s; }
      #pp-close:active { background: #fff; color: var(--forest); }

      #pp-menu .pp-label { font: 600 .72rem var(--body); letter-spacing: .18em; text-transform: uppercase; color: var(--gold); margin-bottom: .35rem; }
      #pp-menu .pp-links { display: flex; flex-direction: column; }
      #pp-menu .pp-link {
        display: flex; align-items: center; gap: 1rem; text-decoration: none; color: #fff;
        padding: 1.05rem .1rem; border-bottom: 1px solid rgba(255,255,255,.12);
        font: 500 1.75rem/1.15 var(--display); letter-spacing: -.01em;
        animation: ppUp .45s ease both;
      }
      #pp-menu .pp-link:nth-child(1) { animation-delay: .04s; }
      #pp-menu .pp-link:nth-child(2) { animation-delay: .09s; }
      #pp-menu .pp-link:nth-child(3) { animation-delay: .14s; }
      #pp-menu .pp-link:nth-child(4) { animation-delay: .19s; }
      #pp-menu .pp-link small { font: 600 .75rem var(--body); letter-spacing: .08em; color: var(--gold); min-width: 1.6rem; }
      #pp-menu .pp-link svg { margin-left: auto; width: 20px; height: 20px; color: rgba(255,255,255,.45); transition: transform .2s, color .2s; }
      #pp-menu .pp-link:active { color: var(--gold); }
      #pp-menu .pp-link:active svg { transform: translateX(4px); color: var(--gold); }

      /* Account area */
      #pp-menu .pp-foot { margin-top: auto; padding-top: 2rem; display: grid; gap: .7rem; }
      #pp-menu .pp-user { display: flex; align-items: center; gap: .75rem; margin-bottom: .4rem; padding: .7rem .85rem; border-radius: var(--radius); background: rgba(255,255,255,.07); border: 1px solid rgba(255,255,255,.1); color: rgba(255,255,255,.75); font-size: .85rem; line-height: 1.3; }
      #pp-menu .pp-user b { display: block; color: #fff; font-weight: 600; font-size: .95rem; overflow-wrap: anywhere; }
      #pp-menu .pp-avatar { flex: none; display: grid; place-items: center; width: 40px; height: 40px; border-radius: 50%; background: var(--gold); color: var(--forest); font: 600 1.1rem var(--display); }
      #pp-menu .pp-act { display: flex; align-items: center; justify-content: center; gap: .5rem; min-height: 52px; padding: .85rem 1.5rem; border-radius: 999px; border: 1.5px solid rgba(255,255,255,.45); background: rgba(255,255,255,.06); color: #fff; text-decoration: none; font: 600 .98rem var(--body); transition: background .2s, color .2s; }
      #pp-menu .pp-act:active { background: #fff; color: var(--forest); }
      #pp-menu .pp-primary { background: var(--gold); border-color: var(--gold); color: var(--forest); }
      #pp-menu .pp-primary:active { background: #efba57; border-color: #efba57; color: var(--forest); }
      #pp-menu .pp-out { border-color: transparent; background: transparent; color: rgba(255,255,255,.7); font-weight: 500; min-height: 46px; }
      #pp-menu .pp-out:active { background: rgba(255,255,255,.1); color: #fff; }

      body.pp-lock { overflow: hidden; }
    }
    @keyframes ppIn { from { opacity: 0; } to { opacity: 1; } }
    @keyframes ppUp { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: none; } }
    @media (prefers-reduced-motion: reduce) { #pp-menu.open, #pp-menu .pp-link { animation: none !important; } }
  </style>

  <style>
    /* Trail Log folders */
    .tl-folders { max-width: var(--wrap); margin: 0 auto 2.2rem; }
    .tl-folders-head { display: flex; align-items: baseline; justify-content: space-between; gap: 1rem; margin-bottom: .9rem; }
    .tl-folders-head h3 { font: 500 1.35rem var(--display); }
    .tl-folders-head span { font-size: .85rem; color: var(--muted); }
    .tl-folder-row { display: flex; gap: 1rem; overflow-x: auto; padding: .3rem .3rem 1rem; scroll-snap-type: x proximity; scrollbar-width: thin; }
    .tl-folder { position: relative; flex: none; width: 210px; height: 150px; scroll-snap-align: start; padding: 0; border: 0; border-radius: 18px; overflow: hidden; cursor: pointer; text-align: left; color: #fff; background: var(--forest); box-shadow: 0 6px 18px rgba(20,48,42,.12); transition: transform .25s, box-shadow .25s; font: inherit; }
    .tl-folder:hover { transform: translateY(-4px); box-shadow: var(--shadow); }
    .tl-folder img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; transition: transform .6s; }
    .tl-folder:hover img { transform: scale(1.06); }
    .tl-folder::after { content: ''; position: absolute; inset: 0; background: linear-gradient(180deg, rgba(10,24,20,.05) 25%, rgba(10,24,20,.85)); }
    .tl-folder-ico { position: absolute; top: .8rem; left: .8rem; z-index: 2; width: 34px; height: 34px; display: grid; place-items: center; border-radius: 10px; background: rgba(255,255,255,.95); color: var(--forest); }
    .tl-folder-ico svg { width: 18px; height: 18px; }
    .tl-folder-txt { position: absolute; left: 1rem; right: 1rem; bottom: .85rem; z-index: 2; }
    .tl-folder-name { display: block; font: 500 1.15rem/1.2 var(--display); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .tl-folder-count { display: block; font-size: .76rem; color: rgba(255,255,255,.8); }
    .tl-folder.all { background: linear-gradient(150deg, var(--forest), var(--moss)); }
    .tl-folder.all .tl-folder-ico { background: var(--gold); }
    .tl-folder.active { outline: 3px solid var(--gold); outline-offset: 2px; }
    .card-folder { position: absolute; top: .9rem; left: .9rem; display: inline-flex; align-items: center; gap: .35rem; max-width: calc(100% - 1.8rem); background: var(--gold); color: var(--forest); font-size: .75rem; font-weight: 700; padding: .25rem .8rem; border-radius: 999px; }
    .card-folder span { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .card-folder svg { flex: none; width: 13px; height: 13px; }
    @media (max-width: 640px) { .tl-folder { width: 170px; height: 128px; } }
    @media (max-width: 960px) { .card-folder { background: #ffd08a; } }
  </style>
</head>
<body data-logged="<?php echo isset($_SESSION['user']) ? 'true' : 'false'; ?>">

  <!-- Header -->
  <header id="main-header">
    <a href="#home" class="logo" aria-label="Pair and Path home">
      <svg class="logo-mark" viewBox="22 34 212 194" aria-hidden="true" focusable="false"><path d="M157.84 219.76Q156.24 219.76 155.76 219.2Q155.28 218.64 155.28 218.0Q158.16 217.52 160.88 213.76Q163.6 210.0 163.6 205.04Q163.6 197.2 158.48000000000002 189.92Q153.36 182.64 144.08 176.56Q134.8 170.48 122.4 166.07999999999998Q110.0 161.68 95.28 159.6Q89.84 167.28 83.04 173.76Q76.24000000000001 180.24 68.0 184.16000000000003Q59.760000000000005 188.08 50.16 188.08Q40.08 188.08 34.8 183.44Q29.52 178.8 29.52 172.72Q29.52 167.12 34.08 161.44Q38.64 155.76 48.0 152.0Q57.36 148.24 71.75999999999999 148.24Q82.80000000000001 148.24 94.16 150.16Q98.16 143.12 101.36 136.07999999999998Q104.56 129.04 106.96000000000001 122.8Q91.12 122.16 82.0 117.92Q72.88 113.68 69.03999999999999 107.28Q65.2 100.88 65.2 94.16Q65.2 85.67999999999999 70.32 78.08Q75.44 70.48 84.24 65.68Q93.03999999999999 60.879999999999995 103.92 60.879999999999995Q105.2 60.879999999999995 105.52000000000001 61.839999999999996Q105.84 62.8 105.84 63.44Q99.76 63.44 94.08000000000001 66.16Q88.4 68.88 83.92 73.44Q79.44 78.0 76.8 83.6Q74.16 89.2 74.16 95.12Q74.16 100.88 77.2 106.4Q80.24000000000001 111.92 87.60000000000001 115.6Q94.96000000000001 119.28 108.24 119.6Q109.68 115.92 110.72 112.80000000000001Q111.76 109.68 112.56 107.44Q116.4 95.92 120.80000000000001 84.56Q125.2 73.2 130.88 63.92Q136.56 54.64 144.4 49.04Q152.24 43.44 163.12 43.44Q170.16 43.44 174.07999999999998 47.44Q178.0 51.44 178.0 58.480000000000004Q178.0 65.36 174.8 73.6Q171.6 81.84 165.84 90.0Q160.08 98.16 152.24 105.2Q144.4 112.24000000000001 135.12 116.88Q125.84 121.52 115.60000000000001 122.64Q113.2 127.75999999999999 109.52000000000001 135.51999999999998Q105.84 143.28 100.72 151.44Q114.64 154.64 127.03999999999999 160.07999999999998Q139.44 165.52 148.95999999999998 172.48000000000002Q158.48 179.44 163.92000000000002 187.36Q169.36 195.28 169.36 203.12Q169.36 210.16 165.84 214.95999999999998Q162.32 219.76 157.84 219.76ZM163.12 51.599999999999994Q156.24 51.599999999999994 150.16 57.599999999999994Q144.07999999999998 63.599999999999994 138.56 73.44Q133.04000000000002 83.28 127.76000000000002 95.28Q122.48 107.28 117.2 119.12Q126.64 117.84 134.8 113.36Q142.96 108.88 149.68 102.4Q156.4 95.92 161.2 88.56Q166.0 81.2 168.56 74.08Q171.12 66.96 171.12 61.36Q171.12 56.879999999999995 169.2 54.239999999999995Q167.28 51.599999999999994 163.12 51.599999999999994ZM33.52 174.96Q33.52 178.96 37.84 181.92000000000002Q42.16 184.88 50.16 184.88Q62.0 184.88 71.6 177.28Q81.2 169.68 88.72 158.8Q80.24000000000001 158.0 71.75999999999999 158.0Q58.64 158.0 50.16 160.64Q41.68 163.28 37.6 167.2Q33.52 171.12 33.52 174.96Z" fill="currentColor"/><path d="M205.84 219.76Q204.24 219.76 203.76 219.2Q203.28 218.64 203.28 218.0Q206.16 217.52 208.88 213.76Q211.6 210.0 211.6 205.04Q211.6 197.2 206.48000000000002 189.92Q201.36 182.64 192.08 176.56Q182.8 170.48 170.4 166.07999999999998Q158.0 161.68 143.28 159.6Q137.84 167.28 131.04000000000002 173.76Q124.24000000000001 180.24 116.0 184.16000000000003Q107.76 188.08 98.16 188.08Q88.08 188.08 82.8 183.44Q77.52 178.8 77.52 172.72Q77.52 167.12 82.08 161.44Q86.64 155.76 96.0 152.0Q105.36 148.24 119.75999999999999 148.24Q130.8 148.24 142.16 150.16Q146.16 143.12 149.36 136.07999999999998Q152.56 129.04 154.96 122.8Q139.12 122.16 130.0 117.92Q120.88 113.68 117.03999999999999 107.28Q113.2 100.88 113.2 94.16Q113.2 85.67999999999999 118.32 78.08Q123.44 70.48 132.24 65.68Q141.04 60.879999999999995 151.92000000000002 60.879999999999995Q153.2 60.879999999999995 153.51999999999998 61.839999999999996Q153.84 62.8 153.84 63.44Q147.76 63.44 142.07999999999998 66.16Q136.4 68.88 131.92000000000002 73.44Q127.44 78.0 124.8 83.6Q122.16 89.2 122.16 95.12Q122.16 100.88 125.2 106.4Q128.24 111.92 135.60000000000002 115.6Q142.96 119.28 156.24 119.6Q157.68 115.92 158.72 112.80000000000001Q159.76 109.68 160.56 107.44Q164.4 95.92 168.8 84.56Q173.2 73.2 178.88 63.92Q184.56 54.64 192.4 49.04Q200.24 43.44 211.12 43.44Q218.16 43.44 222.07999999999998 47.44Q226.0 51.44 226.0 58.480000000000004Q226.0 65.36 222.8 73.6Q219.6 81.84 213.84 90.0Q208.08 98.16 200.24 105.2Q192.4 112.24000000000001 183.12 116.88Q173.84 121.52 163.60000000000002 122.64Q161.2 127.75999999999999 157.51999999999998 135.51999999999998Q153.84 143.28 148.72 151.44Q162.64 154.64 175.04 160.07999999999998Q187.44 165.52 196.95999999999998 172.48000000000002Q206.48 179.44 211.92000000000002 187.36Q217.36 195.28 217.36 203.12Q217.36 210.16 213.84 214.95999999999998Q210.32 219.76 205.84 219.76ZM211.12 51.599999999999994Q204.24 51.599999999999994 198.16 57.599999999999994Q192.07999999999998 63.599999999999994 186.56 73.44Q181.04000000000002 83.28 175.76000000000002 95.28Q170.48000000000002 107.28 165.2 119.12Q174.64 117.84 182.8 113.36Q190.96 108.88 197.68 102.4Q204.4 95.92 209.2 88.56Q214.0 81.2 216.56 74.08Q219.12 66.96 219.12 61.36Q219.12 56.879999999999995 217.2 54.239999999999995Q215.28 51.599999999999994 211.12 51.599999999999994ZM81.52 174.96Q81.52 178.96 85.84 181.92000000000002Q90.16 184.88 98.16 184.88Q110.0 184.88 119.6 177.28Q129.2 169.68 136.72 158.8Q128.24 158.0 119.75999999999999 158.0Q106.64 158.0 98.16 160.64Q89.68 163.28 85.6 167.2Q81.52 171.12 81.52 174.96Z" fill="#d9962a"/></svg>
      <span class="logo-text">Pair <em>&amp;</em> Path</span>
    </a>

    <nav>
      <ul>
        <li><a href="#home" class="active">Home</a></li>
        <li><a href="#blog">Trail Log</a></li>
        <li><a href="#about">About Us</a></li>
        <li><a href="#contact">Write to Us</a></li>
      </ul>
    </nav>

    <div class="header-actions">
      <?php if (isset($_SESSION['user'])): ?>
        <?php if (($_SESSION['role'] ?? '') !== 'admin'): ?>
          <a href="dashboard.php" class="btn-login">Account</a>
        <?php endif; ?>

        <span class="header-user"><?= htmlspecialchars($_SESSION['user']) ?></span>

        <?php if (($_SESSION['role'] ?? '') === 'admin'): ?>
          <a href="admin.php" class="btn-register">Admin</a>
        <?php endif; ?>

        <a href="logout.php" class="btn-login">Log out</a>
      <?php else: ?>
        <a href="#" class="btn-login" id="login-btn">Log in</a>
        <a href="#" class="btn-register" id="register-btn">Join us</a>
      <?php endif; ?>
    </div>

    <button class="menu-toggle" id="menu-toggle" aria-label="Toggle menu">
      <span></span><span></span><span></span>
    </button>
    <button type="button" id="pp-btn" aria-haspopup="dialog"><span class="pp-bars" aria-hidden="true"><i></i><i></i></span>Menu</button>
  </header>
  <div id="pp-menu" role="dialog" aria-modal="true" aria-label="Menu">
    <div class="pp-top">
      <a class="pp-logo" href="#home" aria-label="Pair and Path home">
        <svg class="pp-mark" viewBox="22 34 212 194" aria-hidden="true" focusable="false"><path d="M157.84 219.76Q156.24 219.76 155.76 219.2Q155.28 218.64 155.28 218.0Q158.16 217.52 160.88 213.76Q163.6 210.0 163.6 205.04Q163.6 197.2 158.48000000000002 189.92Q153.36 182.64 144.08 176.56Q134.8 170.48 122.4 166.07999999999998Q110.0 161.68 95.28 159.6Q89.84 167.28 83.04 173.76Q76.24000000000001 180.24 68.0 184.16000000000003Q59.760000000000005 188.08 50.16 188.08Q40.08 188.08 34.8 183.44Q29.52 178.8 29.52 172.72Q29.52 167.12 34.08 161.44Q38.64 155.76 48.0 152.0Q57.36 148.24 71.75999999999999 148.24Q82.80000000000001 148.24 94.16 150.16Q98.16 143.12 101.36 136.07999999999998Q104.56 129.04 106.96000000000001 122.8Q91.12 122.16 82.0 117.92Q72.88 113.68 69.03999999999999 107.28Q65.2 100.88 65.2 94.16Q65.2 85.67999999999999 70.32 78.08Q75.44 70.48 84.24 65.68Q93.03999999999999 60.879999999999995 103.92 60.879999999999995Q105.2 60.879999999999995 105.52000000000001 61.839999999999996Q105.84 62.8 105.84 63.44Q99.76 63.44 94.08000000000001 66.16Q88.4 68.88 83.92 73.44Q79.44 78.0 76.8 83.6Q74.16 89.2 74.16 95.12Q74.16 100.88 77.2 106.4Q80.24000000000001 111.92 87.60000000000001 115.6Q94.96000000000001 119.28 108.24 119.6Q109.68 115.92 110.72 112.80000000000001Q111.76 109.68 112.56 107.44Q116.4 95.92 120.80000000000001 84.56Q125.2 73.2 130.88 63.92Q136.56 54.64 144.4 49.04Q152.24 43.44 163.12 43.44Q170.16 43.44 174.07999999999998 47.44Q178.0 51.44 178.0 58.480000000000004Q178.0 65.36 174.8 73.6Q171.6 81.84 165.84 90.0Q160.08 98.16 152.24 105.2Q144.4 112.24000000000001 135.12 116.88Q125.84 121.52 115.60000000000001 122.64Q113.2 127.75999999999999 109.52000000000001 135.51999999999998Q105.84 143.28 100.72 151.44Q114.64 154.64 127.03999999999999 160.07999999999998Q139.44 165.52 148.95999999999998 172.48000000000002Q158.48 179.44 163.92000000000002 187.36Q169.36 195.28 169.36 203.12Q169.36 210.16 165.84 214.95999999999998Q162.32 219.76 157.84 219.76ZM163.12 51.599999999999994Q156.24 51.599999999999994 150.16 57.599999999999994Q144.07999999999998 63.599999999999994 138.56 73.44Q133.04000000000002 83.28 127.76000000000002 95.28Q122.48 107.28 117.2 119.12Q126.64 117.84 134.8 113.36Q142.96 108.88 149.68 102.4Q156.4 95.92 161.2 88.56Q166.0 81.2 168.56 74.08Q171.12 66.96 171.12 61.36Q171.12 56.879999999999995 169.2 54.239999999999995Q167.28 51.599999999999994 163.12 51.599999999999994ZM33.52 174.96Q33.52 178.96 37.84 181.92000000000002Q42.16 184.88 50.16 184.88Q62.0 184.88 71.6 177.28Q81.2 169.68 88.72 158.8Q80.24000000000001 158.0 71.75999999999999 158.0Q58.64 158.0 50.16 160.64Q41.68 163.28 37.6 167.2Q33.52 171.12 33.52 174.96Z" fill="currentColor"/><path d="M205.84 219.76Q204.24 219.76 203.76 219.2Q203.28 218.64 203.28 218.0Q206.16 217.52 208.88 213.76Q211.6 210.0 211.6 205.04Q211.6 197.2 206.48000000000002 189.92Q201.36 182.64 192.08 176.56Q182.8 170.48 170.4 166.07999999999998Q158.0 161.68 143.28 159.6Q137.84 167.28 131.04000000000002 173.76Q124.24000000000001 180.24 116.0 184.16000000000003Q107.76 188.08 98.16 188.08Q88.08 188.08 82.8 183.44Q77.52 178.8 77.52 172.72Q77.52 167.12 82.08 161.44Q86.64 155.76 96.0 152.0Q105.36 148.24 119.75999999999999 148.24Q130.8 148.24 142.16 150.16Q146.16 143.12 149.36 136.07999999999998Q152.56 129.04 154.96 122.8Q139.12 122.16 130.0 117.92Q120.88 113.68 117.03999999999999 107.28Q113.2 100.88 113.2 94.16Q113.2 85.67999999999999 118.32 78.08Q123.44 70.48 132.24 65.68Q141.04 60.879999999999995 151.92000000000002 60.879999999999995Q153.2 60.879999999999995 153.51999999999998 61.839999999999996Q153.84 62.8 153.84 63.44Q147.76 63.44 142.07999999999998 66.16Q136.4 68.88 131.92000000000002 73.44Q127.44 78.0 124.8 83.6Q122.16 89.2 122.16 95.12Q122.16 100.88 125.2 106.4Q128.24 111.92 135.60000000000002 115.6Q142.96 119.28 156.24 119.6Q157.68 115.92 158.72 112.80000000000001Q159.76 109.68 160.56 107.44Q164.4 95.92 168.8 84.56Q173.2 73.2 178.88 63.92Q184.56 54.64 192.4 49.04Q200.24 43.44 211.12 43.44Q218.16 43.44 222.07999999999998 47.44Q226.0 51.44 226.0 58.480000000000004Q226.0 65.36 222.8 73.6Q219.6 81.84 213.84 90.0Q208.08 98.16 200.24 105.2Q192.4 112.24000000000001 183.12 116.88Q173.84 121.52 163.60000000000002 122.64Q161.2 127.75999999999999 157.51999999999998 135.51999999999998Q153.84 143.28 148.72 151.44Q162.64 154.64 175.04 160.07999999999998Q187.44 165.52 196.95999999999998 172.48000000000002Q206.48 179.44 211.92000000000002 187.36Q217.36 195.28 217.36 203.12Q217.36 210.16 213.84 214.95999999999998Q210.32 219.76 205.84 219.76ZM211.12 51.599999999999994Q204.24 51.599999999999994 198.16 57.599999999999994Q192.07999999999998 63.599999999999994 186.56 73.44Q181.04000000000002 83.28 175.76000000000002 95.28Q170.48000000000002 107.28 165.2 119.12Q174.64 117.84 182.8 113.36Q190.96 108.88 197.68 102.4Q204.4 95.92 209.2 88.56Q214.0 81.2 216.56 74.08Q219.12 66.96 219.12 61.36Q219.12 56.879999999999995 217.2 54.239999999999995Q215.28 51.599999999999994 211.12 51.599999999999994ZM81.52 174.96Q81.52 178.96 85.84 181.92000000000002Q90.16 184.88 98.16 184.88Q110.0 184.88 119.6 177.28Q129.2 169.68 136.72 158.8Q128.24 158.0 119.75999999999999 158.0Q106.64 158.0 98.16 160.64Q89.68 163.28 85.6 167.2Q81.52 171.12 81.52 174.96Z" fill="#d9962a"/></svg>
        <span class="pp-logo-text">Pair <em>&amp;</em> Path</span>
      </a>
      <button type="button" id="pp-close" aria-label="Close menu">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
      </button>
    </div>

    <p class="pp-label">Explore</p>
    <nav class="pp-links" aria-label="Main">
      <a class="pp-link" href="#home"><small>01</small>Home<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg></a>
      <a class="pp-link" href="#blog"><small>02</small>Trail Log<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg></a>
      <a class="pp-link" href="#about"><small>03</small>About Us<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg></a>
      <a class="pp-link" href="#contact"><small>04</small>Write to Us<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg></a>
    </nav>

    <div class="pp-foot">
      <?php if (isset($_SESSION['user'])): ?>
        <?php $pp_u = (string)$_SESSION['user']; $pp_i = preg_match('/^./u', $pp_u, $pp_m) ? mb_strtoupper($pp_m[0]) : '?'; ?>
        <div class="pp-user"><span class="pp-avatar"><?= htmlspecialchars($pp_i) ?></span><span>Signed in as<b><?= htmlspecialchars($pp_u) ?></b></span></div>
        <?php if (($_SESSION['role'] ?? '') === 'admin'): ?>
          <a class="pp-act pp-primary" href="admin.php">Admin</a>
        <?php else: ?>
          <a class="pp-act pp-primary" href="dashboard.php">My account</a>
        <?php endif; ?>
        <a class="pp-act" href="chat.php">Chat</a>
        <a class="pp-act pp-out" href="logout.php">Log out</a>
      <?php else: ?>
        <a class="pp-act pp-primary" href="#" data-open="register-btn">Join us</a>
        <a class="pp-act" href="#" data-open="login-btn">Log in</a>
      <?php endif; ?>
    </div>
  </div>
  <script>
    (function () {
      const menu = document.getElementById('pp-menu');
      const set = open => { menu.classList.toggle('open', open); document.body.classList.toggle('pp-lock', open); };
      document.getElementById('pp-btn').addEventListener('click', () => set(true));
      document.getElementById('pp-close').addEventListener('click', () => set(false));
      document.addEventListener('keydown', e => { if (e.key === 'Escape') set(false); });
      menu.querySelectorAll('a').forEach(a => a.addEventListener('click', e => {
        set(false);
        if (a.dataset.open) { e.preventDefault(); e.stopPropagation(); document.getElementById(a.dataset.open).click(); }
      }));
    })();
  </script>


  <!-- Hero -->
  <section class="hero" id="home">
    <div class="hero-bg" id="hero-bg"></div>
    <div class="hero-overlay"></div>

    <div class="hero-content">
      <h1 class="hero-title">
        Two of us. One tent. <em>No fixed plan.</em>
      </h1>
      <p class="hero-sub">
        We travel together, camp together and get lost together. This is where we write down
        the trails we walked, the campsites worth the drive and the things we'd do differently.
      </p>
      <div class="hero-actions">
        <a href="#blog" class="btn btn-primary">Read our trail log</a>
        <a href="#about" class="btn btn-ghost">Meet the two of us</a>
      </div>
    </div>

    <div class="hero-badge">
      Walking together since
      <strong>2025</strong>
    </div>
  </section>

  <!-- What you'll find -->
  <section class="intro">
    <div class="intro-grid">
      <div class="intro-item">
        <div class="intro-icon">
          <svg viewBox="0 0 24 24"><path d="M3 20 12 4l9 16H3Z"/><path d="m8.5 20 3.5-6 3.5 6"/></svg>
        </div>
        <h3>Trail stories</h3>
        <p>Honest accounts of the routes we hiked together, including the wrong turns and the views that made up for them.</p>
      </div>
      <div class="intro-item">
        <div class="intro-icon">
          <svg viewBox="0 0 24 24"><path d="M12 3c2.5 3 4 5.5 4 8a4 4 0 0 1-8 0c0-1.2.5-2 1.5-3 .3 1 1 1.7 2 1.8C11.2 7 11.5 5 12 3Z"/><path d="M5 21h14"/></svg>
        </div>
        <h3>Campsite notes</h3>
        <p>Where we pitched the tent, what it cost and whether we'd go back, so you can pick your next spot with confidence.</p>
      </div>
      <div class="intro-item">
        <div class="intro-icon">
          <svg viewBox="0 0 24 24"><circle cx="8" cy="8" r="3"/><circle cx="16" cy="8" r="3"/><path d="M3 20c0-3 2.2-5 5-5m13 5c0-3-2.2-5-5-5m-8 0h6"/></svg>
        </div>
        <h3>Trips for two</h3>
        <p>Packing lists, budgets and planning tips from a pair who has learned to share one map and one very small stove.</p>
      </div>
    </div>
  </section>

  <!-- Blog -->
  <section class="blog-section" id="blog">
    <div class="section-header reveal">
      <div>
        <p class="section-label">Trail log</p>
        <h2 class="section-title">Latest stories from the two of us</h2>
      </div>
      <a href="all-posts.php" class="btn btn-dark">See every story</a>
    </div>

<?php
include "config.php";
require_once __DIR__ . '/cloud.php';
$featured = $conn->query("SELECT * FROM uploads WHERE featured = 1 LIMIT 1");
$data = $featured ? $featured->fetch_assoc() : null;
?>

<?php if ($data): ?>
    <article class="featured-post reveal">
      <div class="featured-img">
        <img src="<?= htmlspecialchars(media_url($data['file_name'])) ?>"
             alt="<?= htmlspecialchars($data['title']) ?>"
             onerror="this.src='https://via.placeholder.com/1200x600?text=No+Image';">
      </div>
      <span class="featured-tag">Our pick</span>
      <div class="featured-body">
        <p class="featured-eyebrow">Latest from the trail</p>
        <h3 class="featured-title"><?= htmlspecialchars($data['title']) ?></h3>
        <p class="featured-excerpt"><?= htmlspecialchars($data['description']) ?></p>
      </div>
    </article>
<?php endif; ?>

<?php
$posts = $conn->query("SELECT * FROM uploads ORDER BY id DESC");
$rows = [];
$folders = [];   // name => ['count' => n, 'cover' => file]
if ($posts) {
  while ($r = $posts->fetch_assoc()) {
    $rows[] = $r;
    $fn = trim((string)($r['folder'] ?? ''));
    if ($fn === '') continue;
    if (!isset($folders[$fn])) $folders[$fn] = ['count' => 0, 'cover' => ''];
    $folders[$fn]['count']++;
    $isVid = in_array(strtolower(pathinfo($r['file_name'], PATHINFO_EXTENSION)), ['mp4', 'webm']);
    if ($folders[$fn]['cover'] === '' && !$isVid) $folders[$fn]['cover'] = $r['file_name'];
  }
}
ksort($folders, SORT_NATURAL | SORT_FLAG_CASE);
?>

<?php if (!empty($folders)): ?>
    <div class="tl-folders reveal">
      <div class="tl-folders-head">
        <h3>Browse by folder</h3>
        <span id="tl-folder-status"><?= count($folders) ?> <?= count($folders) === 1 ? 'folder' : 'folders' ?></span>
      </div>
      <div class="tl-folder-row" id="tl-folder-row">
        <button type="button" class="tl-folder all active" data-folder="">
          <span class="tl-folder-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></svg></span>
          <span class="tl-folder-txt"><span class="tl-folder-name">All stories</span><span class="tl-folder-count"><?= count($rows) ?> items</span></span>
        </button>
        <?php foreach ($folders as $fname => $f): ?>
        <button type="button" class="tl-folder" data-folder="<?= htmlspecialchars($fname) ?>">
          <?php if ($f['cover'] !== ''): ?>
            <img src="<?= htmlspecialchars(media_url($f['cover'])) ?>" alt="" loading="lazy" onerror="this.remove()">
          <?php endif; ?>
          <span class="tl-folder-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 7a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/></svg></span>
          <span class="tl-folder-txt"><span class="tl-folder-name"><?= htmlspecialchars($fname) ?></span><span class="tl-folder-count"><?= (int)$f['count'] ?> <?= $f['count'] === 1 ? 'item' : 'items' ?></span></span>
        </button>
        <?php endforeach; ?>
      </div>
    </div>
<?php endif; ?>

    <div class="blog-grid" id="blog-grid">
<?php
if (!empty($rows)):
  foreach ($rows as $row):
    $file = $row['file_name'];
    $ext  = strtolower(pathinfo($file, PATHINFO_EXTENSION));
    $safeFile = htmlspecialchars($file);
?>
      <article class="blog-card reveal" data-folder="<?= htmlspecialchars($row['folder'] ?? '') ?>">
        <div class="blog-card-img">
          <?php if (in_array($ext, ['mp4', 'webm'])): ?>
            <video controls>
              <source src="<?= htmlspecialchars(media_url($file)) ?>" type="video/<?= $ext ?>">
            </video>
          <?php else: ?>
            <img src="<?= htmlspecialchars(media_url($file)) ?>"
                 alt="<?= htmlspecialchars($row['title']) ?>"
                 loading="lazy"
                 onerror="this.src='https://via.placeholder.com/600x400?text=No+Image';">
          <?php endif; ?>
          <?php if (!empty($row['folder'])): ?>
            <span class="card-folder"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 7a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/></svg><span><?= htmlspecialchars($row['folder']) ?></span></span>
          <?php else: ?>
            <span class="card-category">Our story</span>
          <?php endif; ?>
        </div>

        <div class="card-content">
          <p class="card-meta"><?= date("M d, Y", strtotime($row['uploaded_at'])) ?></p>
          <h3><?= htmlspecialchars($row['title']) ?></h3>
          <p><?= htmlspecialchars(mb_strimwidth($row['description'], 0, 90, '…')) ?></p>
          <a href="post.php?id=<?= (int)$row['id'] ?>" class="read-more">Read this story</a>
        </div>
      </article>
<?php
  endforeach;
else:
?>
      <p class="empty-state">No stories yet. We're still out on the trail, so check back soon.</p>
<?php endif; ?>
    </div>
  </section>

  <!-- About -->
  <section class="about" id="about">
    <div class="about-inner">
      <div class="about-image">
        <img class="about-img-main" src="https://images.unsplash.com/photo-1455763916899-e8b50eca9967?auto=format&fit=crop&w=900&q=80" alt="Campfire in the wild">
        <img class="about-img-second" src="https://images.unsplash.com/photo-1504280390367-361c6d9f38f4?auto=format&fit=crop&w=600&q=80" alt="Tent pitched at dusk">
      </div>

      <div class="about-content reveal">
        <p class="section-label">About us</p>
        <h2 class="section-title">Two people, one very full backpack</h2>
        <p class="about-text">
          Pair &amp; Path started with a shared tent and a bad map. Since then we've kept going together,
          one trip at a time, and we write about all of it: the wins, the wrong turns and the campsites
          we'd happily go back to.
        </p>
        <p class="about-text">
          We don't have the same style. One of us plans the route down to the minute. The other finds
          the best coffee along the way. Somehow it works, and we hope our stories help you plan
          your own trip for two.
        </p>

        <div class="about-stats">
          <div class="stat-item">
            <div class="stat-number">120+</div>
            <div class="stat-label">stories we've written together</div>
          </div>
          <div class="stat-item">
            <div class="stat-number">38</div>
            <div class="stat-label">countries we've traveled through</div>
          </div>
          <div class="stat-item">
            <div class="stat-number">12K</div>
            <div class="stat-label">readers who follow along</div>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- Contact -->
  <section class="contact" id="contact">
    <div class="contact-inner">

      <div class="contact-info reveal">
        <p class="section-label">Write to us</p>
        <h2 class="section-title">Tell us about your trip</h2>

        <p class="contact-tagline">
          Got a route we should try, a story to share or a question about camping as a pair?
          Both of us read every message.
        </p>

        <div class="contact-detail">
          <div class="contact-detail-icon">✉</div>
          <span>your@email.com</span>
        </div>
        <div class="contact-detail">
          <div class="contact-detail-icon">📍</div>
          <span>Somewhere on the trail</span>
        </div>
      </div>

      <div class="reveal">
        <form method="POST" action="send_message.php" id="contact-form">
          <div class="form-group">
            <label for="c-name">Your name</label>
            <input type="text" name="name" id="c-name" placeholder="Your name" required>
          </div>
          <div class="form-group">
            <label for="c-email">Email address</label>
            <input type="email" name="email" id="c-email" placeholder="you@example.com" required>
          </div>
          <div class="form-group">
            <label for="c-message">Message</label>
            <textarea name="message" id="c-message" rows="5" placeholder="What's on your mind?" required></textarea>
          </div>
          <button type="submit" class="btn btn-primary">Send message</button>
        </form>

        <?php if (isset($_GET['sent'])): ?>
          <div class="form-success" style="display:block">
            <div class="success-icon">🌿</div>
            <div class="success-title">Message sent</div>
            <p class="success-text">Thanks for writing. One of us will reply soon, probably from a campsite.</p>
          </div>
        <?php endif; ?>
      </div>

    </div>
  </section>

  <!-- Footer -->
  <footer>
    <div class="footer-inner">
      <div class="footer-logo"><svg class="logo-mark" viewBox="22 34 212 194" aria-hidden="true" focusable="false"><path d="M157.84 219.76Q156.24 219.76 155.76 219.2Q155.28 218.64 155.28 218.0Q158.16 217.52 160.88 213.76Q163.6 210.0 163.6 205.04Q163.6 197.2 158.48000000000002 189.92Q153.36 182.64 144.08 176.56Q134.8 170.48 122.4 166.07999999999998Q110.0 161.68 95.28 159.6Q89.84 167.28 83.04 173.76Q76.24000000000001 180.24 68.0 184.16000000000003Q59.760000000000005 188.08 50.16 188.08Q40.08 188.08 34.8 183.44Q29.52 178.8 29.52 172.72Q29.52 167.12 34.08 161.44Q38.64 155.76 48.0 152.0Q57.36 148.24 71.75999999999999 148.24Q82.80000000000001 148.24 94.16 150.16Q98.16 143.12 101.36 136.07999999999998Q104.56 129.04 106.96000000000001 122.8Q91.12 122.16 82.0 117.92Q72.88 113.68 69.03999999999999 107.28Q65.2 100.88 65.2 94.16Q65.2 85.67999999999999 70.32 78.08Q75.44 70.48 84.24 65.68Q93.03999999999999 60.879999999999995 103.92 60.879999999999995Q105.2 60.879999999999995 105.52000000000001 61.839999999999996Q105.84 62.8 105.84 63.44Q99.76 63.44 94.08000000000001 66.16Q88.4 68.88 83.92 73.44Q79.44 78.0 76.8 83.6Q74.16 89.2 74.16 95.12Q74.16 100.88 77.2 106.4Q80.24000000000001 111.92 87.60000000000001 115.6Q94.96000000000001 119.28 108.24 119.6Q109.68 115.92 110.72 112.80000000000001Q111.76 109.68 112.56 107.44Q116.4 95.92 120.80000000000001 84.56Q125.2 73.2 130.88 63.92Q136.56 54.64 144.4 49.04Q152.24 43.44 163.12 43.44Q170.16 43.44 174.07999999999998 47.44Q178.0 51.44 178.0 58.480000000000004Q178.0 65.36 174.8 73.6Q171.6 81.84 165.84 90.0Q160.08 98.16 152.24 105.2Q144.4 112.24000000000001 135.12 116.88Q125.84 121.52 115.60000000000001 122.64Q113.2 127.75999999999999 109.52000000000001 135.51999999999998Q105.84 143.28 100.72 151.44Q114.64 154.64 127.03999999999999 160.07999999999998Q139.44 165.52 148.95999999999998 172.48000000000002Q158.48 179.44 163.92000000000002 187.36Q169.36 195.28 169.36 203.12Q169.36 210.16 165.84 214.95999999999998Q162.32 219.76 157.84 219.76ZM163.12 51.599999999999994Q156.24 51.599999999999994 150.16 57.599999999999994Q144.07999999999998 63.599999999999994 138.56 73.44Q133.04000000000002 83.28 127.76000000000002 95.28Q122.48 107.28 117.2 119.12Q126.64 117.84 134.8 113.36Q142.96 108.88 149.68 102.4Q156.4 95.92 161.2 88.56Q166.0 81.2 168.56 74.08Q171.12 66.96 171.12 61.36Q171.12 56.879999999999995 169.2 54.239999999999995Q167.28 51.599999999999994 163.12 51.599999999999994ZM33.52 174.96Q33.52 178.96 37.84 181.92000000000002Q42.16 184.88 50.16 184.88Q62.0 184.88 71.6 177.28Q81.2 169.68 88.72 158.8Q80.24000000000001 158.0 71.75999999999999 158.0Q58.64 158.0 50.16 160.64Q41.68 163.28 37.6 167.2Q33.52 171.12 33.52 174.96Z" fill="currentColor"/><path d="M205.84 219.76Q204.24 219.76 203.76 219.2Q203.28 218.64 203.28 218.0Q206.16 217.52 208.88 213.76Q211.6 210.0 211.6 205.04Q211.6 197.2 206.48000000000002 189.92Q201.36 182.64 192.08 176.56Q182.8 170.48 170.4 166.07999999999998Q158.0 161.68 143.28 159.6Q137.84 167.28 131.04000000000002 173.76Q124.24000000000001 180.24 116.0 184.16000000000003Q107.76 188.08 98.16 188.08Q88.08 188.08 82.8 183.44Q77.52 178.8 77.52 172.72Q77.52 167.12 82.08 161.44Q86.64 155.76 96.0 152.0Q105.36 148.24 119.75999999999999 148.24Q130.8 148.24 142.16 150.16Q146.16 143.12 149.36 136.07999999999998Q152.56 129.04 154.96 122.8Q139.12 122.16 130.0 117.92Q120.88 113.68 117.03999999999999 107.28Q113.2 100.88 113.2 94.16Q113.2 85.67999999999999 118.32 78.08Q123.44 70.48 132.24 65.68Q141.04 60.879999999999995 151.92000000000002 60.879999999999995Q153.2 60.879999999999995 153.51999999999998 61.839999999999996Q153.84 62.8 153.84 63.44Q147.76 63.44 142.07999999999998 66.16Q136.4 68.88 131.92000000000002 73.44Q127.44 78.0 124.8 83.6Q122.16 89.2 122.16 95.12Q122.16 100.88 125.2 106.4Q128.24 111.92 135.60000000000002 115.6Q142.96 119.28 156.24 119.6Q157.68 115.92 158.72 112.80000000000001Q159.76 109.68 160.56 107.44Q164.4 95.92 168.8 84.56Q173.2 73.2 178.88 63.92Q184.56 54.64 192.4 49.04Q200.24 43.44 211.12 43.44Q218.16 43.44 222.07999999999998 47.44Q226.0 51.44 226.0 58.480000000000004Q226.0 65.36 222.8 73.6Q219.6 81.84 213.84 90.0Q208.08 98.16 200.24 105.2Q192.4 112.24000000000001 183.12 116.88Q173.84 121.52 163.60000000000002 122.64Q161.2 127.75999999999999 157.51999999999998 135.51999999999998Q153.84 143.28 148.72 151.44Q162.64 154.64 175.04 160.07999999999998Q187.44 165.52 196.95999999999998 172.48000000000002Q206.48 179.44 211.92000000000002 187.36Q217.36 195.28 217.36 203.12Q217.36 210.16 213.84 214.95999999999998Q210.32 219.76 205.84 219.76ZM211.12 51.599999999999994Q204.24 51.599999999999994 198.16 57.599999999999994Q192.07999999999998 63.599999999999994 186.56 73.44Q181.04000000000002 83.28 175.76000000000002 95.28Q170.48000000000002 107.28 165.2 119.12Q174.64 117.84 182.8 113.36Q190.96 108.88 197.68 102.4Q204.4 95.92 209.2 88.56Q214.0 81.2 216.56 74.08Q219.12 66.96 219.12 61.36Q219.12 56.879999999999995 217.2 54.239999999999995Q215.28 51.599999999999994 211.12 51.599999999999994ZM81.52 174.96Q81.52 178.96 85.84 181.92000000000002Q90.16 184.88 98.16 184.88Q110.0 184.88 119.6 177.28Q129.2 169.68 136.72 158.8Q128.24 158.0 119.75999999999999 158.0Q106.64 158.0 98.16 160.64Q89.68 163.28 85.6 167.2Q81.52 171.12 81.52 174.96Z" fill="#d9962a"/></svg><span>Pair <em>&amp;</em> Path</span></div>
      <div class="footer-links">
        <a href="#home">Home</a>
        <a href="#blog">Trail Log</a>
        <a href="#about">About Us</a>
        <a href="#contact">Write to Us</a>
        <a href="chat.php" class="footer-chat" id="footer-chat">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 11.5a8.4 8.4 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.4 8.4 0 0 1-3.8-.9L3 21l1.9-5.7a8.4 8.4 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6A8.4 8.4 0 0 1 12.5 3H13a8.5 8.5 0 0 1 8 8v.5z"/></svg>
          Chat
        </a>
      </div>
    </div>
    <p class="footer-copy">© 2025 Pair &amp; Path. Written by two people, on the move.</p>
  </footer>

  <!-- Login Modal -->
  <div class="modal-backdrop" id="login-modal">
    <div class="modal">
      <div class="modal-header">
        <button class="modal-close" data-close="login-modal" aria-label="Close">✕</button>
        <p class="modal-eyebrow">Pair &amp; Path</p>
        <h2 class="modal-title">Welcome <em>back</em></h2>
        <p class="modal-sub">Log in to pick up where you left off</p>
      </div>
      <div class="modal-body">
        <form class="modal-form" method="POST" id="login-form" action="login.php">
          <div class="form-group">
            <label for="login-email">Email address</label>
            <input type="email" name="email" id="login-email" placeholder="you@example.com" required>
          </div>
          <div class="form-group">
            <label for="login-password">Password</label>
            <input type="password" name="password" id="login-password" placeholder="Your password" required>
          </div>
          <div class="modal-options">
            <label class="checkbox-label"><input type="checkbox"> Remember me</label>
            <a href="forgot_password.php" class="forgot-link">Forgot password?</a>
          </div>
          <button type="submit" class="btn btn-primary modal-btn">Log in</button>
        </form>
        <p class="modal-footer-text">
          New here?
          <a href="#" class="modal-link modal-switch" data-open="register-modal" data-close="login-modal">Create an account</a>
        </p>
      </div>
    </div>
  </div>

  <!-- Register Modal -->
  <div class="modal-backdrop" id="register-modal">
    <div class="modal">
      <div class="modal-header">
        <button class="modal-close" data-close="register-modal" aria-label="Close">✕</button>
        <p class="modal-eyebrow">Pair &amp; Path</p>
        <h2 class="modal-title">Walk <em>with us</em></h2>
        <p class="modal-sub">Create a free account to follow our trips</p>
      </div>
      <div class="modal-body">
        <form class="modal-form" id="register-form" method="POST" action="register.php" autocomplete="off">
          <div class="form-group">
            <label for="reg-name">Full name</label>
            <input type="text" name="name" id="reg-name" placeholder="Your full name" required>
          </div>
          <div class="form-group">
            <label for="reg-email">Email address</label>
            <input type="email" name="email" id="reg-email" placeholder="you@example.com" autocomplete="off" required>
          </div>
          <div class="form-group">
            <label for="reg-password">Password</label>
            <input type="password" name="password" id="reg-password" placeholder="Choose a strong password" required>
          </div>
          <button type="submit" class="btn btn-primary modal-btn">Create account</button>
        </form>
        <p class="modal-footer-text">
          Already have an account?
          <a href="#" class="modal-link modal-switch" data-open="login-modal" data-close="register-modal">Log in</a>
        </p>
      </div>
    </div>
  </div>

  <script src="script.js"></script>

  <!-- Post viewer overlay -->
  <div id="post-overlay">
    <iframe id="post-iframe" src="" allowfullscreen title="Story viewer"></iframe>
  </div>

  <script>
    // Header: solid background after scrolling; mobile menu toggle
    (function () {
      const header = document.getElementById('main-header');
      const btn = document.getElementById('menu-toggle');
      const onScroll = () => header.classList.toggle('scrolled', window.scrollY > 40);
      onScroll();
      window.addEventListener('scroll', onScroll, { passive: true });
      if (btn) btn.addEventListener('click', () => header.classList.toggle('menu-open'));
      header.querySelectorAll('nav a').forEach(a =>
        a.addEventListener('click', () => header.classList.remove('menu-open')));
    })();

    // Footer chat button: ask visitors to log in first
    document.getElementById('footer-chat').addEventListener('click', function (e) {
      if (document.body.dataset.logged !== 'true') {
        e.preventDefault();
        const loginBtn = document.getElementById('login-btn');
        if (loginBtn) loginBtn.click();
      }
    });

    // Post viewer overlay
    document.addEventListener('click', function (e) {
      const link = e.target.closest('a.read-more');
      if (!link) return;
      e.preventDefault();
      openPostOverlay(link.href);
    });

    function openPostOverlay(url) {
      const overlay = document.getElementById('post-overlay');
      const iframe  = document.getElementById('post-iframe');
      iframe.classList.remove('loaded');
      iframe.src = url;
      overlay.classList.add('active');
      document.body.classList.add('overlay-open');
      iframe.onload = () => requestAnimationFrame(() => iframe.classList.add('loaded'));
    }

    function closePostOverlay() {
      const overlay = document.getElementById('post-overlay');
      const iframe  = document.getElementById('post-iframe');
      iframe.classList.remove('loaded');
      setTimeout(() => {
        overlay.classList.remove('active');
        iframe.src = '';
        document.body.classList.remove('overlay-open');
      }, 300);
    }

    document.getElementById('post-overlay').addEventListener('click', function (e) {
      if (e.target === this) closePostOverlay();
    });

    window.addEventListener('message', function (e) {
      if (e.data === 'closePostModal') closePostOverlay();
    });

    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && document.getElementById('post-overlay').classList.contains('active')) {
        closePostOverlay();
      }
    });
  </script>

  <!-- One-time confirmation popup (set by login.php and register.php) -->
  <?php if (!empty($_SESSION['flash'])):
    [$title, $text] = $_SESSION['flash']; unset($_SESSION['flash']);
    $type = ['Account created' => 'pending', 'Not approved yet' => 'pending', 'Welcome back' => 'success'][$title] ?? 'error';
    $icons = [
      'success' => '<path d="m5 12.5 4.5 4.5L19 7.5"/>',
      'pending' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3.5 2"/>',
      'error'   => '<path d="M12 6.5v7"/><path d="M12 17.5h.01"/>',
    ];
  ?>
  <style>
    #flash-modal .flash { width: min(380px, 100%); padding: 2.25rem 2rem 1.75rem; background: #fff; border-radius: 20px; text-align: center; box-shadow: 0 24px 60px rgba(10,24,20,.35); outline: none; animation: flashIn .3s cubic-bezier(.2,.8,.3,1); }
    .flash-icon { width: 64px; height: 64px; margin: 0 auto 1.25rem; border-radius: 50%; display: grid; place-items: center; color: var(--tone); background: var(--tint); }
    .flash-icon svg { width: 30px; height: 30px; fill: none; stroke: currentColor; stroke-width: 2.2; stroke-linecap: round; stroke-linejoin: round; }
    .flash.success { --tone: #1f7a54; --tint: #e3f3ea; }
    .flash.pending { --tone: #9a6a10; --tint: #fbf0d9; }
    .flash.error   { --tone: #b03a32; --tint: #fbe7e5; }
    .flash h2 { font: 500 1.6rem/1.2 var(--display); color: var(--ink); margin-bottom: .6rem; }
    .flash p { color: var(--muted); font-size: .96rem; line-height: 1.6; max-width: 30ch; margin: 0 auto 1.6rem; overflow-wrap: anywhere; }
    .flash button { width: 100%; font: 600 .95rem var(--body); padding: .8rem; border: 0; border-radius: 12px; background: var(--forest); color: #fff; cursor: pointer; transition: background .2s; }
    .flash button:hover { background: var(--moss); }
    @keyframes flashIn { from { opacity: 0; transform: translateY(12px) scale(.97); } }
    #flash-modal .flash { width: min(420px, 100%); max-height: 94vh; overflow-y: auto; padding: 0 2rem 2rem; border-radius: 28px; }
    .flash-scene { margin: 0 -2rem; }
    .flash-scene svg { display: block; width: 100%; height: 170px; }
    #flash-modal .flash-icon { position: relative; margin-top: -36px; width: 72px; height: 72px; border: 6px solid #fff; }
    .flash-steps { display: grid; grid-template-columns: repeat(3, 1fr); list-style: none; margin: 0 0 1.6rem; font-size: .75rem; color: var(--muted); }
    .flash-steps li { position: relative; padding-top: 24px; }
    .flash-steps li::before { content: ''; position: absolute; top: 3px; left: calc(50% - 7px); width: 14px; height: 14px; border-radius: 50%; background: #fff; border: 3px solid var(--line); z-index: 1; }
    .flash-steps li + li::after { content: ''; position: absolute; top: 9px; right: 50%; width: 100%; height: 2px; background: var(--line); }
    .flash-steps .done::before { background: var(--moss); border-color: var(--moss); }
    .flash-steps .now { color: var(--ink); font-weight: 700; }
    .flash-steps .now::before { border-color: var(--gold); box-shadow: 0 0 0 4px rgba(227,168,59,.25); }
    .flash-steps .now::after { background: var(--moss); }
    #flash-modal button { border-radius: 999px; padding: .95rem; }
  </style>
  <div class="modal-backdrop open" id="flash-modal">
    <div class="flash <?= $type ?>" role="alertdialog" aria-modal="true" aria-labelledby="flash-title" aria-describedby="flash-text" tabindex="-1">
      <div class="flash-scene">
        <svg viewBox="0 0 400 170" preserveAspectRatio="xMidYMax slice" aria-hidden="true">
          <defs><linearGradient id="sky" x1="0" y1="0" x2="0" y2="1">
            <stop offset="0" stop-color="<?= $type === 'success' ? '#2d5b4c' : '#0d1f1b' ?>"/>
            <stop offset="1" stop-color="<?= $type === 'success' ? '#f0b750' : '#2d5b4c' ?>"/>
          </linearGradient></defs>
          <rect width="400" height="170" fill="url(#sky)"/>
          <circle cx="318" cy="<?= $type === 'success' ? 88 : 44 ?>" r="22" fill="#ffd98a"/>
          <g fill="#fff" opacity=".8"><circle cx="40" cy="30" r="1.5"/><circle cx="95" cy="55" r="1"/><circle cx="160" cy="24" r="1.5"/><circle cx="235" cy="46" r="1"/><circle cx="372" cy="80" r="1.5"/></g>
          <path d="M0 130 75 68 130 112 215 52 310 125 355 95 400 122V170H0Z" fill="#2a5446"/>
          <path d="M0 148 90 112 170 145 270 105 400 150V170H0Z" fill="#17372f"/>
          <path d="M106 154 139 106 172 154Z" fill="#e3a83b"/><path d="M127 154 139 122 151 154Z" fill="#14302a"/>
          <g fill="#0e241f"><path d="m38 108 17 46H21Z"/><path d="m62 124 12 32H50Z"/><path d="m345 112 16 44h-32Z"/></g>
          <path d="M0 154Q200 143 400 154V170H0Z" fill="#0e241f"/>
        </svg>
      </div>
      <div class="flash-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><?= $icons[$type] ?></svg></div>
      <h2 id="flash-title"><?= htmlspecialchars($title) ?></h2>
      <p id="flash-text"><?= htmlspecialchars($text) ?></p>
      <?php if ($type === 'pending'): ?>
        <ol class="flash-steps">
          <li class="done">Signed up</li><li class="now">Admin approval</li><li>Log in</li>
        </ol>
      <?php endif; ?>
      <button type="button" id="flash-ok"><?= $type === 'success' ? 'Continue' : 'Got it' ?></button>
    </div>
  </div>
  <script>
    (function () {
      const box = document.getElementById('flash-modal');
      const close = () => box.classList.remove('open');
      document.getElementById('flash-ok').addEventListener('click', close);
      document.addEventListener('keydown', e => { if (e.key === 'Escape') close(); });
      box.firstElementChild.focus();
    })();
  </script>
  <?php endif; ?>

  <script>
    // Trail Log: filter stories by folder
    (function () {
      const row = document.getElementById('tl-folder-row');
      if (!row) return;
      const status = document.getElementById('tl-folder-status');
      const total = row.querySelectorAll('.tl-folder:not(.all)').length;
      const base = total + (total === 1 ? ' folder' : ' folders');
      row.addEventListener('click', e => {
        const btn = e.target.closest('.tl-folder'); if (!btn) return;
        // tapping the open folder again goes back to all stories
        const name = btn.classList.contains('active') ? '' : btn.dataset.folder;
        row.querySelectorAll('.tl-folder').forEach(b => b.classList.toggle('active', name ? b === btn : b.classList.contains('all')));
        let shown = 0;
        document.querySelectorAll('#blog-grid .blog-card').forEach(c => {
          const show = !name || c.dataset.folder === name;
          c.style.display = show ? '' : 'none'; if (show) shown++;
        });
        status.textContent = name ? name + ' \u00b7 ' + shown + (shown === 1 ? ' item' : ' items') : base;
      });
    })();
  </script>
</body>
</html>