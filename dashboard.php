<?php
session_start();
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");
include "config.php";
require_once __DIR__ . '/cloud.php';

if (!isset($_SESSION['user'])) {
    header("Location: index.php");
    exit();
}

$stmt = $conn->prepare("SELECT * FROM user WHERE name = ?");
$stmt->bind_param("s", $_SESSION['user']);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

$stmt2 = $conn->prepare("SELECT COUNT(*) as total FROM uploads WHERE uploaded_by = ?");
$stmt2->bind_param("s", $_SESSION['user']);
$stmt2->execute();
$postCount = $stmt2->get_result()->fetch_assoc()['total'];

$stmt3 = $conn->prepare("SELECT COUNT(*) as total FROM reactions r JOIN uploads u ON r.post_id = u.id WHERE u.uploaded_by = ?");
$stmt3->bind_param("s", $_SESSION['user']);
$stmt3->execute();
$reactCount = $stmt3->get_result()->fetch_assoc()['total'];

$stmt4 = $conn->prepare("SELECT COUNT(*) as n FROM comments WHERE user_name = ?");
$stmt4->bind_param("s", $_SESSION['user']);
$stmt4->execute();
$commentCount = $stmt4->get_result()->fetch_assoc()['n'];

$stmt5 = $conn->prepare("SELECT * FROM uploads WHERE uploaded_by = ? ORDER BY id DESC");
$stmt5->bind_param("s", $_SESSION['user']);
$stmt5->execute();
$posts = $stmt5->get_result();
$postsAll = [];
while ($row = $posts->fetch_assoc()) $postsAll[] = $row;

function isVideo($f) {
    return in_array(strtolower(pathinfo($f, PATHINFO_EXTENSION)), ['mp4', 'webm']);
}
$initial = strtoupper(substr($_SESSION['user'], 0, 1));
$hasPic  = !empty($user['profile_pic']);

