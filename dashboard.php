<?php
session_start();
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");
include "config.php";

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
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dashboard · Pair &amp; Path</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,300;0,9..40,400;0,9..40,500;0,9..40,600;1,9..40,400&family=Playfair+Display:ital,wght@0,500;0,700;0,900;1,400;1,700&display=swap" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
  <style>
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

    :root {
      --bg:        #0f2326;
      --bg-deep:   #0b1a1d;
      --surface:   #163034;
      --surface-2: #1b3a3f;
      --line:      rgba(255,255,255,0.12);
      --line-soft: rgba(255,255,255,0.07);
      --text:      #f4f1ea;
      --text-sub:  rgba(244,241,234,0.72);
      --text-mute: rgba(244,241,234,0.45);
      --amber:     #e8a64a;
      --amber-btn: #c98a3b;
      --amber-dk:  #b07830;
      --danger:    #e5736a;
      --font-body: 'DM Sans', sans-serif;
      --font-display: 'Playfair Display', serif;
      --hero-img: url('https://images.unsplash.com/photo-1464822759023-fed622ff2c3b?auto=format&fit=crop&w=2000&q=70');
    }

    html { scroll-behavior: smooth; }
    body {
      font-family: var(--font-body);
      background: var(--bg);
      color: var(--text);
      font-size: 15px;
      line-height: 1.5;
      min-height: 100vh;
    }
    a { color: inherit; text-decoration: none; }
    button { font-family: inherit; }

    /* ── TOP NAV (matches homepage) ── */
    .topnav {
      position: fixed; top: 0; left: 0; right: 0;
      height: 80px;
      padding: 0 48px;
      display: flex; align-items: center; justify-content: space-between;
      z-index: 100;
      transition: background .3s ease, border-color .3s ease;
      border-bottom: 1px solid transparent;
    }
    .topnav.scrolled {
      background: rgba(11,26,29,0.92);
      backdrop-filter: blur(10px);
      border-bottom-color: var(--line-soft);
    }
    .brand {
      font-family: var(--font-display);
      font-weight: 700;
      font-size: 22px;
      display: flex; align-items: center; gap: 12px;
    }
    .brand i { color: #5fb85f; font-size: 18px; }
    .brand em { color: var(--amber); font-weight: 400; }
    .nav-links { display: flex; gap: 40px; position: absolute; left: 50%; transform: translateX(-50%); }
    .nav-links a {
      font-size: 14px; font-weight: 500; letter-spacing: 1.5px; text-transform: uppercase;
      color: var(--text-sub);
      padding: 6px 0;
      border-bottom: 1px solid transparent;
      transition: color .2s, border-color .2s;
    }
    .nav-links a:hover, .nav-links a.active { color: var(--text); border-bottom-color: var(--text); }
    .nav-right { display: flex; align-items: center; gap: 10px; }
    .nav-btn {
      padding: 12px 18px;
      border: 1px solid var(--line);
      font-size: 13px; font-weight: 500; letter-spacing: 1.5px; text-transform: uppercase;
      color: var(--text-sub);
      background: transparent;
      cursor: pointer;
      transition: all .2s;
    }
    .nav-btn:hover, .nav-btn.active { color: var(--text); border-color: var(--text-sub); background: rgba(255,255,255,0.05); }
    .nav-user { font-size: 13px; color: var(--text); padding: 0 4px; }

    /* ── HEADER BAND ── */
    .page-hero {
      position: relative;
      padding: 150px 48px 90px;
      background:
        linear-gradient(180deg, rgba(11,26,29,0.55) 0%, rgba(15,35,38,0.85) 70%, var(--bg) 100%),
        linear-gradient(120deg, rgba(31,92,98,0.55), rgba(232,166,74,0.18)),
        var(--hero-img) center 35% / cover no-repeat;
    }
    .hero-inner { max-width: 1180px; margin: 0 auto; display: flex; align-items: flex-end; justify-content: space-between; gap: 32px; flex-wrap: wrap; }
    .eyebrow {
      display: flex; align-items: center; gap: 16px;
      font-size: 12px; font-weight: 500; letter-spacing: 3px; text-transform: uppercase;
      color: var(--amber);
      margin-bottom: 18px;
    }
    .eyebrow::before { content: ''; width: 40px; height: 1px; background: var(--amber); }
    .hero-title {
      font-family: var(--font-display);
      font-weight: 900;
      font-size: clamp(40px, 6vw, 72px);
      line-height: 1.05;
      letter-spacing: -1px;
    }
    .hero-title em { color: var(--amber); font-weight: 700; }
    .hero-sub { margin-top: 16px; color: var(--text-sub); font-size: 17px; max-width: 480px; }
    .btn {
      display: inline-flex; align-items: center; gap: 10px;
      padding: 18px 36px;
      font-size: 14px; font-weight: 600; letter-spacing: 1.8px; text-transform: uppercase;
      cursor: pointer; transition: all .2s;
      border: 1px solid transparent;
    }
    .btn-primary { background: var(--amber-btn); color: #fff; }
    .btn-primary:hover { background: var(--amber-dk); }
    .btn-outline { background: transparent; color: var(--text); border-color: var(--line); }
    .btn-outline:hover { border-color: var(--text); }
    .btn-sm { padding: 12px 22px; font-size: 12px; }

    /* ── LAYOUT ── */
    .container { max-width: 1180px; margin: 0 auto; padding: 0 48px 90px; }
    .layout { display: grid; grid-template-columns: 320px 1fr; gap: 40px; margin-top: -40px; position: relative; z-index: 2; align-items: start; }

    /* ── PROFILE CARD ── */
    .profile-card {
      background: var(--surface);
      border: 1px solid var(--line);
      padding: 36px 30px;
      text-align: center;
      position: sticky; top: 100px;
    }
    .avatar-wrap { position: relative; width: 120px; height: 120px; margin: 0 auto 20px; }
    .avatar {
      width: 100%; height: 100%; border-radius: 50%;
      border: 2px solid var(--amber);
      padding: 4px;
      overflow: hidden;
    }
    .avatar > div, .avatar img { width: 100%; height: 100%; border-radius: 50%; object-fit: cover; }
    .avatar > div {
      background: var(--surface-2);
      display: flex; align-items: center; justify-content: center;
      font-family: var(--font-display); font-size: 44px; color: var(--amber);
    }
    .avatar-edit {
      position: absolute; right: 0; bottom: 2px;
      width: 34px; height: 34px; border-radius: 50%;
      background: var(--amber-btn); color: #fff; border: 3px solid var(--surface);
      display: flex; align-items: center; justify-content: center;
      font-size: 12px; cursor: pointer; transition: background .2s;
    }
    .avatar-edit:hover { background: var(--amber-dk); }
    .profile-name { font-family: var(--font-display); font-size: 26px; font-weight: 700; }
    .profile-email { color: var(--text-mute); font-size: 13px; margin-top: 2px; word-break: break-all; }
    .profile-role {
      display: inline-block; margin-top: 14px;
      padding: 5px 14px;
      border: 1px solid var(--line);
      font-size: 11px; letter-spacing: 2px; text-transform: uppercase; color: var(--amber);
    }
    .profile-divider { height: 1px; background: var(--line-soft); margin: 26px 0 22px; }
    .bio-label { font-size: 11px; letter-spacing: 2px; text-transform: uppercase; color: var(--text-mute); margin-bottom: 10px; display: flex; justify-content: space-between; align-items: center; }
    .bio-label button { background: none; border: none; color: var(--amber); font-size: 11px; letter-spacing: 1.5px; text-transform: uppercase; cursor: pointer; }
    .bio-label button:hover { color: var(--text); }
    .bio-text { color: var(--text-sub); font-size: 14px; line-height: 1.6; text-align: left; white-space: pre-line; }
    .bio-text.empty { color: var(--text-mute); font-style: italic; }
    .bio-edit { display: none; text-align: left; }
    .bio-edit.open { display: block; }
    .bio-textarea {
      width: 100%; background: var(--bg-deep); border: 1px solid var(--line);
      color: var(--text); padding: 12px; font-family: var(--font-body); font-size: 14px;
      resize: none; outline: none; line-height: 1.5;
    }
    .bio-textarea:focus { border-color: var(--amber); }
    .bio-actions { display: flex; gap: 8px; margin-top: 10px; }

    /* ── MAIN COLUMN ── */
    .stats { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; margin-bottom: 40px; }
    .stat {
      background: var(--surface);
      border: 1px solid var(--line);
      border-top: 2px solid var(--amber);
      padding: 24px 26px;
    }
    .stat-top { display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px; }
    .stat-lbl { font-size: 12px; letter-spacing: 2px; text-transform: uppercase; color: var(--text-mute); }
    .stat-top i { color: var(--amber); font-size: 15px; }
    .stat-num { font-family: var(--font-display); font-size: 44px; font-weight: 700; line-height: 1; }

    /* Tabs */
    .tabs { display: flex; gap: 36px; border-bottom: 1px solid var(--line); margin-bottom: 32px; }
    .tab-btn {
      background: none; border: none; cursor: pointer;
      padding: 0 0 16px;
      font-size: 13px; font-weight: 500; letter-spacing: 2px; text-transform: uppercase;
      color: var(--text-mute);
      border-bottom: 2px solid transparent; margin-bottom: -1px;
      transition: color .2s, border-color .2s;
    }
    .tab-btn:hover { color: var(--text); }
    .tab-btn.active { color: var(--text); border-bottom-color: var(--amber); }
    .tab-panel { display: none; }
    .tab-panel.active { display: block; animation: fadeIn .35s ease; }
    @keyframes fadeIn { from { opacity: 0; transform: translateY(8px); } to { opacity: 1; transform: none; } }

    .section-head { display: flex; align-items: baseline; justify-content: space-between; margin-bottom: 24px; }
    .section-title { font-family: var(--font-display); font-size: 28px; font-weight: 700; }
    .section-title em { color: var(--amber); font-weight: 400; }

    /* Post cards */
    .posts-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(240px, 1fr)); gap: 24px; }
    .post-card {
      background: var(--surface);
      border: 1px solid var(--line);
      cursor: pointer;
      transition: transform .25s ease, border-color .25s ease;
      display: flex; flex-direction: column;
    }
    .post-card:hover { transform: translateY(-4px); border-color: rgba(232,166,74,0.5); }
    .post-thumb { aspect-ratio: 4/3; overflow: hidden; background: var(--bg-deep); position: relative; }
    .post-thumb img, .post-thumb video { width: 100%; height: 100%; object-fit: cover; display: block; transition: transform .5s ease; }
    .post-card:hover .post-thumb img, .post-card:hover .post-thumb video { transform: scale(1.05); }
    .badge-video {
      position: absolute; top: 10px; left: 10px;
      background: rgba(11,26,29,0.8); padding: 4px 10px;
      font-size: 10px; letter-spacing: 1.5px; text-transform: uppercase;
    }
    .post-body { padding: 18px 20px 20px; }
    .post-date { font-size: 11px; letter-spacing: 1.8px; text-transform: uppercase; color: var(--amber); margin-bottom: 8px; }
    .post-title { font-family: var(--font-display); font-size: 19px; font-weight: 700; line-height: 1.3; margin-bottom: 6px; overflow: hidden; text-overflow: ellipsis; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; }
    .post-desc { font-size: 13px; color: var(--text-sub); overflow: hidden; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; }

    .empty-state {
      grid-column: 1/-1;
      border: 1px dashed var(--line);
      padding: 70px 24px;
      text-align: center;
    }
    .empty-state i { font-size: 34px; color: var(--amber); margin-bottom: 18px; }
    .empty-state h3 { font-family: var(--font-display); font-size: 26px; margin-bottom: 8px; }
    .empty-state p { color: var(--text-sub); margin-bottom: 26px; }

    /* Forms */
    .form-card { background: var(--surface); border: 1px solid var(--line); }
    .drop {
      position: relative; min-height: 280px;
      background: var(--bg-deep);
      border-bottom: 1px solid var(--line);
      display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 8px;
      text-align: center; cursor: pointer; overflow: hidden; transition: background .2s;
    }
    .drop:hover { background: #0e2124; }
    .drop input[type="file"] { position: absolute; inset: 0; opacity: 0; cursor: pointer; z-index: 2; }
    .drop-icon { font-size: 34px; color: var(--amber); margin-bottom: 6px; }
    .drop-title { font-family: var(--font-display); font-size: 22px; }
    .drop small { color: var(--text-mute); font-size: 12px; letter-spacing: 1px; }
    .drop.has-preview { min-height: 380px; }
    .media-preview { position: absolute; inset: 0; z-index: 1; display: none; background: #000; }
    .media-preview.show { display: block; }
    .media-preview img, .media-preview video { width: 100%; height: 100%; object-fit: contain; }
    .change-btn {
      position: absolute; bottom: 14px; right: 14px; z-index: 3; display: none;
      background: rgba(11,26,29,0.85); color: var(--text); border: 1px solid var(--line);
      padding: 8px 16px; font-size: 11px; letter-spacing: 1.5px; text-transform: uppercase; cursor: pointer;
    }
    .drop.has-preview .change-btn { display: block; }

    .field { padding: 22px 28px 0; }
    .field label { display: block; font-size: 11px; letter-spacing: 2px; text-transform: uppercase; color: var(--text-mute); margin-bottom: 8px; }
    .input, .textarea {
      width: 100%; background: var(--bg-deep); border: 1px solid var(--line);
      color: var(--text); padding: 13px 14px; font-family: var(--font-body); font-size: 15px; outline: none;
      transition: border-color .2s;
    }
    .input:focus, .textarea:focus { border-color: var(--amber); }
    .input:disabled { color: var(--text-mute); cursor: not-allowed; background: transparent; }
    .input::placeholder, .textarea::placeholder { color: var(--text-mute); }
    .textarea { min-height: 120px; resize: vertical; line-height: 1.5; }
    .form-foot { display: flex; align-items: center; justify-content: space-between; padding: 24px 28px 28px; }
    .char-hint { font-size: 12px; color: var(--text-mute); letter-spacing: 1px; }
    .char-hint.warn { color: var(--danger); }
    .btn:disabled { opacity: .5; cursor: default; }

    .settings-avatar { display: flex; align-items: center; gap: 22px; padding: 28px; border-bottom: 1px solid var(--line-soft); }
    .settings-avatar .pic { width: 72px; height: 72px; border-radius: 50%; overflow: hidden; border: 2px solid var(--amber); background: var(--surface-2); display: flex; align-items: center; justify-content: center; font-family: var(--font-display); font-size: 28px; color: var(--amber); flex-shrink: 0; }
    .settings-avatar .pic img { width: 100%; height: 100%; object-fit: cover; }
    #pic-input, #quick-avatar-input { display: none; }
    .settings-grid { display: grid; grid-template-columns: 1fr 1fr; }
    .settings-grid .field.full { grid-column: 1/-1; }

    /* ── MODAL ── */
    .modal-backdrop {
      display: none; position: fixed; inset: 0; z-index: 200;
      background: rgba(5,12,14,0.85); backdrop-filter: blur(4px);
      align-items: center; justify-content: center; padding: 24px;
    }
    .modal-backdrop.open { display: flex; }
    .modal {
      background: var(--surface); border: 1px solid var(--line);
      width: 100%; max-width: 980px; height: min(620px, 90vh);
      display: flex; animation: modalIn .25s ease;
    }
    @keyframes modalIn { from { transform: translateY(14px); opacity: 0; } to { transform: none; opacity: 1; } }
    .modal-media { flex: 1.4; background: #000; display: flex; align-items: center; justify-content: center; min-width: 0; }
    .modal-media img, .modal-media video { max-width: 100%; max-height: 100%; object-fit: contain; }
    .modal-side { flex: 1; min-width: 300px; max-width: 380px; display: flex; flex-direction: column; border-left: 1px solid var(--line); }
    .modal-head { display: flex; align-items: center; gap: 12px; padding: 18px 22px; border-bottom: 1px solid var(--line-soft); }
    .modal-head .pic { width: 36px; height: 36px; border-radius: 50%; overflow: hidden; background: var(--surface-2); display: flex; align-items: center; justify-content: center; font-size: 13px; color: var(--amber); flex-shrink: 0; border: 1px solid var(--amber); }
    .modal-head .pic img { width: 100%; height: 100%; object-fit: cover; }
    .modal-head .who { font-size: 13px; font-weight: 600; letter-spacing: 1px; text-transform: uppercase; }
    .modal-close { margin-left: auto; background: none; border: none; color: var(--text-sub); font-size: 26px; cursor: pointer; line-height: 1; }
    .modal-close:hover { color: var(--text); }
    .modal-body { flex: 1; overflow-y: auto; padding: 26px 22px; }
    .modal-date { font-size: 11px; letter-spacing: 2px; text-transform: uppercase; color: var(--amber); margin-bottom: 12px; }
    .modal-title { font-family: var(--font-display); font-size: 28px; font-weight: 700; line-height: 1.2; margin-bottom: 14px; }
    .modal-desc { color: var(--text-sub); font-size: 15px; line-height: 1.7; white-space: pre-line; }
    .modal-foot { padding: 16px 22px; border-top: 1px solid var(--line-soft); display: flex; justify-content: flex-end; }
    .btn-danger { background: transparent; border: 1px solid rgba(229,115,106,0.5); color: var(--danger); }
    .btn-danger:hover { background: rgba(229,115,106,0.12); }

    /* Toast */
    .toast {
      position: fixed; bottom: 28px; left: 50%; transform: translateX(-50%) translateY(20px);
      background: var(--amber-btn); color: #fff; padding: 14px 28px;
      font-size: 12px; font-weight: 600; letter-spacing: 1.8px; text-transform: uppercase;
      opacity: 0; pointer-events: none; transition: all .3s ease; z-index: 999; white-space: nowrap;
    }
    .toast.show { opacity: 1; transform: translateX(-50%) translateY(0); }

    /* ── RESPONSIVE ── */
    @media (max-width: 1000px) {
      .layout { grid-template-columns: 1fr; }
      .profile-card { position: static; }
      .nav-links { display: none; }
    }
    @media (max-width: 700px) {
      .topnav { padding: 0 20px; height: 68px; }
      .nav-user { display: none; }
      .nav-btn { padding: 10px 12px; font-size: 11px; }
      .page-hero { padding: 120px 20px 70px; }
      .container { padding: 0 20px 70px; }
      .stats { grid-template-columns: 1fr; }
      .tabs { gap: 22px; overflow-x: auto; }
      .settings-grid { grid-template-columns: 1fr; }
      .modal { flex-direction: column; height: 92vh; }
      .modal-media { flex: 0 0 42%; }
      .modal-side { max-width: none; border-left: none; border-top: 1px solid var(--line); }
    }
  </style>
</head>
<body>

<!-- ── TOP NAV ── -->
<header class="topnav" id="topnav">
  <a href="index.php" class="brand"><i class="fas fa-leaf"></i><span>Pair <em>&amp;</em> Path</span></a>
  <nav class="nav-links">
    <a href="index.php">Home</a>
    <a href="all-posts.php">Blog</a>
    <a href="index.php#about">About</a>
    <a href="index.php#contact">Contact</a>
  </nav>
  <div class="nav-right">
    <a href="dashboard.php" class="nav-btn active">Account</a>
    <span class="nav-user"><?= htmlspecialchars($user['name']) ?></span>
    <a href="logout.php" class="nav-btn">Logout</a>
  </div>
</header>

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
            <article class="post-card" onclick="openPostModal(<?= (int)$row['id'] ?>)">
              <div class="post-thumb">
                <?php if (isVideo($row['file_name'])): ?>
                  <video src="uploads/<?= htmlspecialchars($row['file_name']) ?>" muted preload="metadata"></video>
                  <span class="badge-video"><i class="fas fa-play"></i> Video</span>
                <?php else: ?>
                  <img src="uploads/<?= htmlspecialchars($row['file_name']) ?>"
                       alt="<?= htmlspecialchars($row['title']) ?>"
                       onerror="this.src='https://images.unsplash.com/photo-1464822759023-fed622ff2c3b?auto=format&fit=crop&w=600&q=60'">
                <?php endif; ?>
              </div>
              <div class="post-body">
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
        <div class="form-card">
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
              <label for="desc-input">Caption</label>
              <textarea class="textarea" name="description" id="desc-input" placeholder="Tell us about the place, the trail, the moment…" maxlength="500"></textarea>
            </div>
            <div class="form-foot">
              <span class="char-hint" id="char-count">0 / 500</span>
              <button type="submit" class="btn btn-primary" id="share-btn">Publish</button>
            </div>
          </form>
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
  <div class="modal">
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
        <span class="who"><?= htmlspecialchars($user['name']) ?></span>
        <button class="modal-close" type="button" onclick="forceClosePostModal()" aria-label="Close">&times;</button>
      </div>
      <div class="modal-body">
        <div class="modal-date" id="modal-date"></div>
        <h3 class="modal-title" id="modal-title"></h3>
        <p class="modal-desc" id="modal-desc"></p>
      </div>
      <div class="modal-foot">
        <button class="btn btn-danger btn-sm" type="button" onclick="confirmDelete()"><i class="fas fa-trash-alt"></i> Delete</button>
      </div>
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
    'file_name'   => $r['file_name'],
    'uploaded_at' => $r['uploaded_at'],
  ];
}, $postsAll), JSON_HEX_TAG | JSON_HEX_AMP) ?>;

// ── NAV scroll state ──
const topnav = document.getElementById('topnav');
const onScroll = () => topnav.classList.toggle('scrolled', window.scrollY > 40);
window.addEventListener('scroll', onScroll); onScroll();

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
createDrop.addEventListener('dragover', e => { e.preventDefault(); createDrop.style.background = '#0e2124'; });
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
  const el = document.createElement(isVid ? 'video' : 'img');
  el.src = 'uploads/' + p.file_name;
  if (isVid) { el.controls = true; el.autoplay = true; el.muted = true; el.loop = true; }
  media.appendChild(el);
  document.getElementById('modal-title').textContent = p.title;
  document.getElementById('modal-desc').textContent = p.description || '';
  document.getElementById('modal-date').textContent = p.uploaded_at
    ? new Date(p.uploaded_at).toLocaleDateString('en-US', {month:'long', day:'numeric', year:'numeric'})
    : '';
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
document.addEventListener('keydown', e => { if (e.key === 'Escape') forceClosePostModal(); });

function confirmDelete() {
  if (!currentPostId) return;
  if (confirm('Delete this story? This cannot be undone.')) {
    window.location.href = 'delete_post.php?id=' + currentPostId;
  }
}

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
</script>

</body>
</html>