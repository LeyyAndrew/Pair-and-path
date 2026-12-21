<?php
session_start();
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");
include "config.php";
require_once __DIR__ . '/cloud.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit();
}

// ── AJAX: save admin profile ──
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax_profile'])) {
    $name  = trim($_POST['name']);
    $email = trim($_POST['email']);
    $stmt  = $conn->prepare("UPDATE user SET name=?, email=? WHERE name=?");
    $stmt->bind_param("sss", $name, $email, $_SESSION['user']);
    if ($stmt->execute()) {
        $_SESSION['user'] = $name;
        echo json_encode(['ok' => true, 'name' => $name, 'email' => $email]);
    } else {
        echo json_encode(['ok' => false]);
    }
    exit();
}

// ── AJAX: edit user (status + role) ──
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax_edit_user'])) {
    $id     = (int)$_POST['user_id'];
    $status = trim($_POST['status']);
    $role   = trim($_POST['privileged']);
    $stmt   = $conn->prepare("UPDATE user SET status=?, privileged=? WHERE id=?");
    $stmt->bind_param("ssi", $status, $role, $id);
    echo json_encode(['ok' => $stmt->execute()]);
    exit();
}

$page = $_GET['page'] ?? 'dashboard';

$total         = $conn->query("SELECT COUNT(*) as c FROM user")->fetch_assoc()['c'];
$pending       = $conn->query("SELECT COUNT(*) as c FROM user WHERE status='Pending'")->fetch_assoc()['c'];
$approved      = $conn->query("SELECT COUNT(*) as c FROM user WHERE status='Approved'")->fetch_assoc()['c'];
$uploads_count = $conn->query("SELECT COUNT(*) as c FROM uploads")->fetch_assoc()['c'];