// Batch upload support
if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
$folders = [];
foreach ($postsAll as $p) {
    $f = trim((string)($p['folder'] ?? ''));
    if ($f !== '') $folders[$f] = ($folders[$f] ?? 0) + 1;
}
ksort($folders, SORT_NATURAL | SORT_FLAG_CASE);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dashboard · Pair &amp; Path</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Great+Vibes&family=Fraunces:ital,opsz,wght@0,9..144,400;0,9..144,500;0,9..144,600;1,9..144,400&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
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
      --danger: #c4493f;
      --radius: 16px;
      --shadow: 0 10px 30px rgba(20, 48, 42, .10);
      --display: 'Fraunces', Georgia, serif;
      --body: 'Plus Jakarta Sans', system-ui, sans-serif;
      --wrap: 1180px;
      --hero-img: url('https://images.unsplash.com/photo-1464822759023-fed622ff2c3b?auto=format&fit=crop&w=2000&q=70');
    }
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
    html { scroll-behavior: smooth; scroll-padding-top: 80px; }
    body { font-family: var(--body); color: var(--ink); background: var(--mist); line-height: 1.7; font-size: 1rem; -webkit-font-smoothing: antialiased; min-height: 100vh; }
    img, video { display: block; max-width: 100%; }
    a { color: inherit; }
    button { font-family: inherit; }
    :focus-visible { outline: 3px solid var(--gold); outline-offset: 3px; }

    /* Buttons */
    .btn, .btn-login, .btn-register {
      display: inline-flex; align-items: center; justify-content: center; gap: .5rem;
      font: 600 .92rem var(--body); text-decoration: none; cursor: pointer;
      padding: .85rem 1.7rem; border-radius: 999px; border: 1.5px solid transparent;
      transition: background .2s, color .2s, border-color .2s, transform .2s;
    }
    .btn:hover { transform: translateY(-2px); }
    .btn:disabled { opacity: .5; cursor: default; transform: none; }
    .btn-primary { background: var(--gold); color: var(--forest); }
    .btn-primary:hover { background: #efba57; }
    .btn-outline { background: transparent; color: var(--ink); border-color: var(--line); }
    .btn-outline:hover { border-color: var(--moss); color: var(--moss); }
    .btn-danger { background: transparent; border-color: rgba(196,73,63,.45); color: var(--danger); }
    .btn-danger:hover { background: rgba(196,73,63,.08); }
    .btn-sm { padding: .55rem 1.2rem; font-size: .85rem; }

    /* Header (same as home page) */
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
    .logo-text { font: 400 2.1rem/1 'Great Vibes', var(--display); }
    .logo-text em { font-style: normal; color: var(--gold); }
    nav ul { display: flex; gap: 2.2rem; list-style: none; }
    nav a { text-decoration: none; font-weight: 500; font-size: .93rem; padding: .35rem 0; border-bottom: 2px solid transparent; opacity: .9; transition: border-color .2s, opacity .2s; }
    nav a:hover, nav a.active { border-color: var(--gold); opacity: 1; }
    .header-actions { display: flex; align-items: center; gap: .6rem; }
    .header-user { font-size: .85rem; opacity: .8; }
    .btn-login { color: var(--h-fg); border-color: currentColor; padding: .55rem 1.2rem; font-size: .85rem; }
    .btn-login:hover, .btn-login.active { background: var(--h-fg); color: var(--forest); }
    #main-header.scrolled .btn-login:hover, #main-header.menu-open .btn-login:hover,
    #main-header.scrolled .btn-login.active, #main-header.menu-open .btn-login.active { color: #fff; }
    .menu-toggle { display: none; background: none; border: 0; width: 42px; height: 42px; cursor: pointer; flex-direction: column; justify-content: center; align-items: center; gap: 5px; }
    .menu-toggle span { width: 22px; height: 2px; background: var(--h-fg); border-radius: 2px; }

    /* Hero band */
    .page-hero { position: relative; padding: 9.5rem clamp(1.25rem, 6vw, 5rem) 7.5rem; color: #fff; background: linear-gradient(180deg, rgba(10,24,20,.6) 0%, rgba(10,24,20,.4) 45%, rgba(10,24,20,.88) 100%), var(--hero-img) center 40% / cover no-repeat, var(--forest); }
    .hero-inner { max-width: var(--wrap); margin: 0 auto; display: flex; align-items: flex-end; justify-content: space-between; gap: 2rem; flex-wrap: wrap; }
    .eyebrow { display: flex; align-items: center; gap: .7rem; font: 600 .85rem var(--body); color: var(--gold); margin-bottom: 1rem; }
    .eyebrow::before { content: ''; width: 28px; height: 2px; background: var(--gold); }
    .hero-title { font: 500 clamp(2.6rem, 6vw, 4.8rem)/1.05 var(--display); letter-spacing: -.025em; }
    .hero-title em { font-weight: 400; color: var(--gold); }
    .hero-sub { margin-top: 1rem; color: rgba(255,255,255,.88); font-size: 1.1rem; max-width: 46ch; }

    /* Layout */
    .container { max-width: var(--wrap); margin: 0 auto; padding: 0 clamp(1.25rem, 5vw, 3.5rem) 5.5rem; }
    .layout { display: grid; grid-template-columns: 320px 1fr; gap: 2.2rem; margin-top: -3.5rem; position: relative; z-index: 2; align-items: start; }

    /* Profile card */
    .profile-card { background: #fff; border-radius: 24px; box-shadow: var(--shadow); padding: 2.2rem 1.8rem; text-align: center; position: sticky; top: 100px; }
    .avatar-wrap { position: relative; width: 116px; height: 116px; margin: 0 auto 1.2rem; }
    .avatar { width: 100%; height: 100%; border-radius: 50%; border: 2px solid var(--gold); padding: 4px; overflow: hidden; }
    .avatar > div, .avatar img { width: 100%; height: 100%; border-radius: 50%; object-fit: cover; }
    .avatar > div { background: var(--forest); display: flex; align-items: center; justify-content: center; font: 500 2.6rem var(--display); color: var(--gold); }
    .avatar-edit { position: absolute; right: 0; bottom: 2px; width: 34px; height: 34px; border-radius: 50%; background: var(--forest); color: var(--gold); border: 3px solid #fff; display: flex; align-items: center; justify-content: center; font-size: .75rem; cursor: pointer; transition: background .2s; }
    .avatar-edit:hover { background: var(--moss); }
    .profile-name { font: 500 1.6rem/1.2 var(--display); }
    .profile-email { color: var(--muted); font-size: .85rem; margin-top: .2rem; word-break: break-all; }
    .profile-role { display: inline-block; margin-top: .9rem; padding: .25rem .9rem; border-radius: 999px; background: var(--mist); font-size: .75rem; font-weight: 700; color: var(--moss); text-transform: capitalize; }
    .profile-divider { height: 1px; background: var(--line); margin: 1.6rem 0 1.3rem; }
    .bio-label { font-size: .78rem; font-weight: 700; color: var(--moss); margin-bottom: .6rem; display: flex; justify-content: space-between; align-items: center; }
    .bio-label button { background: none; border: none; color: var(--gold-d); font-size: .8rem; font-weight: 600; cursor: pointer; }
    .bio-label button:hover { color: var(--forest); }
    .bio-text { color: var(--muted); font-size: .92rem; line-height: 1.65; text-align: left; white-space: pre-line; }
    .bio-text.empty { font-style: italic; opacity: .8; }
    .bio-edit { display: none; text-align: left; }
    .bio-edit.open { display: block; }
    .bio-textarea { width: 100%; background: var(--mist); border: 1.5px solid var(--line); border-radius: 12px; color: var(--ink); padding: .8rem 1rem; font: inherit; font-size: .92rem; resize: none; outline: none; transition: border-color .2s, box-shadow .2s, background .2s; }
    .bio-textarea:focus { background: #fff; border-color: var(--moss); box-shadow: 0 0 0 4px rgba(45,91,76,.15); }
    .bio-actions { display: flex; gap: .5rem; margin-top: .7rem; }

    /* Stats */
    .stats { display: grid; grid-template-columns: repeat(3, 1fr); gap: 1.2rem; margin-bottom: 2rem; }
    .stat { background: #fff; border-radius: var(--radius); box-shadow: var(--shadow); padding: 1.3rem 1.5rem; }
    .stat-top { display: flex; justify-content: space-between; align-items: center; margin-bottom: .8rem; }
    .stat-lbl { font-size: .82rem; font-weight: 600; color: var(--muted); }
    .stat-top i { width: 34px; height: 34px; display: grid; place-items: center; border-radius: 10px; background: var(--forest); color: var(--gold); font-size: .8rem; }
    .stat-num { font: 500 2.6rem/1 var(--display); color: var(--moss); }

    /* Tabs */
    .tabs { display: inline-flex; gap: .2rem; padding: .3rem; border-radius: 999px; background: #fff; box-shadow: var(--shadow); margin-bottom: 2rem; max-width: 100%; overflow-x: auto; }
    .tab-btn { background: none; border: none; cursor: pointer; padding: .6rem 1.3rem; border-radius: 999px; font-size: .88rem; font-weight: 600; color: var(--muted); white-space: nowrap; transition: background .2s, color .2s; }
    .tab-btn:hover { color: var(--forest); }
    .tab-btn.active { background: var(--forest); color: #fff; }
    .tab-panel { display: none; }
    .tab-panel.active { display: block; animation: fadeIn .35s ease; }
    @keyframes fadeIn { from { opacity: 0; transform: translateY(8px); } to { opacity: 1; transform: none; } }

    .section-head { margin-bottom: 1.5rem; }
    .section-title { font: 500 clamp(1.7rem, 3vw, 2.1rem)/1.15 var(--display); letter-spacing: -.02em; }
    .section-title::before { content: ''; display: block; width: 28px; height: 2px; background: var(--gold); margin-bottom: .7rem; }
    .section-title em { font-weight: 400; color: var(--moss); }

    /* Post cards */
    .posts-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(240px, 1fr)); gap: 1.5rem; }
    .post-card { background: #fff; border: 1px solid var(--line); border-radius: var(--radius); overflow: hidden; cursor: pointer; display: flex; flex-direction: column; transition: box-shadow .3s, transform .3s; }
    .post-card:hover { box-shadow: var(--shadow); transform: translateY(-4px); }
    .post-thumb { aspect-ratio: 4/3; overflow: hidden; background: var(--mist); position: relative; }
    .post-thumb img, .post-thumb video { width: 100%; height: 100%; object-fit: cover; transition: transform .6s; }
    .post-card:hover .post-thumb img, .post-card:hover .post-thumb video { transform: scale(1.05); }
    .badge-video { position: absolute; top: .8rem; left: .8rem; background: rgba(255,255,255,.95); color: var(--forest); padding: .2rem .7rem; border-radius: 999px; font-size: .72rem; font-weight: 700; }
    .post-body { padding: 1.2rem 1.3rem 1.4rem; }
    .post-date { font-size: .78rem; color: var(--muted); margin-bottom: .3rem; }
    .post-title { font: 500 1.25rem/1.3 var(--display); margin-bottom: .4rem; overflow: hidden; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; }
    .badge-cat { display: inline-block; margin-bottom: .5rem; padding: .15rem .75rem; border-radius: 999px; background: var(--mist); color: var(--moss); font-size: .72rem; font-weight: 700; }
    .post-desc { font-size: .9rem; color: var(--muted); overflow: hidden; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; }

    .empty-state { grid-column: 1/-1; background: #fff; border: 1.5px dashed var(--line); border-radius: var(--radius); padding: 4rem 1.5rem; text-align: center; }
    .empty-state i { font-size: 1.6rem; width: 62px; height: 62px; display: inline-grid; place-items: center; border-radius: 16px; background: var(--forest); color: var(--gold); margin-bottom: 1.2rem; }
    .empty-state h3 { font: 500 1.6rem var(--display); margin-bottom: .4rem; }
    .empty-state p { color: var(--muted); margin-bottom: 1.5rem; }

    /* Forms */
    .form-card { background: #fff; border-radius: 24px; box-shadow: var(--shadow); overflow: hidden; }
    .drop { position: relative; min-height: 280px; background: var(--mist); border-bottom: 1px solid var(--line); display: flex; flex-direction: column; align-items: center; justify-content: center; gap: .5rem; text-align: center; cursor: pointer; overflow: hidden; transition: background .2s; }
    .drop:hover { background: #e9efe8; }
    .drop input[type="file"] { position: absolute; inset: 0; opacity: 0; cursor: pointer; z-index: 2; }
    .drop-icon { font-size: 1.6rem; width: 64px; height: 64px; display: grid; place-items: center; margin: 0 auto .6rem; border-radius: 18px; background: var(--forest); color: var(--gold); }
    .drop-title { font: 500 1.4rem var(--display); }
    .drop small { color: var(--muted); font-size: .82rem; }
    .drop.has-preview { min-height: 380px; }
    .media-preview { position: absolute; inset: 0; z-index: 1; display: none; background: #0d1f1b; }
    .media-preview.show { display: block; }
    .media-preview img, .media-preview video { width: 100%; height: 100%; object-fit: contain; }
    .change-btn { position: absolute; bottom: 1rem; right: 1rem; z-index: 3; display: none; background: rgba(255,255,255,.95); color: var(--forest); border: 0; border-radius: 999px; padding: .5rem 1.1rem; font-size: .8rem; font-weight: 600; cursor: pointer; }
    .drop.has-preview .change-btn { display: block; }

    .field { padding: 1.4rem 1.8rem 0; }
    .field label { display: block; font-weight: 600; font-size: .85rem; margin-bottom: .4rem; }
    .input, .textarea { width: 100%; font: inherit; font-size: .95rem; padding: .85rem 1rem; border-radius: 10px; border: 1.5px solid var(--line); background: var(--mist); color: var(--ink); outline: none; transition: border-color .2s, box-shadow .2s, background .2s; }
    .input:focus, .textarea:focus { background: #fff; border-color: var(--moss); box-shadow: 0 0 0 4px rgba(45,91,76,.15); }
    .input:disabled { color: var(--muted); cursor: not-allowed; background: transparent; text-transform: capitalize; }
    .input::placeholder, .textarea::placeholder { color: #93a19b; }
    .textarea { min-height: 120px; resize: vertical; line-height: 1.5; }
    .form-foot { display: flex; align-items: center; justify-content: space-between; padding: 1.5rem 1.8rem 1.8rem; }
    .char-hint { font-size: .8rem; color: var(--muted); }
    .char-hint.warn { color: var(--danger); }

    .settings-avatar { display: flex; align-items: center; gap: 1.4rem; padding: 1.8rem; border-bottom: 1px solid var(--line); }
    .settings-avatar .pic { width: 72px; height: 72px; border-radius: 50%; overflow: hidden; border: 2px solid var(--gold); background: var(--forest); display: flex; align-items: center; justify-content: center; font: 500 1.8rem var(--display); color: var(--gold); flex-shrink: 0; }
    .settings-avatar .pic img { width: 100%; height: 100%; object-fit: cover; }
    #pic-input, #quick-avatar-input { display: none; }
    .settings-grid { display: grid; grid-template-columns: 1fr 1fr; }
    .settings-grid .field.full { grid-column: 1/-1; }

    /* Story modal */
    .modal-backdrop { display: none; position: fixed; inset: 0; z-index: 200; background: rgba(10,24,20,.72); backdrop-filter: blur(6px); align-items: center; justify-content: center; padding: 1.2rem; }
    .modal-backdrop.open { display: flex; }
    .modal { background: #fff; border-radius: 22px; overflow: hidden; box-shadow: 0 30px 80px rgba(0,0,0,.45); width: 100%; max-width: 1020px; height: min(640px, 90vh); display: flex; animation: modalIn .25s ease; }
    @keyframes modalIn { from { transform: translateY(14px); opacity: 0; } to { transform: none; opacity: 1; } }

    /* media side: blurred copy of the photo fills the empty space */
    .modal-media { flex: 1.5; position: relative; overflow: hidden; background: #0d1f1b; display: flex; align-items: center; justify-content: center; min-width: 0; padding: 1.5rem; }
    .modal-media::before { content: ''; position: absolute; inset: -40px; background: var(--bg, none) center / cover no-repeat; filter: blur(30px) brightness(.55) saturate(1.25); transform: scale(1.1); }
    .modal-media img, .modal-media video { position: relative; z-index: 1; max-width: 100%; max-height: 100%; object-fit: contain; border-radius: 10px; box-shadow: 0 18px 50px rgba(0,0,0,.45); }

    /* info side */
    .modal-side { flex: 1; min-width: 330px; max-width: 410px; display: flex; flex-direction: column; background: #fff; }
    .modal-head { display: flex; align-items: center; gap: .85rem; padding: 1.1rem 1.5rem; border-bottom: 1px solid var(--line); }
    .modal-head .pic { width: 44px; height: 44px; border-radius: 50%; overflow: hidden; background: var(--forest); display: flex; align-items: center; justify-content: center; font: 500 1.1rem var(--display); color: var(--gold); flex-shrink: 0; border: 2px solid var(--gold); padding: 2px; background-clip: content-box; }
    .modal-head .pic img { width: 100%; height: 100%; object-fit: cover; border-radius: 50%; }
    .modal-head .who { display: block; font-size: .95rem; font-weight: 700; line-height: 1.2; color: var(--ink); }
    .modal-head .sub { display: block; font-size: .78rem; color: var(--muted); margin-top: .15rem; }
    .modal-close { margin-left: auto; width: 36px; height: 36px; border-radius: 50%; border: 1px solid var(--line); background: var(--mist); color: var(--muted); font-size: 1.3rem; line-height: 1; cursor: pointer; transition: background .2s, color .2s, border-color .2s; }
    .modal-close:hover { background: var(--forest); border-color: var(--forest); color: #fff; }

    .modal-body { flex: 1; overflow-y: auto; padding: 1.8rem 1.5rem 1.4rem; display: flex; flex-direction: column; }
    .modal-cat { align-self: flex-start; display: inline-flex; align-items: center; gap: .5rem; margin-bottom: 1rem; padding: .3rem .9rem .3rem .75rem; border-radius: 999px; background: var(--mist); border: 1px solid var(--line); color: var(--forest); font-size: .76rem; font-weight: 700; letter-spacing: .01em; }
    .modal-cat::before { content: ''; width: 8px; height: 8px; border-radius: 50%; background: var(--dot, var(--moss)); }
    .modal-title { font: 500 2rem/1.15 var(--display); letter-spacing: -.015em; margin-bottom: .9rem; word-break: break-word; }
    .modal-desc { color: var(--muted); font-size: .96rem; line-height: 1.75; white-space: pre-line; word-break: break-word; }
    .modal-desc:empty { display: none; }

    .modal-meta { margin-top: auto; padding-top: 1.3rem; }
    .modal-meta-title { font-size: .7rem; font-weight: 700; letter-spacing: .12em; text-transform: uppercase; color: var(--muted); margin-bottom: .5rem; }
    .modal-meta dl { border-top: 1px solid var(--line); }
    .modal-meta .row { display: flex; align-items: center; justify-content: space-between; gap: 1rem; padding: .7rem 0; border-bottom: 1px solid var(--line); font-size: .86rem; }
    .modal-meta dt { color: var(--muted); display: flex; align-items: center; gap: .55rem; }
    .modal-meta dt i { width: 16px; text-align: center; color: var(--gold-d); }
    .modal-meta dd { font-weight: 600; color: var(--ink); text-align: right; }

    .modal-foot { padding: 1rem 1.5rem; border-top: 1px solid var(--line); background: #fafcf9; display: flex; align-items: center; justify-content: space-between; gap: .6rem; }

    /* Toast */
    /* Delete confirmation */
    .confirm-backdrop { display: none; position: fixed; inset: 0; z-index: 300; background: rgba(10,24,20,.6); backdrop-filter: blur(6px); align-items: center; justify-content: center; padding: 1.2rem; }
    .confirm-backdrop.open { display: flex; }
    .confirm-box { background: #fff; border-radius: 24px; box-shadow: 0 30px 80px rgba(0,0,0,.35); width: 100%; max-width: 400px; padding: 2.2rem 2rem 1.8rem; text-align: center; animation: modalIn .22s ease; }
    .confirm-icon { width: 68px; height: 68px; margin: 0 auto 1.2rem; border-radius: 50%; background: rgba(196,73,63,.1); color: var(--danger); display: flex; align-items: center; justify-content: center; font-size: 1.6rem; }
    .confirm-title { font: 500 1.6rem/1.2 var(--display); margin-bottom: .6rem; }
    .confirm-text { color: var(--muted); font-size: .94rem; line-height: 1.6; }
    .confirm-text strong { color: var(--ink); font-weight: 600; word-break: break-word; }
    .confirm-actions { display: flex; gap: .7rem; margin-top: 1.7rem; }
    .confirm-actions .btn { flex: 1; }
    .btn-delete { background: var(--danger); color: #fff; }
    .btn-delete:hover { background: #a93a31; }
    .toast { position: fixed; bottom: 1.8rem; left: 50%; transform: translateX(-50%) translateY(20px); background: var(--forest); color: #fff; border: 1px solid rgba(227,168,59,.6); padding: .8rem 1.6rem; border-radius: 999px; font-size: .88rem; font-weight: 600; opacity: 0; pointer-events: none; transition: all .3s ease; z-index: 999; white-space: nowrap; box-shadow: var(--shadow); }
    .toast.show { opacity: 1; transform: translateX(-50%) translateY(0); }

    /* Responsive */
    @media (max-width: 1000px) {
      .layout { grid-template-columns: 1fr; }
      .profile-card { position: static; }
    }
    @media (max-width: 960px) {
      #main-header { flex-wrap: wrap; gap: 0; }
      .menu-toggle { display: flex; }
      #main-header > nav, .header-actions { display: none; width: 100%; }
      #main-header.menu-open > nav { display: block; }
      #main-header.menu-open .header-actions { display: flex; padding: .5rem 0 1.2rem; }
      nav ul { flex-direction: column; gap: 0; padding-top: .5rem; }
      nav a { display: block; padding: .8rem 0; border-bottom: 1px solid var(--line); }
    }
    @media (max-width: 700px) {
      .page-hero { padding: 8rem 1.25rem 6.5rem; }
      .stats { grid-template-columns: 1fr; }
      .settings-grid { grid-template-columns: 1fr; }
      .modal { flex-direction: column; height: 92vh; }
      .modal-media { flex: 0 0 42%; }
      .modal-side { max-width: none; min-width: 0; }
      .hero-inner .btn { width: 100%; }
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
      #main-header > nav, #main-header .header-actions { display: none; flex: 0 0 100%; background: #fff !important; }
      #main-header.menu-open > nav { display: block; order: 3; border-top: 1px solid var(--line); margin-top: .6rem; }
      #main-header.menu-open .header-actions { display: flex; order: 4; flex-wrap: wrap; justify-content: center; gap: .7rem; padding: 1rem 0 .6rem; }
      #main-header > nav ul { flex-direction: column; gap: 0; padding: 0; }
      #main-header > nav a { display: block; padding: .9rem .25rem; font-size: 1rem; color: var(--ink); opacity: 1; border-bottom: 1px solid var(--line); }
      #main-header > nav a.active { color: var(--moss); font-weight: 700; }
      #main-header .header-user { flex: 0 0 100%; order: -1; text-align: center; color: var(--muted); opacity: 1; }
      #main-header .header-actions a { flex: 1; min-height: 46px; color: var(--forest); }
      #main-header .header-actions .btn-login:hover { background: transparent; color: var(--forest); }
      #main-header > nav a.active { color: #b4531f; }
      #main-header .header-actions .btn-login.active { background: #27476e; border-color: #27476e; color: #fff; }

      /* Dashboard layout */
      body { overflow-x: hidden; }
      .page-hero { background: linear-gradient(165deg, #27476e, #6b3f68 60%, #c4654a); padding: 7rem 1.25rem 5.5rem; }
      .hero-inner { display: block; }
      .hero-title { font-size: clamp(2.2rem, 11vw, 3.2rem); overflow-wrap: anywhere; }
      .hero-title em, .eyebrow { color: #ffd08a; }
      .hero-sub { color: #fff; font-size: 1.02rem; margin-bottom: 1.4rem; }
      .hero-inner .btn { width: 100%; }
      .container { padding: 0 1rem 3rem; background: transparent; }
      .layout { grid-template-columns: minmax(0, 1fr); gap: 1.4rem; margin-top: -2.5rem; }
      .layout > * { min-width: 0; }
      .profile-card { position: static; padding: 1.8rem 1.25rem; border-top: 6px solid #f28a4b; }
      .stats { grid-template-columns: repeat(3, minmax(0, 1fr)); gap: .6rem; }
      .stat { padding: .9rem .4rem; text-align: center; color: #fff; }
      .stat:nth-child(1) { background: #b4531f; }
      .stat:nth-child(2) { background: #a83e62; }
      .stat:nth-child(3) { background: #236c9e; }
      .stat-top { justify-content: center; margin-bottom: .4rem; }
      .stat-top i { display: none; }
      .stat-lbl, .stat-num { color: #fff; font-size: .75rem; }
      .stat-num { font-size: 2rem; }
      .tabs { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); width: 100%; border-radius: 16px; }
      .tab-btn { padding: .65rem .3rem; white-space: normal; line-height: 1.3; min-height: 48px; border-radius: 12px; }
      .tab-btn.active { background: #27476e; }
      .posts-grid { grid-template-columns: minmax(0, 1fr); }
      .settings-grid { grid-template-columns: minmax(0, 1fr); }
      .settings-avatar { flex-wrap: wrap; padding: 1.25rem; }
      .field { padding: 1.2rem 1.1rem 0; }
      .input, .textarea, .bio-textarea { font-size: 16px; }
      .form-foot { flex-wrap: wrap; gap: .8rem; padding: 1.2rem 1.1rem; }
      .form-foot .btn { width: 100%; }
    }
  </style>

  <!-- Phone menu: a separate full-screen panel -->
  <style>
    #pp-btn, #pp-menu { display: none; }
    @media (max-width: 960px) {
      #main-header, #main-header.scrolled, #main-header.menu-open { background: #fff !important; -webkit-backdrop-filter: none !important; backdrop-filter: none !important; max-height: none !important; overflow: visible !important; flex-wrap: nowrap !important; transition: none !important; }
      #main-header > nav, #main-header > .header-actions, #main-header > .menu-toggle { display: none !important; }
      #pp-btn { display: block; order: 5; border: 0; border-radius: 999px; padding: .7rem 1.2rem; background: #27476e; color: #fff; font: 700 .95rem var(--body); }
      #pp-menu.open { display: flex; flex-direction: column; gap: .7rem; position: fixed; inset: 0; z-index: 100000; overflow-y: auto; background: #fff6e9; padding: 1rem 1.25rem 2.5rem; }
      #pp-menu .pp-top { display: flex; justify-content: space-between; align-items: center; margin-bottom: .5rem; font: 500 1.6rem var(--display); color: #27476e; }
      #pp-menu a, #pp-close { display: block; text-decoration: none; border: 0; border-radius: 14px; font: 700 1.05rem var(--body); }
      #pp-close { padding: .7rem 1.2rem; background: #27476e; color: #fff; font-size: .95rem; }
      #pp-menu .pp-link { padding: 1rem 1.2rem; background: #fff; color: #1d2038; border-left: 8px solid #f28a4b; }
      #pp-menu .pp-link:nth-of-type(2) { border-left-color: #3b8ec2; }
      #pp-menu .pp-link:nth-of-type(3) { border-left-color: #c85a7c; }
      #pp-menu .pp-link:nth-of-type(4) { border-left-color: #e3a83b; }
      #pp-menu .pp-user { margin-top: .8rem; text-align: center; color: #3f4a52; }
      #pp-menu .pp-act { padding: 1rem; text-align: center; background: #27476e; color: #fff; }
      #pp-menu .pp-out { background: #b4531f; }
      body.pp-lock { overflow: hidden; }
    }
  </style>

  <style>
    /* ── Folders (My Stories) ── */
    .folders { display: flex; gap: .8rem; overflow-x: auto; padding: .2rem .2rem 1.2rem; margin-bottom: .6rem; scrollbar-width: thin; }
    .folder { flex: none; display: flex; align-items: center; gap: .75rem; padding: .65rem 1.2rem .65rem .7rem; border-radius: 14px; border: 1.5px solid var(--line); background: #fff; color: var(--ink); font: inherit; text-align: left; cursor: pointer; transition: background .2s, border-color .2s, color .2s, transform .2s; }
    .folder:hover { border-color: var(--moss); transform: translateY(-2px); }
    .folder i { width: 38px; height: 38px; border-radius: 11px; display: grid; place-items: center; background: var(--mist); color: var(--gold-d); font-size: 1rem; }
    .folder-txt { display: block; min-width: 0; }
    .folder-name { display: block; font-weight: 600; font-size: .9rem; max-width: 170px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .folder-count { display: block; font-size: .74rem; color: var(--muted); }
    .folder.active { background: var(--forest); border-color: var(--forest); color: #fff; }
    .folder.active i { background: rgba(255,255,255,.1); color: var(--gold); }
    .folder.active .folder-count { color: rgba(255,255,255,.7); }
    .folder-rename { flex: none; align-self: center; position: sticky; right: .2rem; box-shadow: -10px 0 12px 4px #f3f6f2; width: 38px; height: 38px; border: 0; border-radius: 50%; background: var(--mist); color: var(--moss); cursor: pointer; display: none; }
    .folder-rename.show { display: grid; place-items: center; }
    .folder-rename:hover { background: #e9efe8; color: var(--forest); }
    .folder-edit { display: flex; flex-wrap: wrap; align-items: center; gap: .7rem; margin: -.2rem 0 1.4rem; padding: .8rem 1rem; border: 1.5px dashed var(--line); border-radius: 14px; background: #fff; }
    .folder-edit[hidden] { display: none; }
    .folder-edit-lbl { font-weight: 600; font-size: .85rem; color: var(--moss); }
    .folder-edit .input { flex: 1 1 200px; width: auto; padding: .6rem .9rem; }
    .folder-edit-btns { display: flex; gap: .5rem; }
    .badge-folder { display: inline-flex; align-items: center; gap: .35rem; margin: 0 0 .5rem .35rem; padding: .15rem .7rem; border-radius: 999px; background: #fbf0d9; color: #8a5f0f; font-size: .72rem; font-weight: 700; max-width: 100%; }

    /* ── Single / Batch switch ── */
    .mode-switch { display: inline-flex; gap: .2rem; padding: .3rem; border-radius: 999px; background: #fff; box-shadow: var(--shadow); margin-bottom: 1.5rem; max-width: 100%; }
    .mode-btn { display: inline-flex; align-items: center; gap: .5rem; background: none; border: 0; cursor: pointer; padding: .55rem 1.2rem; border-radius: 999px; font: 600 .85rem var(--body); color: var(--muted); white-space: nowrap; transition: background .2s, color .2s; }
    .mode-btn.active { background: var(--moss); color: #fff; }

    /* ── Batch uploader ── */
    #mode-batch .drop { min-height: 250px; padding: 2rem 1.2rem; cursor: default; }
    #mode-batch .drop.over { background: #e1ecdf; outline: 2px dashed var(--moss); outline-offset: -14px; }
    .batch-pick { display: flex; flex-wrap: wrap; justify-content: center; gap: .7rem; margin-top: 1rem; position: relative; z-index: 2; }
    .btn-outline { background: #fff; color: var(--forest); border-color: var(--line); }
    .btn-outline:hover { border-color: var(--moss); }
    .btn-solid { background: var(--forest); color: #fff; }
    .btn-solid:hover { background: var(--moss); }
    .field-row { display: grid; grid-template-columns: 1fr 1fr; }
    .field small.hint { display: block; margin-top: .35rem; color: var(--muted); font-size: .76rem; }
    .queue { list-style: none; margin: 1.4rem 1.8rem 0; display: grid; gap: .55rem; max-height: 380px; overflow-y: auto; }
    .queue:empty { display: none; }
    .q-item { position: relative; display: flex; align-items: center; gap: .8rem; padding: .55rem .7rem; border: 1px solid var(--line); border-radius: 12px; background: #fff; overflow: hidden; }
    .q-thumb { flex: none; width: 46px; height: 46px; border-radius: 9px; background: var(--mist) center/cover; display: grid; place-items: center; color: var(--moss); }
    .q-main { flex: 1; min-width: 0; }
    .q-name { font-size: .86rem; font-weight: 600; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .q-meta { font-size: .74rem; color: var(--muted); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .q-bar { position: absolute; left: 0; bottom: 0; height: 3px; width: 0; background: var(--gold); transition: width .15s; }
    .q-state { flex: none; font-size: .78rem; font-weight: 600; color: var(--muted); display: flex; align-items: center; gap: .4rem; }
    .q-item.done .q-state { color: #1f7a54; } .q-item.done .q-bar { background: #1f7a54; width: 100%; }
    .q-item.error { border-color: #f0c5c1; background: #fdf4f3; } .q-item.error .q-state { color: var(--danger); }
    .q-rm { flex: none; width: 30px; height: 30px; border: 0; border-radius: 50%; background: var(--mist); color: var(--muted); cursor: pointer; }
    .q-rm:hover { background: #e9efe8; color: var(--forest); }
    .shrink-opt { display: flex; align-items: flex-start; gap: .6rem; font-size: .88rem; font-weight: 600; cursor: pointer; line-height: 1.4; }
    .shrink-opt input { width: 18px; height: 18px; margin-top: .1rem; accent-color: var(--moss); flex: none; }
    .shrink-opt small { display: block; font-weight: 400; color: var(--muted); font-size: .78rem; }
    .batch-sum { font-size: .85rem; color: var(--muted); }
    .batch-btns { display: flex; gap: .6rem; }
    @media (max-width: 700px) {
      .field-row { grid-template-columns: 1fr; }
      .queue { margin: 1.2rem 1.1rem 0; }
      .mode-switch { display: grid; grid-template-columns: 1fr 1fr; width: 100%; border-radius: 16px; }
      .mode-btn { justify-content: center; padding: .7rem .4rem; border-radius: 12px; }
      .batch-btns { width: 100%; } .batch-btns .btn { flex: 1; }
      .batch-pick .btn { flex: 1 1 100%; }
    }
  </style>
</head>
<body>

<!-- ── HEADER (same as home page) ── -->
<header id="main-header">
  <a href="index.php" class="logo" aria-label="Pair and Path home">
    <svg class="logo-mark" viewBox="22 34 212 194" aria-hidden="true" focusable="false"><path d="M157.84 219.76Q156.24 219.76 155.76 219.2Q155.28 218.64 155.28 218.0Q158.16 217.52 160.88 213.76Q163.6 210.0 163.6 205.04Q163.6 197.2 158.48000000000002 189.92Q153.36 182.64 144.08 176.56Q134.8 170.48 122.4 166.07999999999998Q110.0 161.68 95.28 159.6Q89.84 167.28 83.04 173.76Q76.24000000000001 180.24 68.0 184.16000000000003Q59.760000000000005 188.08 50.16 188.08Q40.08 188.08 34.8 183.44Q29.52 178.8 29.52 172.72Q29.52 167.12 34.08 161.44Q38.64 155.76 48.0 152.0Q57.36 148.24 71.75999999999999 148.24Q82.80000000000001 148.24 94.16 150.16Q98.16 143.12 101.36 136.07999999999998Q104.56 129.04 106.96000000000001 122.8Q91.12 122.16 82.0 117.92Q72.88 113.68 69.03999999999999 107.28Q65.2 100.88 65.2 94.16Q65.2 85.67999999999999 70.32 78.08Q75.44 70.48 84.24 65.68Q93.03999999999999 60.879999999999995 103.92 60.879999999999995Q105.2 60.879999999999995 105.52000000000001 61.839999999999996Q105.84 62.8 105.84 63.44Q99.76 63.44 94.08000000000001 66.16Q88.4 68.88 83.92 73.44Q79.44 78.0 76.8 83.6Q74.16 89.2 74.16 95.12Q74.16 100.88 77.2 106.4Q80.24000000000001 111.92 87.60000000000001 115.6Q94.96000000000001 119.28 108.24 119.6Q109.68 115.92 110.72 112.80000000000001Q111.76 109.68 112.56 107.44Q116.4 95.92 120.80000000000001 84.56Q125.2 73.2 130.88 63.92Q136.56 54.64 144.4 49.04Q152.24 43.44 163.12 43.44Q170.16 43.44 174.07999999999998 47.44Q178.0 51.44 178.0 58.480000000000004Q178.0 65.36 174.8 73.6Q171.6 81.84 165.84 90.0Q160.08 98.16 152.24 105.2Q144.4 112.24000000000001 135.12 116.88Q125.84 121.52 115.60000000000001 122.64Q113.2 127.75999999999999 109.52000000000001 135.51999999999998Q105.84 143.28 100.72 151.44Q114.64 154.64 127.03999999999999 160.07999999999998Q139.44 165.52 148.95999999999998 172.48000000000002Q158.48 179.44 163.92000000000002 187.36Q169.36 195.28 169.36 203.12Q169.36 210.16 165.84 214.95999999999998Q162.32 219.76 157.84 219.76ZM163.12 51.599999999999994Q156.24 51.599999999999994 150.16 57.599999999999994Q144.07999999999998 63.599999999999994 138.56 73.44Q133.04000000000002 83.28 127.76000000000002 95.28Q122.48 107.28 117.2 119.12Q126.64 117.84 134.8 113.36Q142.96 108.88 149.68 102.4Q156.4 95.92 161.2 88.56Q166.0 81.2 168.56 74.08Q171.12 66.96 171.12 61.36Q171.12 56.879999999999995 169.2 54.239999999999995Q167.28 51.599999999999994 163.12 51.599999999999994ZM33.52 174.96Q33.52 178.96 37.84 181.92000000000002Q42.16 184.88 50.16 184.88Q62.0 184.88 71.6 177.28Q81.2 169.68 88.72 158.8Q80.24000000000001 158.0 71.75999999999999 158.0Q58.64 158.0 50.16 160.64Q41.68 163.28 37.6 167.2Q33.52 171.12 33.52 174.96Z" fill="currentColor"/><path d="M205.84 219.76Q204.24 219.76 203.76 219.2Q203.28 218.64 203.28 218.0Q206.16 217.52 208.88 213.76Q211.6 210.0 211.6 205.04Q211.6 197.2 206.48000000000002 189.92Q201.36 182.64 192.08 176.56Q182.8 170.48 170.4 166.07999999999998Q158.0 161.68 143.28 159.6Q137.84 167.28 131.04000000000002 173.76Q124.24000000000001 180.24 116.0 184.16000000000003Q107.76 188.08 98.16 188.08Q88.08 188.08 82.8 183.44Q77.52 178.8 77.52 172.72Q77.52 167.12 82.08 161.44Q86.64 155.76 96.0 152.0Q105.36 148.24 119.75999999999999 148.24Q130.8 148.24 142.16 150.16Q146.16 143.12 149.36 136.07999999999998Q152.56 129.04 154.96 122.8Q139.12 122.16 130.0 117.92Q120.88 113.68 117.03999999999999 107.28Q113.2 100.88 113.2 94.16Q113.2 85.67999999999999 118.32 78.08Q123.44 70.48 132.24 65.68Q141.04 60.879999999999995 151.92000000000002 60.879999999999995Q153.2 60.879999999999995 153.51999999999998 61.839999999999996Q153.84 62.8 153.84 63.44Q147.76 63.44 142.07999999999998 66.16Q136.4 68.88 131.92000000000002 73.44Q127.44 78.0 124.8 83.6Q122.16 89.2 122.16 95.12Q122.16 100.88 125.2 106.4Q128.24 111.92 135.60000000000002 115.6Q142.96 119.28 156.24 119.6Q157.68 115.92 158.72 112.80000000000001Q159.76 109.68 160.56 107.44Q164.4 95.92 168.8 84.56Q173.2 73.2 178.88 63.92Q184.56 54.64 192.4 49.04Q200.24 43.44 211.12 43.44Q218.16 43.44 222.07999999999998 47.44Q226.0 51.44 226.0 58.480000000000004Q226.0 65.36 222.8 73.6Q219.6 81.84 213.84 90.0Q208.08 98.16 200.24 105.2Q192.4 112.24000000000001 183.12 116.88Q173.84 121.52 163.60000000000002 122.64Q161.2 127.75999999999999 157.51999999999998 135.51999999999998Q153.84 143.28 148.72 151.44Q162.64 154.64 175.04 160.07999999999998Q187.44 165.52 196.95999999999998 172.48000000000002Q206.48 179.44 211.92000000000002 187.36Q217.36 195.28 217.36 203.12Q217.36 210.16 213.84 214.95999999999998Q210.32 219.76 205.84 219.76ZM211.12 51.599999999999994Q204.24 51.599999999999994 198.16 57.599999999999994Q192.07999999999998 63.599999999999994 186.56 73.44Q181.04000000000002 83.28 175.76000000000002 95.28Q170.48000000000002 107.28 165.2 119.12Q174.64 117.84 182.8 113.36Q190.96 108.88 197.68 102.4Q204.4 95.92 209.2 88.56Q214.0 81.2 216.56 74.08Q219.12 66.96 219.12 61.36Q219.12 56.879999999999995 217.2 54.239999999999995Q215.28 51.599999999999994 211.12 51.599999999999994ZM81.52 174.96Q81.52 178.96 85.84 181.92000000000002Q90.16 184.88 98.16 184.88Q110.0 184.88 119.6 177.28Q129.2 169.68 136.72 158.8Q128.24 158.0 119.75999999999999 158.0Q106.64 158.0 98.16 160.64Q89.68 163.28 85.6 167.2Q81.52 171.12 81.52 174.96Z" fill="#d9962a"/></svg>
    <span class="logo-text">Pair <em>&amp;</em> Path</span>
  </a>
  <nav>
    <ul>
      <li><a href="index.php">Home</a></li>
      <li><a href="all-posts.php">Trail Log</a></li>
      <li><a href="index.php#about">About Us</a></li>
      <li><a href="index.php#contact">Write to Us</a></li>
    </ul>
  </nav>
  <div class="header-actions">
    <a href="dashboard.php" class="btn-login active">Account</a>
    <span class="header-user"><?= htmlspecialchars($user['name']) ?></span>
    <a href="logout.php" class="btn-login">Log out</a>
  </div>
  <button class="menu-toggle" id="menu-toggle" aria-label="Toggle menu">
    <span></span><span></span><span></span>
  </button>
  <button type="button" id="pp-btn">Menu</button>
  </header>
  <div id="pp-menu" role="dialog" aria-label="Menu">
    <div class="pp-top"><span>Menu</span><button type="button" id="pp-close">Close</button></div>
    <a class="pp-link" href="index.php">Home</a>
    <a class="pp-link" href="all-posts.php">Trail Log</a>
    <a class="pp-link" href="index.php#about">About Us</a>
    <a class="pp-link" href="index.php#contact">Write to Us</a>
    <a class="pp-act" href="dashboard.php">My account</a>
    <a class="pp-act" href="chat.php">Chat</a>
    <a class="pp-act pp-out" href="logout.php">Log out</a>
  </div>
  <script>
    (function () {
      const menu = document.getElementById('pp-menu');
      const set = open => { menu.classList.toggle('open', open); document.body.classList.toggle('pp-lock', open); };
      document.getElementById('pp-btn').addEventListener('click', () => set(true));
      document.getElementById('pp-close').addEventListener('click', () => set(false));
      menu.querySelectorAll('a').forEach(a => a.addEventListener('click', e => {
        set(false);
        if (a.dataset.open) { e.preventDefault(); e.stopPropagation(); document.getElementById(a.dataset.open).click(); }
      }));
    })();
  </script>


<!-- ── HEADER BAND ── -->
<section class="page-hero">
  <div class="hero-inner">
    <div>
      <div class="eyebrow">Your travel journal</div>
      <h1 class="hero-title">Welcome back,<br><em><?= htmlspecialchars($user['name']) ?>.</em></h1>
      <p class="hero-sub">Manage your stories, update your profile, and share your next outdoor escape.</p>
    </div>
    <button class="btn btn-primary" onclick="showTab('create')"><i class="fas fa-plus"></i> New Story</button>
  </div>
</section>

<!-- ── MAIN ── -->
<main class="container">
  <div class="layout">

    <!-- PROFILE CARD -->
    <aside class="profile-card">
      <div class="avatar-wrap">
        <div class="avatar">
          <?php if ($hasPic): ?>
            <img src="profiles/<?= htmlspecialchars($user['profile_pic']) ?>" alt="">
          <?php else: ?>
            <div><?= $initial ?></div>
          <?php endif; ?>
        </div>
        <div class="avatar-edit" onclick="document.getElementById('quick-avatar-input').click()" title="Change photo"><i class="fas fa-camera"></i></div>
        <form id="quick-avatar-form" method="POST" action="update_profile.php" enctype="multipart/form-data" style="display:none">
          <input type="file" id="quick-avatar-input" name="profile_pic" accept="image/*">
          <input type="hidden" name="name" value="<?= htmlspecialchars($user['name']) ?>">
          <input type="hidden" name="email" value="<?= htmlspecialchars($user['email']) ?>">
        </form>
      </div>

      <div class="profile-name"><?= htmlspecialchars($user['name']) ?></div>
      <div class="profile-email"><?= htmlspecialchars($user['email']) ?></div>
      <?php if (!empty($user['status'])): ?>
        <span class="profile-role"><?= htmlspecialchars($user['status']) ?></span>
      <?php endif; ?>

      <div class="profile-divider"></div>

      <div class="bio-label"><span>About</span><button type="button" onclick="openBioEdit()">Edit</button></div>
      <div id="bio-display" class="bio-text <?= empty($user['bio']) ? 'empty' : '' ?>"><?= !empty($user['bio']) ? htmlspecialchars($user['bio']) : 'Add a short bio to introduce yourself.' ?></div>
      <div class="bio-edit" id="bio-edit">
        <textarea class="bio-textarea" id="bio-textarea" rows="4" maxlength="150" placeholder="Write something about yourself…"><?= htmlspecialchars($user['bio'] ?? '') ?></textarea>
        <div class="bio-actions">
          <button class="btn btn-primary btn-sm" type="button" onclick="saveBio()">Save</button>
          <button class="btn btn-outline btn-sm" type="button" onclick="closeBioEdit()">Cancel</button>
        </div>
      </div>
    </aside>

    <!-- CONTENT -->
    <section>
      <div class="stats">
        <div class="stat">
          <div class="stat-top"><span class="stat-lbl">Stories</span><i class="fas fa-book-open"></i></div>
          <div class="stat-num"><?= (int)$postCount ?></div>
        </div>
        <div class="stat">
          <div class="stat-top"><span class="stat-lbl">Reactions</span><i class="fas fa-heart"></i></div>
          <div class="stat-num"><?= (int)$reactCount ?></div>
        </div>
        <div class="stat">
          <div class="stat-top"><span class="stat-lbl">Comments</span><i class="fas fa-comment"></i></div>
          <div class="stat-num"><?= (int)$commentCount ?></div>
        </div>
      </div>

      <div class="tabs">
        <button class="tab-btn active" id="tab-posts-btn" onclick="showTab('posts')">My Stories</button>
        <button class="tab-btn" id="tab-create-btn" onclick="showTab('create')">New Story</button>
        <button class="tab-btn" id="tab-settings-btn" onclick="showTab('settings')">Account Settings</button>
      </div>

      <!-- POSTS -->
      <div class="tab-panel active" id="tab-posts">
        <div class="section-head">
          <h2 class="section-title">Your <em>stories</em></h2>
        </div>
        <?php if (!empty($folders)): ?>
        <div class="folders" id="folders">
          <button type="button" class="folder active" data-folder="" onclick="filterFolder(this)">
            <i class="fas fa-layer-group"></i>
            <span class="folder-txt"><span class="folder-name">All stories</span><span class="folder-count"><?= count($postsAll) ?> items</span></span>
          </button>
          <?php foreach ($folders as $fname => $fcount): ?>
          <button type="button" class="folder" data-folder="<?= htmlspecialchars($fname) ?>" onclick="filterFolder(this)">
            <i class="fas fa-folder"></i>
            <span class="folder-txt"><span class="folder-name"><?= htmlspecialchars($fname) ?></span><span class="folder-count"><?= (int)$fcount ?> <?= $fcount === 1 ? 'item' : 'items' ?></span></span>
          </button>
          <?php endforeach; ?>
          <button type="button" class="folder-rename" id="folder-rename" onclick="openFolderEdit()" title="Rename this folder" aria-label="Rename this folder"><i class="fas fa-pen"></i></button>
        </div>
        <div class="folder-edit" id="folder-edit" hidden>
          <span class="folder-edit-lbl"><i class="fas fa-folder-open"></i> Folder name</span>
          <input class="input" type="text" id="folder-edit-input" maxlength="80" aria-label="Folder name">
          <div class="folder-edit-btns">
            <button type="button" class="btn btn-primary btn-sm" onclick="saveFolderName()">Save name</button>
            <button type="button" class="btn btn-outline btn-sm" onclick="closeFolderEdit()">Cancel</button>
          </div>
        </div>
        <?php endif; ?>
        <div class="posts-grid">
          <?php if (empty($postsAll)): ?>
            <div class="empty-state">
              <i class="far fa-compass"></i>
              <h3>No stories yet</h3>
              <p>Share your first photo or video from the trail.</p>
              <button class="btn btn-primary btn-sm" onclick="showTab('create')">Create a story</button>
            </div>
          <?php else: ?>
            <?php foreach ($postsAll as $row): ?>
            <article class="post-card" data-folder="<?= htmlspecialchars($row['folder'] ?? '') ?>" onclick="openPostModal(<?= (int)$row['id'] ?>)">
              <div class="post-thumb">
                <?php if (isVideo($row['file_name'])): ?>
                  <video src="<?= htmlspecialchars(media_url($row['file_name'])) ?>" muted preload="metadata"></video>
                  <span class="badge-video"><i class="fas fa-play"></i> Video</span>
                <?php else: ?>
                  <img src="<?= htmlspecialchars(media_url($row['file_name'])) ?>"
                       alt="<?= htmlspecialchars($row['title']) ?>"
                       onerror="this.src='https://images.unsplash.com/photo-1464822759023-fed622ff2c3b?auto=format&fit=crop&w=600&q=60'">
                <?php endif; ?>
              </div>
              <div class="post-body">
                <?php if (!empty($row['category'])): ?>
                  <span class="badge-cat"><?= htmlspecialchars($row['category']) ?></span>
                <?php endif; ?>
                <?php if (!empty($row['folder'])): ?>
                  <span class="badge-folder"><i class="fas fa-folder"></i> <?= htmlspecialchars($row['folder']) ?></span>
                <?php endif; ?>
                <div class="post-date"><?= !empty($row['uploaded_at']) ? date('M j, Y', strtotime($row['uploaded_at'])) : '' ?></div>
                <h3 class="post-title"><?= htmlspecialchars($row['title']) ?></h3>
                <?php if (!empty($row['description'])): ?>
                  <p class="post-desc"><?= htmlspecialchars($row['description']) ?></p>
                <?php endif; ?>
              </div>
            </article>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </div>

      <!-- CREATE -->
      <div class="tab-panel" id="tab-create">
        <div class="section-head">
          <h2 class="section-title">Share a <em>new story</em></h2>
        </div>
        <div class="mode-switch" role="tablist">
          <button type="button" class="mode-btn active" id="mode-single-btn" onclick="setUploadMode('single')"><i class="far fa-image"></i> Single story</button>
          <button type="button" class="mode-btn" id="mode-batch-btn" onclick="setUploadMode('batch')"><i class="fas fa-folder-open"></i> Batch &amp; folder</button>
        </div>
        <div class="form-card" id="mode-single">
          <form action="upload_process_user.php" method="POST" enctype="multipart/form-data" id="post-form">
            <div class="drop" id="create-drop">
              <input type="file" name="file" id="media-input" accept="image/*,video/mp4,video/webm" required>
              <div id="drop-placeholder">
                <div class="drop-icon"><i class="far fa-image"></i></div>
                <div class="drop-title">Drop your photo or video here</div>
                <small>or click to browse · JPG, PNG, MP4, WEBM</small>
              </div>
              <div class="media-preview" id="media-preview">
                <img id="preview-img" src="" alt="" style="display:none">
                <video id="preview-vid" autoplay muted loop playsinline style="display:none"></video>
              </div>
              <button type="button" class="change-btn" onclick="event.stopPropagation(); document.getElementById('media-input').click()">Change</button>
            </div>

            <div class="field">
              <label for="title-input">Title</label>
              <input class="input" type="text" name="title" id="title-input" placeholder="Give your story a title" required maxlength="120">
            </div>
            <div class="field">
              <label for="category-input">Category</label>
              <select class="input" name="category" id="category-input" required>
                <option value="" disabled selected>Choose a category</option>
                <option value="Leonabelle's Pic">Leonabelle's Pic</option>
                <option value="Lei's Pic">Lei's Pic</option>
                <option value="Us">Us</option>
              </select>
            </div>
            <div class="field">
              <label for="desc-input">Caption</label>
              <textarea class="textarea" name="description" id="desc-input" placeholder="Tell us about the place, the trail, the moment…" maxlength="500"></textarea>
            </div>
            <div class="field">
              <label class="shrink-opt"><input type="checkbox" id="single-shrink" checked><span>Resize photo for faster upload<small>Shrunk to 2000 px on the long edge before sending. Videos and GIFs are never changed.</small></span></label>
            </div>
            <div class="form-foot">
              <span class="char-hint" id="char-count">0 / 500</span>
              <button type="submit" class="btn btn-primary" id="share-btn">Publish</button>
            </div>
          </form>
        </div>
        <!-- Batch / folder upload -->
        <div class="form-card" id="mode-batch" style="display:none">
          <div class="drop" id="batch-drop">
            <div class="drop-icon"><i class="fas fa-folder-open"></i></div>
            <div class="drop-title">Drop photos, videos or a whole folder</div>
            <small>JPG, PNG, GIF, WEBP, MP4, WEBM &middot; up to 50 MB each</small>
            <div class="batch-pick">
              <button type="button" class="btn btn-solid btn-sm" id="pick-files"><i class="fas fa-images"></i> Choose files</button>
              <button type="button" class="btn btn-outline btn-sm" id="pick-folder"><i class="fas fa-folder-plus"></i> Choose folder</button>
            </div>
          </div>
          <input type="file" id="batch-files" multiple accept="image/*,video/mp4,video/webm" hidden>
          <input type="file" id="batch-folder" webkitdirectory multiple hidden>

          <div class="field-row">
            <div class="field">
              <label for="batch-folder-name">Folder name <span style="font-weight:400;color:var(--muted)">(optional)</span></label>
              <input class="input" type="text" id="batch-folder-name" maxlength="80" placeholder="e.g. Tagaytay Trip">
              <small class="hint">Leave blank to use each folder's own name.</small>
            </div>
            <div class="field">
              <label for="batch-category">Category</label>
              <select class="input" id="batch-category">
                <option value="" disabled selected>Choose a category</option>
                <option value="Leonabelle's Pic">Leonabelle's Pic</option>
                <option value="Lei's Pic">Lei's Pic</option>
                <option value="Us">Us</option>
              </select>
            </div>
          </div>
          <div class="field">
            <label for="batch-desc">Caption <span style="font-weight:400;color:var(--muted)">(optional, applied to all)</span></label>
            <textarea class="textarea" id="batch-desc" maxlength="500" placeholder="Tell us about the place, the trail, the moment…"></textarea>
            <small class="hint">Each story's title is taken from its file name.</small>
          </div>

          <ul class="queue" id="batch-queue"></ul>

          <div class="field">
            <label class="shrink-opt"><input type="checkbox" id="batch-shrink" checked><span>Resize photos for faster upload<small>Photos are shrunk to 2000 px on the long edge before sending. Videos and GIFs are never changed.</small></span></label>
          </div>

          <div class="form-foot">
            <span class="batch-sum" id="batch-sum">No files selected</span>
            <div class="batch-btns">
              <button type="button" class="btn btn-outline" id="batch-clear" disabled>Clear</button>
              <button type="button" class="btn btn-primary" id="batch-go" disabled>Upload all</button>
            </div>
          </div>
        </div>
      </div>

      <!-- SETTINGS -->
      <div class="tab-panel" id="tab-settings">
        <div class="section-head">
          <h2 class="section-title">Account <em>settings</em></h2>
        </div>
        <div class="form-card">
          <form method="POST" action="update_profile.php" enctype="multipart/form-data">
            <div class="settings-avatar">
              <div class="pic">
                <?php if ($hasPic): ?>
                  <img src="profiles/<?= htmlspecialchars($user['profile_pic']) ?>" alt="" id="settings-avatar-img">
                <?php else: ?>
                  <span><?= $initial ?></span>
                <?php endif; ?>
              </div>
              <div>
                <div style="font-weight:600;margin-bottom:8px"><?= htmlspecialchars($user['name']) ?></div>
                <button type="button" class="btn btn-outline btn-sm" onclick="document.getElementById('pic-input').click()">Change photo</button>
                <input type="file" name="profile_pic" id="pic-input" accept="image/*">
              </div>
            </div>

            <div class="settings-grid">
              <div class="field">
                <label for="s-name">Name</label>
                <input class="input" type="text" id="s-name" name="name" value="<?= htmlspecialchars($user['name']) ?>" required>
              </div>
              <div class="field">
                <label for="s-email">Email</label>
                <input class="input" type="email" id="s-email" name="email" value="<?= htmlspecialchars($user['email']) ?>" required>
              </div>
              <div class="field full">
                <label for="s-bio">Bio</label>
                <input class="input" type="text" id="s-bio" name="bio" value="<?= htmlspecialchars($user['bio'] ?? '') ?>" placeholder="A short line about you" maxlength="150">
              </div>
              <div class="field full">
                <label>Account status</label>
                <input class="input" type="text" value="<?= htmlspecialchars($user['status']) ?>" disabled>
              </div>
            </div>

            <div class="form-foot">
              <span></span>
              <button type="submit" class="btn btn-primary">Save changes</button>
            </div>
          </form>
        </div>
      </div>
    </section>
  </div>
</main>

<!-- POST MODAL -->
<div class="modal-backdrop" id="post-modal-backdrop" onclick="closePostModal(event)">
  <div class="modal" role="dialog" aria-modal="true" aria-labelledby="modal-title">
    <div class="modal-media" id="post-modal-media"></div>
    <div class="modal-side">
      <div class="modal-head">
        <div class="pic">
          <?php if ($hasPic): ?>
            <img src="profiles/<?= htmlspecialchars($user['profile_pic']) ?>" alt="">
          <?php else: ?>
            <?= $initial ?>
          <?php endif; ?>
        </div>
        <div>
          <span class="who"><?= htmlspecialchars($user['name']) ?></span>
          <span class="sub" id="modal-sub"></span>
        </div>
        <button class="modal-close" type="button" onclick="forceClosePostModal()" aria-label="Close">&times;</button>
      </div>
      <div class="modal-body">
        <div class="modal-cat" id="modal-cat" style="display:none"></div>
        <h3 class="modal-title" id="modal-title"></h3>
        <p class="modal-desc" id="modal-desc"></p>

        <div class="modal-meta">
          <div class="modal-meta-title">Details</div>
          <dl>
            <div class="row"><dt><i class="far fa-calendar"></i> Posted</dt><dd id="modal-date"></dd></div>
            <div class="row"><dt><i class="far fa-image"></i> Format</dt><dd id="modal-type"></dd></div>
          </dl>
        </div>
      </div>
      <div class="modal-foot">
        <a class="btn btn-outline btn-sm" id="modal-full" href="#" target="_blank" rel="noopener"><i class="fas fa-up-right-from-square"></i> Full size</a>
        <button class="btn btn-danger btn-sm" type="button" onclick="confirmDelete()"><i class="fas fa-trash-alt"></i> Delete</button>
      </div>
    </div>
  </div>
</div>

<div class="confirm-backdrop" id="confirm-backdrop" onclick="if (event.target === this) closeDeleteConfirm()">
  <div class="confirm-box" role="alertdialog" aria-modal="true" aria-labelledby="confirm-title" aria-describedby="confirm-text">
    <div class="confirm-icon"><i class="fas fa-trash-alt"></i></div>
    <h3 class="confirm-title" id="confirm-title">Delete this story?</h3>
    <p class="confirm-text" id="confirm-text">This cannot be undone.</p>
    <div class="confirm-actions">
      <button type="button" class="btn btn-outline" id="confirm-cancel" onclick="closeDeleteConfirm()">Cancel</button>
      <button type="button" class="btn btn-delete" id="confirm-yes" onclick="doDelete()">Yes, delete</button>
    </div>
  </div>
</div>

<div class="toast" id="toast"></div>

<script>
const postsData = <?= json_encode(array_map(function($r) {
  return [
    'id'          => $r['id'],
    'title'       => $r['title'],
    'description' => $r['description'],
    'category'    => $r['category'] ?? '',
    'folder'      => $r['folder'] ?? '',
    'file_name'   => $r['file_name'],
    'uploaded_at' => $r['uploaded_at'],
  ];
}, $postsAll), JSON_HEX_TAG | JSON_HEX_AMP) ?>;

// ── NAV scroll state ──
const topnav = document.getElementById('main-header');
const onScroll = () => topnav.classList.toggle('scrolled', window.scrollY > 40);
window.addEventListener('scroll', onScroll, { passive: true }); onScroll();
document.getElementById('menu-toggle').addEventListener('click', () => topnav.classList.toggle('menu-open'));
topnav.querySelectorAll('nav a').forEach(a => a.addEventListener('click', () => topnav.classList.remove('menu-open')));

// ── TABS ──
function showTab(name) {
  document.querySelectorAll('.tab-panel').forEach(p => p.classList.remove('active'));
  document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
  document.getElementById('tab-' + name).classList.add('active');
  const btn = document.getElementById('tab-' + name + '-btn');
  if (btn) btn.classList.add('active');
  const y = document.querySelector('.tabs').getBoundingClientRect().top + window.scrollY - 110;
  window.scrollTo({ top: y, behavior: 'smooth' });
}

// ── BIO EDIT ──
function openBioEdit() {
  document.getElementById('bio-display').style.display = 'none';
  document.getElementById('bio-edit').classList.add('open');
  document.getElementById('bio-textarea').focus();
}
function closeBioEdit() {
  document.getElementById('bio-display').style.display = '';
  document.getElementById('bio-edit').classList.remove('open');
}
function saveBio() {
  const val = document.getElementById('bio-textarea').value.trim();
  const fd = new FormData();
  fd.append('name', <?= json_encode($user['name']) ?>);
  fd.append('email', <?= json_encode($user['email']) ?>);
  fd.append('bio', val);
  fetch('update_profile.php', { method: 'POST', body: fd })
    .then(() => {
      const disp = document.getElementById('bio-display');
      disp.textContent = val || 'Add a short bio to introduce yourself.';
      disp.classList.toggle('empty', !val);
      const sbio = document.getElementById('s-bio');
      if (sbio) sbio.value = val;
      closeBioEdit();
      showToast('Bio updated');
    })
    .catch(() => showToast('Error saving bio'));
}

// ── AVATAR ──
document.getElementById('quick-avatar-input').addEventListener('change', function() {
  if (this.files[0]) document.getElementById('quick-avatar-form').submit();
});
document.getElementById('pic-input').addEventListener('change', function() {
  if (this.files[0]) {
    const si = document.getElementById('settings-avatar-img');
    if (si) si.src = URL.createObjectURL(this.files[0]);
  }
});

// ── CREATE: media preview ──
const mediaInput = document.getElementById('media-input');
const createDrop = document.getElementById('create-drop');
const mediaPreview = document.getElementById('media-preview');
const prevImg = document.getElementById('preview-img');
const prevVid = document.getElementById('preview-vid');
const dropPlaceholder = document.getElementById('drop-placeholder');
const descInput = document.getElementById('desc-input');
const charCount = document.getElementById('char-count');

mediaInput.addEventListener('change', function() {
  const file = this.files[0]; if (!file) return;
  const url = URL.createObjectURL(file);
  const isVid = file.type.startsWith('video/');
  prevImg.style.display = isVid ? 'none' : 'block';
  prevVid.style.display = isVid ? 'block' : 'none';
  if (isVid) prevVid.src = url; else prevImg.src = url;
  mediaPreview.classList.add('show');
  createDrop.classList.add('has-preview');
  dropPlaceholder.style.display = 'none';
});
descInput.addEventListener('input', function() {
  const n = this.value.length;
  charCount.textContent = n + ' / 500';
  charCount.classList.toggle('warn', n > 450);
});
createDrop.addEventListener('dragover', e => { e.preventDefault(); createDrop.style.background = '#e9efe8'; });
createDrop.addEventListener('dragleave', () => { createDrop.style.background = ''; });
createDrop.addEventListener('drop', e => {
  e.preventDefault(); createDrop.style.background = '';
  const file = e.dataTransfer.files[0];
  if (file) {
    const dt = new DataTransfer(); dt.items.add(file);
    mediaInput.files = dt.files;
    mediaInput.dispatchEvent(new Event('change'));
  }
});

// ── POST MODAL ──
let currentPostId = null;
function openPostModal(id) {
  const p = postsData.find(x => x.id == id);
  if (!p) return;
  currentPostId = id;
  const media = document.getElementById('post-modal-media');
  media.innerHTML = '';
  const isVid = /\.(mp4|webm)$/i.test(p.file_name);
  const src = /^https?:/i.test(p.file_name) ? p.file_name : 'uploads/' + p.file_name;
  const el = document.createElement(isVid ? 'video' : 'img');
  el.src = src;
  if (isVid) { el.controls = true; el.autoplay = true; el.muted = true; el.loop = true; }
  media.appendChild(el);
  // blurred copy of the photo behind it (photos only)
  if (isVid) media.style.removeProperty('--bg');
  else media.style.setProperty('--bg', 'url("' + encodeURI(src) + '")');

  const catEl = document.getElementById('modal-cat');
  const dots = { "Leonabelle's Pic": '#e3a83b', "Lei's Pic": '#2d5b4c', 'Us': '#c4577a' };
  catEl.textContent = p.category || '';
  catEl.style.setProperty('--dot', dots[p.category] || '#2d5b4c');
  catEl.style.display = p.category ? 'inline-flex' : 'none';

  document.getElementById('modal-title').textContent = p.title;
  document.getElementById('modal-desc').textContent = p.description || '';

  const when = p.uploaded_at ? new Date(p.uploaded_at.replace(' ', 'T')) : null;
  const okDate = when && !isNaN(when);
  document.getElementById('modal-sub').textContent = okDate
    ? 'Posted ' + when.toLocaleDateString('en-US', {month:'short', day:'numeric', year:'numeric'})
    : '';
  document.getElementById('modal-date').textContent = okDate
    ? when.toLocaleDateString('en-US', {month:'long', day:'numeric', year:'numeric'}) + ' · ' +
      when.toLocaleTimeString('en-US', {hour:'numeric', minute:'2-digit'})
    : '\u2014';
  document.getElementById('modal-type').textContent = (isVid ? 'Video' : 'Photo') +
    ' \u00b7 ' + (p.file_name.split('.').pop() || '').toUpperCase();
  document.getElementById('modal-full').href = src;
  document.getElementById('post-modal-backdrop').classList.add('open');
  document.body.style.overflow = 'hidden';
}
function forceClosePostModal() {
  document.getElementById('post-modal-backdrop').classList.remove('open');
  document.getElementById('post-modal-media').innerHTML = '';
  document.body.style.overflow = '';
}
function closePostModal(e) {
  if (e && e.target !== document.getElementById('post-modal-backdrop')) return;
  forceClosePostModal();
}
document.addEventListener('keydown', e => {
  if (e.key !== 'Escape') return;
  if (document.getElementById('confirm-backdrop').classList.contains('open')) closeDeleteConfirm();
  else forceClosePostModal();
});

function confirmDelete() {
  if (!currentPostId) return;
  const p = postsData.find(x => x.id == currentPostId);
  const t = document.getElementById('confirm-text');
  t.textContent = '';
  t.append('You are about to delete ');
  const b = document.createElement('strong');
  b.textContent = '\u201c' + (p ? p.title : 'this story') + '\u201d';
  t.append(b, '. This cannot be undone.');
  document.getElementById('confirm-backdrop').classList.add('open');
  document.getElementById('confirm-cancel').focus();
}
function closeDeleteConfirm() {
  document.getElementById('confirm-backdrop').classList.remove('open');
}
function doDelete() {
  if (!currentPostId) return;
  window.location.href = 'delete_post.php?id=' + currentPostId;
}

// ── SHRINK PHOTOS BEFORE UPLOAD ──
const SHRINK_MAX = 2000;
async function shrinkImage(file) {
  try {
    if (!/\.(jpe?g|jfif|png|webp)$/i.test(file.name)) return file;           // gif / video: leave alone
    const keepAlpha = /\.(png|webp)$/i.test(file.name);
    let bmp;
    if (window.createImageBitmap) bmp = await createImageBitmap(file);
    else bmp = await new Promise((ok, no) => { const i = new Image(); i.onload = () => ok(i); i.onerror = no; i.src = URL.createObjectURL(file); });
    const w0 = bmp.width, h0 = bmp.height;
    const scale = Math.min(1, SHRINK_MAX / Math.max(w0, h0));
    if (scale === 1 && file.size < 1.2 * 1048576) { if (bmp.close) bmp.close(); return file; }   // already small
    const w = Math.round(w0 * scale), h = Math.round(h0 * scale);
    const c = document.createElement('canvas'); c.width = w; c.height = h;
    const ctx = c.getContext('2d');
    if (!keepAlpha) { ctx.fillStyle = '#fff'; ctx.fillRect(0, 0, w, h); }
    ctx.drawImage(bmp, 0, 0, w, h);
    if (bmp.close) bmp.close();
    const type = keepAlpha ? 'image/webp' : 'image/jpeg';
    const blob = await new Promise(r => c.toBlob(r, type, keepAlpha ? 0.9 : 0.82));
    if (!blob || blob.type !== type || blob.size >= file.size) return file;    // browser can't encode, or no saving
    return new File([blob], file.name.replace(/\.[^.]+$/, '') + (keepAlpha ? '.webp' : '.jpg'), { type, lastModified: Date.now() });
  } catch (e) { return file; }
}

// Single story form: shrink, then submit
(function () {
  const form = document.getElementById('post-form'), input = document.getElementById('media-input');
  form.addEventListener('submit', async e => {
    const chk = document.getElementById('single-shrink'), f = input.files[0];
    if (!chk || !chk.checked || !f || form.dataset.shrunk) return;
    e.preventDefault();
    const btn = document.getElementById('share-btn');
    btn.disabled = true; btn.textContent = 'Optimizing…';
    const small = await shrinkImage(f);
    if (small !== f) { const dt = new DataTransfer(); dt.items.add(small); input.files = dt.files; }
    btn.textContent = 'Publishing…';
    form.dataset.shrunk = '1';
    form.submit();
  });
})();

// ── FOLDER FILTER ──
let activeFolder = '';
function filterFolder(btn) {
  document.querySelectorAll('.folder').forEach(f => f.classList.toggle('active', f === btn));
  const name = btn.dataset.folder;
  activeFolder = name;
  const rn = document.getElementById('folder-rename');
  if (rn) rn.classList.toggle('show', !!name);
  closeFolderEdit();
  document.querySelectorAll('.posts-grid .post-card').forEach(c => {
    c.style.display = (!name || c.dataset.folder === name) ? '' : 'none';
  });
}

// ── RENAME FOLDER ──
function openFolderEdit() {
  if (!activeFolder) return;
  const box = document.getElementById('folder-edit'), inp = document.getElementById('folder-edit-input');
  inp.value = activeFolder; box.hidden = false; inp.focus(); inp.select();
}
function closeFolderEdit() {
  const box = document.getElementById('folder-edit'); if (box) box.hidden = true;
}
function saveFolderName() {
  const inp = document.getElementById('folder-edit-input');
  const name = inp.value.replace(/\s+/g, ' ').trim();
  if (!name) { showToast('Folder name cannot be empty'); inp.focus(); return; }
  if (name === activeFolder) { closeFolderEdit(); return; }
  const fd = new FormData();
  fd.append('csrf', <?= json_encode($_SESSION['csrf']) ?>);
  fd.append('old', activeFolder); fd.append('new', name);
  fetch('rename_folder.php', { method: 'POST', body: fd })
    .then(r => r.json().catch(() => ({})))
    .then(j => { if (j.ok) location.href = 'dashboard.php?renamed=1'; else showToast(j.message || 'Could not rename folder'); })
    .catch(() => showToast('Network error'));
}
document.addEventListener('keydown', e => {
  if (e.target && e.target.id === 'folder-edit-input') {
    if (e.key === 'Enter') { e.preventDefault(); saveFolderName(); }
    if (e.key === 'Escape') { e.stopPropagation(); closeFolderEdit(); }
  }
});

// ── SINGLE / BATCH SWITCH ──
function setUploadMode(m) {
  document.getElementById('mode-single').style.display = m === 'single' ? '' : 'none';
  document.getElementById('mode-batch').style.display  = m === 'batch'  ? '' : 'none';
  document.getElementById('mode-single-btn').classList.toggle('active', m === 'single');
  document.getElementById('mode-batch-btn').classList.toggle('active', m === 'batch');
}

// ── BATCH & FOLDER UPLOAD ──
(function () {
  const MAX = 50 * 1024 * 1024, OK = /\.(jpe?g|jfif|png|gif|webp|mp4|webm)$/i, VID = /\.(mp4|webm)$/i, PARALLEL = 3;
  const CSRF = <?= json_encode($_SESSION['csrf']) ?>;
  const $ = id => document.getElementById(id);
  const drop = $('batch-drop'), list = $('batch-queue'), go = $('batch-go'), clr = $('batch-clear'), sum = $('batch-sum');
  const folderIn = $('batch-folder-name'), catIn = $('batch-category'), descIn = $('batch-desc');
  let queue = [], busy = false, uid = 0;

  const fmt = b => b >= 1048576 ? (b / 1048576).toFixed(1) + ' MB' : Math.max(1, Math.round(b / 1024)) + ' KB';
  const titleOf = n => (n.replace(/\.[^.]+$/, '').replace(/[_-]+/g, ' ').replace(/\s+/g, ' ').trim() || 'Untitled').slice(0, 120);
  const dirOf = it => it.rel ? it.rel.split('/').slice(0, -1).join(' / ') : '';
  const albumOf = it => (folderIn.value.trim() || dirOf(it)).slice(0, 80);

  function addFiles(files) {
    let skipped = 0, added = 0;
    for (const f of files) {
      const rel = f._rel || f.webkitRelativePath || '';
      if (!OK.test(f.name) || f.size > MAX || f.size === 0) { if (!/^\./.test(f.name)) skipped++; continue; }
      if (queue.some(q => q.file.name === f.name && q.file.size === f.size && q.rel === rel)) continue;
      queue.push({ id: ++uid, file: f, rel, state: 'wait', pct: 0, msg: '' });
      added++;
    }
    if (skipped) showToast(skipped + ' file' + (skipped > 1 ? 's' : '') + ' skipped (type or size)');
    render();
  }

  function render() {
    list.textContent = '';
    queue.forEach(it => {
      const li = document.createElement('li'); li.className = 'q-item ' + it.state; it.el = li;
      const th = document.createElement('div'); th.className = 'q-thumb';
      if (VID.test(it.file.name)) th.innerHTML = '<i class="fas fa-film"></i>';
      else { it.url = it.url || URL.createObjectURL(it.file); th.style.backgroundImage = 'url("' + it.url + '")'; }
      const main = document.createElement('div'); main.className = 'q-main';
      const nm = document.createElement('div'); nm.className = 'q-name'; nm.textContent = it.file.name;
      const mt = document.createElement('div'); mt.className = 'q-meta'; it.metaEl = mt;
      main.append(nm, mt);
      const st = document.createElement('div'); st.className = 'q-state'; it.stEl = st;
      const rm = document.createElement('button'); rm.type = 'button'; rm.className = 'q-rm'; rm.setAttribute('aria-label', 'Remove');
      rm.innerHTML = '<i class="fas fa-xmark"></i>'; rm.onclick = () => removeItem(it.id); it.rmEl = rm;
      const bar = document.createElement('div'); bar.className = 'q-bar'; it.barEl = bar;
      li.append(th, main, st, rm, bar); list.appendChild(li);
      paint(it);
    });
    refresh();
  }

  function paint(it) {
    if (!it.el) return;
    it.el.className = 'q-item ' + it.state;
    const alb = albumOf(it);
    it.metaEl.textContent = it.state === 'error' ? it.msg : (it.note || fmt(it.file.size)) + (alb ? ' · ' + alb : '');
    it.barEl.style.width = it.state === 'done' ? '100%' : it.pct + '%';
    it.rmEl.style.display = (it.state === 'wait' || it.state === 'error') && !busy ? '' : 'none';
    it.stEl.innerHTML = it.state === 'up' ? (it.opt ? 'Optimizing…' : it.pct + '%') : it.state === 'done' ? '<i class="fas fa-check"></i> Done' : it.state === 'error' ? '<i class="fas fa-triangle-exclamation"></i> Failed' : 'Waiting';
  }

  function refresh() {
    const pending = queue.filter(q => q.state !== 'done');
    const failed = queue.filter(q => q.state === 'error').length;
    const total = queue.reduce((a, q) => a + q.file.size, 0);
    go.disabled = busy || !pending.length; clr.disabled = busy || !queue.length;
    go.textContent = busy ? 'Uploading…' : failed ? 'Retry failed' : (pending.length > 1 ? 'Upload ' + pending.length + ' files' : 'Upload');
    const done = queue.filter(q => q.state === 'done').length;
    sum.textContent = !queue.length ? 'No files selected'
      : busy || done ? done + ' of ' + queue.length + ' uploaded'
      : queue.length + ' file' + (queue.length > 1 ? 's' : '') + ' · ' + fmt(total);
  }

  function removeItem(id) {
    const i = queue.findIndex(q => q.id === id); if (i < 0) return;
    if (queue[i].url) URL.revokeObjectURL(queue[i].url);
    queue.splice(i, 1); render();
  }
  clr.onclick = () => { queue.forEach(q => q.url && URL.revokeObjectURL(q.url)); queue = []; render(); };
  folderIn.addEventListener('input', () => queue.forEach(paint));

  async function sendOne(it) {
    let file = it.file; it.note = '';
    const shrinkChk = $('batch-shrink');
    if (shrinkChk && shrinkChk.checked) {
      it.state = 'up'; it.pct = 0; it.opt = true; paint(it);
      file = await shrinkImage(it.file);
      if (file !== it.file) it.note = fmt(it.file.size) + ' → ' + fmt(file.size);
      it.opt = false;
    }
    return new Promise(resolve => {
      const fd = new FormData();
      fd.append('csrf', CSRF); fd.append('file', file);
      fd.append('title', titleOf(it.file.name)); fd.append('category', catIn.value);
      fd.append('description', descIn.value); fd.append('folder', albumOf(it));
      const x = new XMLHttpRequest(); x.open('POST', 'upload_batch.php');
      x.upload.onprogress = e => { if (e.lengthComputable) { it.pct = Math.round(e.loaded / e.total * 100); paint(it); } };
      x.onload = () => {
        let j = {}; try { j = JSON.parse(x.responseText); } catch (_) {}
        if (x.status === 200 && j.ok) { it.state = 'done'; it.pct = 100; }
        else { it.state = 'error'; it.msg = j.message || ('Upload failed (' + x.status + ')'); }
        paint(it); resolve();
      };
      x.onerror = () => { it.state = 'error'; it.msg = 'Network error'; paint(it); resolve(); };
      it.state = 'up'; it.pct = 0; paint(it); x.send(fd);
    });
  }

  go.onclick = async () => {
    if (busy) return;
    if (!catIn.value) { showToast('Choose a category first'); catIn.focus(); return; }
    const todo = queue.filter(q => q.state === 'wait' || q.state === 'error');
    if (!todo.length) return;
    busy = true; queue.forEach(paint); refresh();
    let next = 0;
    const worker = async () => { while (next < todo.length) await sendOne(todo[next++]); };
    await Promise.all(Array.from({ length: Math.min(PARALLEL, todo.length) }, worker));
    busy = false; queue.forEach(paint); refresh();
    const failed = queue.filter(q => q.state === 'error').length;
    if (!failed) { showToast('All uploaded'); setTimeout(() => { location.href = 'dashboard.php?posted=1'; }, 900); }
    else showToast(failed + ' failed — tap Retry failed');
  };
  window.addEventListener('beforeunload', e => { if (busy) { e.preventDefault(); e.returnValue = ''; } });

  $('pick-files').onclick = () => $('batch-files').click();
  $('pick-folder').onclick = () => $('batch-folder').click();
  $('batch-files').onchange = e => { addFiles([...e.target.files]); e.target.value = ''; };
  $('batch-folder').onchange = e => { addFiles([...e.target.files]); e.target.value = ''; };

  // Drag & drop (files or whole folders)
  async function walk(entry, out) {
    if (entry.isFile) {
      await new Promise(r => entry.file(f => { f._rel = entry.fullPath.replace(/^\//, ''); out.push(f); r(); }, r));
    } else if (entry.isDirectory) {
      const rd = entry.createReader(); let part;
      do {
        part = await new Promise(r => rd.readEntries(r, () => r([])));
        for (const e of part) await walk(e, out);
      } while (part.length);
    }
  }
  ['dragenter', 'dragover'].forEach(t => drop.addEventListener(t, e => { e.preventDefault(); drop.classList.add('over'); }));
  ['dragleave', 'drop'].forEach(t => drop.addEventListener(t, e => { e.preventDefault(); drop.classList.remove('over'); }));
  drop.addEventListener('drop', async e => {
    const items = [...(e.dataTransfer.items || [])];
    const entries = items.map(i => i.webkitGetAsEntry && i.webkitGetAsEntry()).filter(Boolean); // collect synchronously
    if (!entries.length) { addFiles([...e.dataTransfer.files]); return; }
    const out = []; for (const en of entries) await walk(en, out);
    addFiles(out);
  });
})();

// ── TOAST ──
function showToast(msg) {
  const t = document.getElementById('toast');
  t.textContent = msg;
  t.classList.add('show');
  setTimeout(() => t.classList.remove('show'), 2500);
}
const urlParams = new URLSearchParams(window.location.search);
if (urlParams.get('updated')) showToast('Profile updated');
if (urlParams.get('posted')) showToast('Story published');
if (urlParams.get('renamed')) showToast('Folder renamed');
</script>

</body>
</html>