$stmt = $conn->prepare("SELECT * FROM user WHERE name = ?");
$stmt->bind_param("s", $_SESSION['user']);
$stmt->execute();
$admin = $stmt->get_result()->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin — Travelogue</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
  <style>
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

    :root {
      --deep:    #1a3324;
      --mid:     #2d5a3d;
      --green:   #4a8c5c;
      --pale:    #e8f2eb;
      --wash:    #f2f7f3;
      --border:  #ccddd0;
      --text:    #1e2d22;
      --muted:   #607060;
      --white:   #fff;
      --sidebar: 230px;
    }

    body {
      font-family: 'Inter', sans-serif;
      background: var(--wash);
      color: var(--text);
      font-size: 14px;
      line-height: 1.6;
    }

    /* ── SIDEBAR ── */
    .sidebar {
      width: var(--sidebar);
      height: 100vh;
      background: var(--deep);
      position: fixed; top: 0; left: 0;
      display: flex; flex-direction: column;
      z-index: 20;
      overflow-y: auto;
    }
    .sidebar-logo {
      padding: 20px 18px 14px;
      font-size: 15px; font-weight: 600; color: #fff;
      display: flex; align-items: center; gap: 8px;
      border-bottom: 1px solid rgba(255,255,255,.08);
      flex-shrink: 0;
    }
    .sidebar-user {
      padding: 16px 18px;
      border-bottom: 1px solid rgba(255,255,255,.08);
      display: flex; align-items: center; gap: 10px;
      flex-shrink: 0;
    }
    .s-av {
      width: 34px; height: 34px; border-radius: 50%;
      background: var(--green); color: #fff;
      display: grid; place-items: center;
      font-size: 13px; font-weight: 600; flex-shrink: 0;
    }
    .s-name { font-size: 13px; font-weight: 600; color: #fff; }
    .s-role { font-size: 11px; color: rgba(255,255,255,.4); }

    nav { padding: 10px; flex: 1; }
    .nav-lbl {
      font-size: 10px; font-weight: 600; letter-spacing: .1em;
      text-transform: uppercase; color: rgba(255,255,255,.3);
      padding: 8px 8px 4px;
    }
    .nav-a {
      display: flex; align-items: center; gap: 8px;
      padding: 9px 10px; border-radius: 7px;
      color: rgba(255,255,255,.55); font-size: 13px;
      text-decoration: none; transition: all .15s; margin-bottom: 2px;
    }
    .nav-a:hover  { background: rgba(255,255,255,.07); color: #fff; }
    .nav-a.active { background: var(--green); color: #fff; }
    .nav-a.danger { color: rgba(255,110,90,.7); }
    .nav-a.danger:hover { background: rgba(220,80,60,.15); color: #ff8070; }

    /* ── DEVELOPER CONTACT CARD ── */
    .dev-card {
      margin: 10px;
      background: linear-gradient(135deg, rgba(74,140,92,.25), rgba(26,51,36,.6));
      border: 1px solid rgba(74,140,92,.35);
      border-radius: 10px;
      padding: 14px;
      flex-shrink: 0;
    }
    .dev-card-label {
      font-size: 9px; font-weight: 700; letter-spacing: .12em;
      text-transform: uppercase; color: rgba(255,255,255,.35);
      margin-bottom: 10px;
    }
    .dev-profile {
      display: flex; align-items: center; gap: 9px;
      margin-bottom: 11px;
    }
    .dev-av {
      width: 32px; height: 32px; border-radius: 50%;
      background: linear-gradient(135deg, #4a8c5c, #1a5c38);
      border: 2px solid rgba(255,255,255,.2);
      display: grid; place-items: center;
      font-size: 13px; flex-shrink: 0;
    }
    .dev-name { font-size: 12px; font-weight: 600; color: #fff; line-height: 1.2; }
    .dev-role { font-size: 10px; color: rgba(255,255,255,.45); }
    .dev-msg-btn {
      display: flex; align-items: center; justify-content: center; gap: 6px;
      width: 100%; padding: 8px;
      background: var(--green); color: #fff;
      border: none; border-radius: 7px;
      font-size: 12px; font-weight: 600;
      font-family: 'Inter', sans-serif;
      cursor: pointer; text-decoration: none;
      transition: background .15s, transform .1s;
    }
    .dev-msg-btn:hover { background: #3d7a4e; transform: scale(1.02); }

    /* ── MAIN ── */
    .main { margin-left: var(--sidebar); min-height: 100vh; }

    .topbar {
      background: var(--mid);
      height: 52px; padding: 0 24px;
      display: flex; align-items: center; justify-content: space-between;
      position: sticky; top: 0; z-index: 10;
      border-bottom: 1px solid rgba(0,0,0,.1);
    }
    .topbar-title { font-size: 15px; font-weight: 600; color: #fff; }
    .topbar-right { display: flex; align-items: center; gap: 10px; }
    .topbar-welcome { font-size: 13px; color: rgba(255,255,255,.6); }
    .btn-home {
      display: inline-flex; align-items: center; gap: 5px;
      padding: 6px 14px; border-radius: 6px;
      background: rgba(255,255,255,.12); color: #fff;
      font-size: 12px; font-weight: 500;
      text-decoration: none; border: 1px solid rgba(255,255,255,.18);
      transition: background .15s;
    }
    .btn-home:hover { background: rgba(255,255,255,.2); }

    .content { padding: 24px 28px; }

    /* ── STATS ── */
    .stats { display: grid; grid-template-columns: repeat(4,1fr); gap: 12px; margin-bottom: 24px; }
    .stat {
      background: var(--white); border: 1px solid var(--border);
      border-radius: 10px; padding: 16px 18px;
      display: flex; align-items: center; gap: 12px;
    }
    .stat-icon { width: 40px; height: 40px; border-radius: 9px; display: grid; place-items: center; font-size: 18px; flex-shrink: 0; }
    .ic-b { background: #dbeafe; }
    .ic-y { background: #fef9c3; }
    .ic-g { background: #dcfce7; }
    .ic-e { background: #fef3c7; }
    .stat-val { font-size: 22px; font-weight: 700; line-height: 1; }
    .stat-lbl { font-size: 12px; color: var(--muted); margin-top: 2px; }

    /* ── SECTION TITLE ── */
    .sec-title {
      font-size: 11px; font-weight: 600; letter-spacing: .08em;
      text-transform: uppercase; color: var(--green);
      margin-bottom: 12px;
      display: flex; align-items: center; gap: 8px;
    }
    .sec-title::after { content:''; flex:1; height:1px; background:var(--border); }

    /* ── CARD ── */
    .card {
      background: var(--white); border: 1px solid var(--border);
      border-radius: 10px; padding: 22px; margin-bottom: 22px;
    }

    /* ── TABLE ── */
    table { width: 100%; border-collapse: collapse; }
    thead th {
      background: var(--deep); color: rgba(255,255,255,.7);
      font-size: 11px; font-weight: 600; letter-spacing: .06em;
      text-transform: uppercase; padding: 10px 14px; text-align: left;
    }
    thead th:first-child { border-radius: 8px 0 0 8px; }
    thead th:last-child  { border-radius: 0 8px 8px 0; }
    tbody tr { border-bottom: 1px solid var(--border); }
    tbody tr:last-child  { border-bottom: none; }
    tbody tr:hover { background: var(--pale); }
    td { padding: 10px 14px; font-size: 13px; vertical-align: middle; }

    /* ── POST THUMBNAIL ── */
    .post-thumb {
      width: 56px; height: 46px;
      border-radius: 6px;
      object-fit: cover;
      border: 1px solid var(--border);
      display: block;
      background: var(--pale);
      cursor: pointer;
      transition: transform .15s, box-shadow .15s;
    }
    .post-thumb:hover { transform: scale(1.06); box-shadow: 0 3px 10px rgba(0,0,0,.15); }
    .thumb-video {
      width: 56px; height: 46px;
      border-radius: 6px;
      border: 1px solid var(--border);
      object-fit: cover;
      display: block;
      background: #000;
      cursor: pointer;
    }
    .thumb-placeholder {
      width: 56px; height: 46px; border-radius: 6px;
      background: var(--pale); border: 1px solid var(--border);
      display: flex; align-items: center; justify-content: center;
      font-size: 18px;
    }
    .post-info { display: flex; align-items: center; gap: 10px; }
    .post-filename { font-size: 11px; color: var(--muted); max-width: 160px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }

    .badge {
      display: inline-block; font-size: 11px; font-weight: 600;
      padding: 2px 9px; border-radius: 999px;
    }
    .b-green  { background: #dcfce7; color: #166534; }
    .b-yellow { background: #fef9c3; color: #854d0e; }
    .b-red    { background: #fee2e2; color: #991b1b; }
    .b-gray   { background: #f1f5f9; color: #475569; }
    .b-star   { background: #fef9c3; color: #854d0e; }

    .act { display: flex; flex-wrap: wrap; gap: 5px; align-items: center; }

    .lnk-del {
      display: inline-flex; align-items: center; gap: 4px;
      padding: 4px 10px; border-radius: 6px;
      background: #fee2e2; color: #991b1b;
      font-size: 12px; font-weight: 500;
      text-decoration: none; transition: background .12s;
    }
    .lnk-del:hover { background: #fecaca; }

    .lnk-edit {
      display: inline-flex; align-items: center; gap: 4px;
      padding: 4px 10px; border-radius: 6px;
      background: #dbeafe; color: #1e40af;
      font-size: 12px; font-weight: 500;
      cursor: pointer; border: none;
      transition: background .12s;
    }
    .lnk-edit:hover { background: #bfdbfe; }

    .lnk-feat {
      display: inline-flex; align-items: center; gap: 4px;
      padding: 4px 10px; border-radius: 6px;
      background: #dcfce7; color: #166534;
      font-size: 12px; font-weight: 500;
      text-decoration: none; transition: background .12s;
    }
    .lnk-feat:hover { background: #bbf7d0; }

    /* ── FORM ── */
    .field { margin-bottom: 14px; }
    .field-row { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
    label.lbl {
      display: block; font-size: 12px; font-weight: 500;
      color: var(--muted); margin-bottom: 5px;
    }
    input[type="text"], input[type="email"], textarea, select.form-sel {
      width: 100%; padding: 9px 12px;
      border: 1px solid var(--border); border-radius: 7px;
      font-family: 'Inter', sans-serif; font-size: 14px; color: var(--text);
      background: var(--wash); outline: none;
      transition: border-color .15s, box-shadow .15s;
    }
    input:focus, textarea:focus, select.form-sel:focus {
      border-color: var(--green);
      box-shadow: 0 0 0 3px rgba(74,140,92,.1);
      background: #fff;
    }
    input[disabled] { background: #f0f0f0; color: #aaa; cursor: not-allowed; }
    textarea { min-height: 80px; resize: vertical; }

    .file-area {
      border: 2px dashed var(--border); border-radius: 7px;
      padding: 18px; text-align: center; cursor: pointer;
      position: relative; background: var(--wash);
      transition: border-color .15s, background .15s;
    }
    .file-area:hover { border-color: var(--green); background: var(--pale); }
    .file-area input { position: absolute; inset: 0; opacity: 0; width: 100%; height: 100%; cursor: pointer; }
    .file-lbl { font-size: 13px; color: var(--muted); }
    .file-lbl span { color: var(--green); font-weight: 600; }

    /* ── UPLOAD PREVIEW ── */
    #upload-preview-wrap {
      display: none; margin-top: 12px;
      border: 1px solid var(--border); border-radius: 8px;
      overflow: hidden; background: #000;
    }
    #upload-preview-wrap img,
    #upload-preview-wrap video {
      width: 100%; max-height: 300px;
      object-fit: contain; display: block;
    }

    .btn {
      display: inline-flex; align-items: center; gap: 6px;
      padding: 9px 20px; border-radius: 7px;
      font-family: 'Inter', sans-serif; font-size: 14px; font-weight: 600;
      cursor: pointer; border: none; outline: none; transition: all .15s;
    }
    .btn-green { background: var(--deep); color: #fff; }
    .btn-green:hover { background: var(--mid); }
    .btn-ghost { background: transparent; border: 1px solid var(--border); color: var(--muted); }
    .btn-ghost:hover { background: var(--pale); }
    .btn-row { display: flex; gap: 8px; margin-top: 16px; }

    /* ── MODAL (edit user) ── */
    .modal-backdrop {
      position: fixed; inset: 0;
      background: rgba(0,0,0,.35);
      display: none; align-items: center; justify-content: center;
      z-index: 100;
    }
    .modal-backdrop.open { display: flex; }
    .modal {
      background: var(--white); border-radius: 12px;
      width: 100%; max-width: 420px;
      padding: 28px; box-shadow: 0 12px 40px rgba(0,0,0,.2);
      animation: popIn .18s ease;
    }
    @keyframes popIn {
      from { transform: scale(.95); opacity: 0; }
      to   { transform: scale(1);   opacity: 1; }
    }
    .modal-head {
      display: flex; align-items: center; justify-content: space-between;
      margin-bottom: 20px;
    }
    .modal-title { font-size: 15px; font-weight: 600; }
    .modal-close {
      width: 28px; height: 28px; border-radius: 6px;
      background: var(--pale); border: none; cursor: pointer;
      font-size: 16px; display: grid; place-items: center;
      color: var(--muted); transition: background .12s;
    }
    .modal-close:hover { background: var(--border); }
    .modal-user-info {
      display: flex; align-items: center; gap: 10px;
      padding: 12px 14px; background: var(--wash);
      border-radius: 8px; margin-bottom: 18px;
      border: 1px solid var(--border);
    }
    .modal-av {
      width: 36px; height: 36px; border-radius: 50%;
      background: var(--green); color: #fff;
      display: grid; place-items: center;
      font-size: 14px; font-weight: 700; flex-shrink: 0;
    }
    .modal-uname { font-weight: 600; font-size: 14px; }
    .modal-uemail { font-size: 12px; color: var(--muted); }

    /* ── LIGHTBOX ── */
    .lightbox {
      position: fixed; inset: 0;
      background: rgba(0,0,0,.88);
      display: none; align-items: center; justify-content: center;
      z-index: 200;
      cursor: pointer;
    }
    .lightbox.open { display: flex; }
    .lightbox img, .lightbox video {
      max-width: 90vw; max-height: 88vh;
      border-radius: 8px;
      box-shadow: 0 8px 40px rgba(0,0,0,.5);
      cursor: default;
    }
    .lightbox-close {
      position: absolute; top: 20px; right: 24px;
      color: #fff; font-size: 28px; cursor: pointer; line-height: 1;
      opacity: .7; transition: opacity .15s;
    }
    .lightbox-close:hover { opacity: 1; }

    /* ── DEV MESSAGE MODAL ── */
    .devmsg-modal {
      background: var(--white); border-radius: 14px;
      width: 100%; max-width: 380px;
      padding: 28px; box-shadow: 0 12px 40px rgba(0,0,0,.25);
      animation: popIn .18s ease;
    }
    .devmsg-header {
      display: flex; align-items: center; gap: 12px; margin-bottom: 18px;
    }
    .devmsg-av {
      width: 44px; height: 44px; border-radius: 50%;
      background: linear-gradient(135deg, var(--green), var(--deep));
      display: grid; place-items: center; font-size: 18px; flex-shrink: 0;
    }
    .devmsg-name { font-size: 14px; font-weight: 700; color: var(--text); }
    .devmsg-subtitle { font-size: 11px; color: var(--muted); }
    .devmsg-body { font-size: 13px; color: var(--muted); line-height: 1.65; margin-bottom: 18px; }
    .devmsg-contact-row {
      display: flex; flex-direction: column; gap: 8px; margin-bottom: 18px;
    }
    .contact-item {
      display: flex; align-items: center; gap: 10px;
      padding: 9px 12px; border-radius: 8px;
      background: var(--pale); font-size: 12px; color: var(--text);
      text-decoration: none; transition: background .15s;
    }
    .contact-item:hover { background: var(--border); }
    .contact-icon { font-size: 16px; width: 22px; text-align: center; flex-shrink: 0; }
    .contact-label { font-weight: 600; font-size: 11px; color: var(--muted); display: block; line-height: 1; }
    .contact-val { font-size: 12px; color: var(--text); }

    /* ── TOAST ── */
    #toast {
      position: fixed; bottom: 24px; right: 24px;
      background: var(--deep); color: #fff;
      padding: 10px 18px; border-radius: 8px;
      font-size: 13px; font-weight: 500;
      box-shadow: 0 4px 16px rgba(0,0,0,.2);
      opacity: 0; transform: translateY(8px);
      transition: opacity .25s, transform .25s;
      pointer-events: none; z-index: 999;
    }
    #toast.show { opacity: 1; transform: translateY(0); }

    @media (max-width: 860px) {
      .sidebar { display: none; }
      .main { margin-left: 0; }
      .stats { grid-template-columns: 1fr 1fr; }
      .content { padding: 16px; }
      .field-row { grid-template-columns: 1fr; }
    }
  </style>
</head>
<body>

<!-- ── SIDEBAR ── -->
<div class="sidebar">
  <div class="sidebar-logo">🏔️ Travelogue</div>

  <div class="sidebar-user">
    <div class="s-av" id="sidebar-av"><?= strtoupper(substr($_SESSION['user'], 0, 1)) ?></div>
    <div>
      <div class="s-name" id="sidebar-name"><?= htmlspecialchars($_SESSION['user']) ?></div>
      <div class="s-role">Administrator</div>
    </div>
  </div>

  <nav>
    <div class="nav-lbl">Menu</div>
    <a class="nav-a <?= $page==='dashboard'?'active':'' ?>" href="admin.php?page=dashboard">⊞ &nbsp;Dashboard</a>
    <a class="nav-a <?= $page==='upload'   ?'active':'' ?>" href="admin.php?page=upload">↑ &nbsp;Upload</a>
    <a class="nav-a <?= $page==='messages' ? 'active':'' ?>" href="admin.php?page=messages">💬 &nbsp;Messages</a>
    <a class="nav-a <?= $page==='profile'  ?'active':'' ?>" href="admin.php?page=profile">◎ &nbsp;My Profile</a>
    <div class="nav-lbl" style="margin-top:8px">Site</div>
    <a class="nav-a" href="index.php">🏠 &nbsp;Go to Homepage</a>
    <div class="nav-lbl" style="margin-top:8px">Account</div>
    <a class="nav-a danger" href="logout.php">⏏ &nbsp;Logout</a>
  </nav>

  <!-- ── DEVELOPER CONTACT CARD ── -->
  <div class="dev-card">
    <div class="dev-card-label">Need Help?</div>
    <div class="dev-profile">
      <div class="dev-av">👨‍💻</div>
      <div>
        <div class="dev-name">Developer</div>
        <div class="dev-role">Travelogue System</div>
      </div>
    </div>
    <button class="dev-msg-btn" onclick="openDevMsg()">
      💬 Message Developer
    </button>
  </div>

</div>

<!-- ── MAIN ── -->
<div class="main">

  <!-- TOPBAR -->
  <div class="topbar">
    <div class="topbar-title">
      <?= ['dashboard'=>'Dashboard','upload'=>'Upload','profile'=>'My Profile'][$page] ?? 'Dashboard' ?>
    </div>
    <div class="topbar-right">
      <span class="topbar-welcome">Welcome, <?= htmlspecialchars($_SESSION['user']) ?> 👋</span>
      <a href="index.php" class="btn-home">🏠 Homepage</a>
    </div>
  </div>

  <!-- CONTENT -->
  <div class="content">

    <?php if ($page === 'profile'): ?>
    <!-- ══ PROFILE ══ -->
    <div class="sec-title">My Account</div>
    <div class="card" style="max-width:560px">
      <div style="display:flex;align-items:center;gap:14px;margin-bottom:22px;padding-bottom:18px;border-bottom:1px solid var(--border)">
        <div style="width:48px;height:48px;border-radius:50%;background:var(--green);color:#fff;display:grid;place-items:center;font-size:18px;font-weight:700;flex-shrink:0" id="profile-av">
          <?= strtoupper(substr($admin['name'], 0, 1)) ?>
        </div>
        <div>
          <div style="font-weight:600;font-size:15px" id="profile-name"><?= htmlspecialchars($admin['name']) ?></div>
          <div style="font-size:12px;color:var(--muted)" id="profile-email"><?= htmlspecialchars($admin['email']) ?></div>
        </div>
      </div>
      <div class="field-row">
        <div class="field">
          <label class="lbl">Name</label>
          <input type="text" id="inp-name" value="<?= htmlspecialchars($admin['name']) ?>">
        </div>
        <div class="field">
          <label class="lbl">Email</label>
          <input type="email" id="inp-email" value="<?= htmlspecialchars($admin['email']) ?>">
        </div>
      </div>
      <div class="field">
        <label class="lbl">Status</label>
        <input type="text" value="<?= htmlspecialchars($admin['status']) ?>" disabled>
      </div>
      <div class="btn-row">
        <button class="btn btn-green" id="save-btn" onclick="saveProfile()">Save Changes</button>
        <button class="btn btn-ghost" onclick="resetProfile()">Reset</button>
      </div>
    </div>


    <?php elseif ($page === 'messages'): ?>

  <!-- ══ MESSAGES ══ -->
  <div class="sec-title">User Messages</div>

  <div class="card" style="padding:0;overflow:hidden">
    <?php $msgs = $conn->query("SELECT * FROM messages ORDER BY id DESC"); ?>

    <table>
      <thead>
        <tr>
          <th>Name</th>
          <th>Email</th>
          <th>Message</th>
          <th>Date</th>
          <th>Action</th>
        </tr>
      </thead>

      <tbody>
      <?php while($m = $msgs->fetch_assoc()): ?>
        <tr>
          <td><?= htmlspecialchars($m['name']) ?></td>
          <td><?= htmlspecialchars($m['email']) ?></td>
          <td><?= htmlspecialchars($m['message']) ?></td>
          <td><?= $m['created_at'] ?></td>
          <td>
            <a href="delete_message.php?id=<?= $m['id'] ?>" 
               class="lnk-del"
               onclick="return confirm('Delete this message?')">
               🗑 Delete
            </a>
          </td>
        </tr>
      <?php endwhile; ?>
      </tbody>
    </table>
  </div>




    <?php elseif ($page === 'upload'): ?>
    <!-- ══ UPLOAD ══ -->
    <div class="sec-title">New Post</div>
    <div class="card">
      <form action="upload_process.php" method="POST" enctype="multipart/form-data">
        <div class="field">
          <label class="lbl">Title</label>
          <input type="text" name="title" placeholder="e.g. Sunrise at Mt. Pulag" required>
        </div>
        <div class="field">
          <label class="lbl">Description</label>
          <textarea name="description" placeholder="Tell the story…" required></textarea>
        </div>
        <div class="field">
          <label class="lbl">File / Photo</label>
          <div class="file-area">
            <input type="file" name="file" required id="file-input" accept="image/*,video/*">
            <div style="font-size:20px;margin-bottom:3px">📷</div>
            <div class="file-lbl" id="file-lbl">Choose a file or <span>browse</span></div>
          </div>
          <!-- Live preview before upload -->
          <div id="upload-preview-wrap">
            <img id="upload-preview-img" src="" alt="Preview" style="display:none">
            <video id="upload-preview-vid" controls style="display:none"></video>
          </div>
        </div>
        <div class="btn-row">
          <button type="submit" class="btn btn-green">↑ Publish</button>
          <button type="reset" class="btn btn-ghost" onclick="clearPreview()">Clear</button>
        </div>
      </form>
    </div>

    <div class="sec-title">Manage Posts</div>
    <div class="card" style="padding:0;overflow:hidden">
      <?php $uploads = $conn->query("SELECT * FROM uploads ORDER BY id DESC"); ?>
      <table>
        <thead><tr><th>Preview</th><th>File</th><th>Featured</th><th>Actions</th></tr></thead>
        <tbody>
        <?php while ($row = $uploads->fetch_assoc()):
          $fn  = $row['file_name'];
          $ext = strtolower(pathinfo($fn, PATHINFO_EXTENSION));
          $isVid = in_array($ext, ['mp4','webm']);
        ?>
        <tr>
          <td style="width:70px;padding:8px 14px">
            <?php if ($isVid): ?>
              <video class="thumb-video"
                     src="<?= htmlspecialchars(media_url($fn)) ?>"
                     onclick="openLightbox('video','<?= htmlspecialchars(media_url($fn)) ?>')">
              </video>
            <?php elseif (in_array($ext, ['jpg','jpeg','png','gif','webp'])): ?>
              <img class="post-thumb"
                   src="<?= htmlspecialchars(media_url($fn)) ?>"
                   alt="<?= htmlspecialchars($fn) ?>"
                   onclick="openLightbox('img','<?= htmlspecialchars(media_url($fn)) ?>')">
            <?php else: ?>
              <div class="thumb-placeholder">📄</div>
            <?php endif; ?>
          </td>
          <td style="color:var(--muted);font-size:12px;max-width:160px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">
            <?= htmlspecialchars($fn) ?>
          </td>
          <td>
            <?= $row['featured']==1
              ? '<span class="badge b-star">⭐ Featured</span>'
              : '<span class="badge b-gray">Normal</span>' ?>
          </td>
          <td>
            <div class="act">
              <a href="feature.php?id=<?= $row['id'] ?>&page=upload" class="lnk-feat">⭐ Feature</a>
              <a href="delete_post.php?id=<?= $row['id'] ?>" class="lnk-del" onclick="return confirm('Delete this post?')">🗑 Delete</a>
            </div>
          </td>
        </tr>
        <?php endwhile; ?>
        </tbody>
      </table>
    </div>

    <?php else: ?>
    <!-- ══ DASHBOARD ══ -->
    <div class="stats">
      <div class="stat"><div class="stat-icon ic-b">👥</div><div><div class="stat-val"><?= $total ?></div><div class="stat-lbl">Total Users</div></div></div>
      <div class="stat"><div class="stat-icon ic-y">⏳</div><div><div class="stat-val"><?= $pending ?></div><div class="stat-lbl">Pending</div></div></div>
      <div class="stat"><div class="stat-icon ic-g">✔</div><div><div class="stat-val"><?= $approved ?></div><div class="stat-lbl">Approved</div></div></div>
      <div class="stat"><div class="stat-icon ic-e">📸</div><div><div class="stat-val"><?= $uploads_count ?></div><div class="stat-lbl">Total Posts</div></div></div>
    </div>

    <div class="sec-title">User Management</div>
    <div class="card" style="padding:0;overflow:hidden">
      <?php $result = $conn->query("SELECT * FROM user"); ?>
      <table>
        <thead><tr><th>Name</th><th>Email</th><th>Status</th><th>Role</th><th>Actions</th></tr></thead>
        <tbody>
        <?php while ($row = $result->fetch_assoc()): ?>
        <?php
          $s  = $row['status'];
          $bc = $s==='Approved' ? 'b-green' : ($s==='Pending' ? 'b-yellow' : 'b-red');
        ?>
        <tr>
          <td>
            <div style="display:flex;align-items:center;gap:8px">
              <div style="width:28px;height:28px;border-radius:50%;background:var(--green);color:#fff;display:grid;place-items:center;font-size:11px;font-weight:700;flex-shrink:0">
                <?= strtoupper(substr($row['name'], 0, 1)) ?>
              </div>
              <?= htmlspecialchars($row['name']) ?>
            </div>
          </td>
          <td style="color:var(--muted)"><?= htmlspecialchars($row['email']) ?></td>
          <td><span class="badge <?= $bc ?>"><?= htmlspecialchars($s) ?></span></td>
          <td>
            <span class="badge <?= $row['privileged']==='admin'?'b-green':'b-gray' ?>">
              <?= htmlspecialchars($row['privileged']) ?>
            </span>
          </td>
          <td>
            <div class="act">
              <button class="lnk-edit"
                onclick="openEdit(
                  <?= $row['id'] ?>,
                  '<?= addslashes(htmlspecialchars($row['name'])) ?>',
                  '<?= addslashes(htmlspecialchars($row['email'])) ?>',
                  '<?= addslashes($row['status']) ?>',
                  '<?= addslashes($row['privileged']) ?>'
                )">✏️ Edit</button>
              <a href="delete.php?id=<?= $row['id'] ?>" class="lnk-del" onclick="return confirm('Delete this user?')">🗑 Delete</a>
            </div>
          </td>
        </tr>
        <?php endwhile; ?>
        </tbody>
      </table>
    </div>

    <?php endif; ?>
  </div>
</div>

<!-- ══ EDIT USER MODAL ══ -->
<div class="modal-backdrop" id="editModal">
  <div class="modal">
    <div class="modal-head">
      <div class="modal-title">Edit User</div>
      <button class="modal-close" onclick="closeEdit()">✕</button>
    </div>
    <div class="modal-user-info">
      <div class="modal-av" id="modal-av">U</div>
      <div>
        <div class="modal-uname" id="modal-uname">—</div>
        <div class="modal-uemail" id="modal-uemail">—</div>
      </div>
    </div>
    <input type="hidden" id="edit-uid">
    <div class="field">
      <label class="lbl">Status</label>
      <select class="form-sel" id="edit-status">
        <option value="Pending">Pending</option>
        <option value="Approved">Approved</option>
        <option value="Disapproved">Disapproved</option>
      </select>
    </div>
    <div class="field">
      <label class="lbl">Role</label>
      <select class="form-sel" id="edit-role">
        <option value="user">User</option>
        <option value="admin">Admin</option>
      </select>
    </div>
    <div class="btn-row">
      <button class="btn btn-green" id="modal-save-btn" onclick="saveEdit()">Save Changes</button>
      <button class="btn btn-ghost" onclick="closeEdit()">Cancel</button>
    </div>
  </div>
</div>

<!-- ══ LIGHTBOX ══ -->
<div class="lightbox" id="lightbox" onclick="closeLightbox()">
  <span class="lightbox-close" onclick="closeLightbox()">✕</span>
  <img id="lb-img" src="" alt="" style="display:none" onclick="event.stopPropagation()">
  <video id="lb-vid" controls style="display:none" onclick="event.stopPropagation()"></video>
</div>

<!-- ══ DEVELOPER MESSAGE MODAL ══ -->
<div class="modal-backdrop" id="devMsgModal">
  <div class="devmsg-modal">
    <div class="modal-head">
      <div class="modal-title">Contact Developer</div>
      <button class="modal-close" onclick="closeDevMsg()">✕</button>
    </div>
    <div class="devmsg-header">
      <div class="devmsg-av">👨‍💻</div>
      <div>
        <div class="devmsg-name">Travelogue Developer</div>
        <div class="devmsg-subtitle">System Administrator &amp; Builder</div>
      </div>
    </div>
    <div class="devmsg-body">
      Need help with the system, found a bug, or want to request a feature? 
      Reach out through any of the channels below. 🌿
    </div>
    <div class="devmsg-contact-row">
      <!-- Update these links/values with the actual developer contact info -->
      <a href="mailto:developer@travelogue.com" class="contact-item">
        <span class="contact-icon">✉️</span>
        <div>
          <span class="contact-label">Email</span>
          <span class="contact-val">developer@travelogue.com</span>
        </div>
      </a>
      <a href="https://facebook.com/yourpage" target="_blank" class="contact-item">
        <span class="contact-icon">📘</span>
        <div>
          <span class="contact-label">Facebook</span>
          <span class="contact-val">facebook.com/yourpage</span>
        </div>
      </a>
      <a href="https://github.com/yourrepo" target="_blank" class="contact-item">
        <span class="contact-icon">🐙</span>
        <div>
          <span class="contact-label">GitHub</span>
          <span class="contact-val">github.com/yourrepo</span>
        </div>
      </a>
    </div>
    <button class="btn btn-green" style="width:100%" onclick="closeDevMsg()">Close</button>
  </div>
</div>

<!-- TOAST -->
<div id="toast"></div>

<script>
  // ── File input + live preview ──
  const fi = document.getElementById('file-input');
  if (fi) {
    fi.addEventListener('change', function () {
      const file = this.files[0];
      if (!file) return;
      document.getElementById('file-lbl').innerHTML = `<span>${file.name}</span>`;
      const wrap = document.getElementById('upload-preview-wrap');
      const img  = document.getElementById('upload-preview-img');
      const vid  = document.getElementById('upload-preview-vid');
      const url  = URL.createObjectURL(file);
      if (file.type.startsWith('video/')) {
        img.style.display = 'none';
        vid.src = url; vid.style.display = 'block';
      } else if (file.type.startsWith('image/')) {
        vid.style.display = 'none';
        img.src = url; img.style.display = 'block';
      }
      wrap.style.display = 'block';
    });
  }

  function clearPreview() {
    const wrap = document.getElementById('upload-preview-wrap');
    if (wrap) { wrap.style.display = 'none'; }
    document.getElementById('file-lbl').innerHTML = 'Choose a file or <span>browse</span>';
  }

  // ── Profile reset ──
  const origName  = document.getElementById('inp-name')  ? document.getElementById('inp-name').value  : '';
  const origEmail = document.getElementById('inp-email') ? document.getElementById('inp-email').value : '';
  function resetProfile() {
    document.getElementById('inp-name').value  = origName;
    document.getElementById('inp-email').value = origEmail;
  }

  // ── Profile AJAX save ──
  function saveProfile() {
    const name  = document.getElementById('inp-name').value.trim();
    const email = document.getElementById('inp-email').value.trim();
    if (!name || !email) { showToast('Name and email are required.', true); return; }
    const btn = document.getElementById('save-btn');
    btn.textContent = 'Saving…'; btn.disabled = true;
    const fd = new FormData();
    fd.append('ajax_profile', '1');
    fd.append('name', name);
    fd.append('email', email);
    fetch(window.location.href, { method: 'POST', body: fd })
      .then(r => r.json())
      .then(data => {
        btn.textContent = 'Save Changes'; btn.disabled = false;
        if (data.ok) {
          document.getElementById('profile-name').textContent  = data.name;
          document.getElementById('profile-email').textContent = data.email;
          document.getElementById('profile-av').textContent    = data.name[0].toUpperCase();
          document.getElementById('sidebar-name').textContent  = data.name;
          document.getElementById('sidebar-av').textContent    = data.name[0].toUpperCase();
          showToast('✓ Profile updated!');
        } else {
          showToast('Something went wrong.', true);
        }
      })
      .catch(() => { btn.textContent = 'Save Changes'; btn.disabled = false; showToast('Network error.', true); });
  }

  // ── Edit user modal ──
  function openEdit(id, name, email, status, role) {
    document.getElementById('edit-uid').value       = id;
    document.getElementById('modal-av').textContent     = name[0].toUpperCase();
    document.getElementById('modal-uname').textContent  = name;
    document.getElementById('modal-uemail').textContent = email;
    document.getElementById('edit-status').value    = status;
    document.getElementById('edit-role').value      = role;
    document.getElementById('editModal').classList.add('open');
  }
  function closeEdit() { document.getElementById('editModal').classList.remove('open'); }
  document.getElementById('editModal').addEventListener('click', function(e) {
    if (e.target === this) closeEdit();
  });

  function saveEdit() {
    const id     = document.getElementById('edit-uid').value;
    const status = document.getElementById('edit-status').value;
    const role   = document.getElementById('edit-role').value;
    const btn    = document.getElementById('modal-save-btn');
    btn.textContent = 'Saving…'; btn.disabled = true;
    const fd = new FormData();
    fd.append('ajax_edit_user', '1');
    fd.append('user_id',    id);
    fd.append('status',     status);
    fd.append('privileged', role);
    fetch(window.location.href, { method: 'POST', body: fd })
      .then(r => r.json())
      .then(data => {
        btn.textContent = 'Save Changes'; btn.disabled = false;
        if (data.ok) {
          closeEdit();
          showToast('✓ User updated!');
          setTimeout(() => location.reload(), 900);
        } else {
          showToast('Something went wrong.', true);
        }
      })
      .catch(() => { btn.textContent = 'Save Changes'; btn.disabled = false; showToast('Network error.', true); });
  }

  // ── Lightbox ──
  function openLightbox(type, src) {
    const lb  = document.getElementById('lightbox');
    const img = document.getElementById('lb-img');
    const vid = document.getElementById('lb-vid');
    if (type === 'img') {
      img.src = src; img.style.display = 'block';
      vid.style.display = 'none'; vid.src = '';
    } else {
      vid.src = src; vid.style.display = 'block';
      img.style.display = 'none'; img.src = '';
    }
    lb.classList.add('open');
  }
  function closeLightbox() {
    const lb  = document.getElementById('lightbox');
    const vid = document.getElementById('lb-vid');
    lb.classList.remove('open');
    vid.pause(); vid.src = '';
    document.getElementById('lb-img').src = '';
  }

  // ── Developer message modal ──
  function openDevMsg()  { document.getElementById('devMsgModal').classList.add('open'); }
  function closeDevMsg() { document.getElementById('devMsgModal').classList.remove('open'); }
  document.getElementById('devMsgModal').addEventListener('click', function(e) {
    if (e.target === this) closeDevMsg();
  });

  // ── Toast ──
  function showToast(msg, isErr = false) {
    const t = document.getElementById('toast');
    t.textContent = msg;
    t.style.background = isErr ? '#991b1b' : 'var(--deep)';
    t.classList.add('show');
    setTimeout(() => t.classList.remove('show'), 3000);
  }
</script>

</body>
</html>