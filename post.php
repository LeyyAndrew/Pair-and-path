<?php
session_start();
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");
include "config.php";
require_once __DIR__ . '/cloud.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0) {
  die("Invalid post ID");
}
$stmt = $conn->prepare("SELECT * FROM uploads WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$post = $stmt->get_result()->fetch_assoc();

if (!$post) { echo "Post not found"; exit(); }

// Fetch post author profile pic
$author_pic = null;
$author_q = $conn->prepare("SELECT profile_pic FROM user WHERE name=?");
$author_q->bind_param("s", $post['uploaded_by']);
$author_q->execute();
$author_row = $author_q->get_result()->fetch_assoc();
if ($author_row) $author_pic = $author_row['profile_pic'];

$file = $post['file_name'];
$ext  = strtolower(pathinfo($file, PATHINFO_EXTENSION));
$isVideo = in_array($ext, ['mp4','webm']);

$comments_q = $conn->prepare("SELECT * FROM comments WHERE post_id = ? ORDER BY id ASC");
$comments_q->bind_param("i", $post['id']);
$comments_q->execute();
$result = $comments_q->get_result();
$comments_all = $result->fetch_all(MYSQLI_ASSOC);
$count = count($comments_all);

// Delete permissions + CSRF token
if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
$csrf    = $_SESSION['csrf'];
$isAdmin = isset($_SESSION['role']) && strtolower($_SESSION['role']) === 'admin';
$canDelete = fn($owner) => isset($_SESSION['user']) && ($isAdmin || $owner === $_SESSION['user']);

$react_q = $conn->prepare("SELECT reaction_type, COUNT(*) as total FROM reactions WHERE post_id = ? GROUP BY reaction_type");
$react_q->bind_param("i", $post['id']);
$react_q->execute();
$reacts = $react_q->get_result()->fetch_all(MYSQLI_ASSOC);
$total_reactions = array_sum(array_column($reacts, 'total'));

// Fetch this user's existing reaction (if logged in)
$my_reaction = null;
if (isset($_SESSION['user'])) {
  $my_react_q = $conn->prepare("SELECT reaction_type FROM reactions WHERE post_id = ? AND user_name = ? LIMIT 1");
  $my_react_q->bind_param("is", $post['id'], $_SESSION['user']);
  $my_react_q->execute();
  $my_react_row = $my_react_q->get_result()->fetch_assoc();
  if ($my_react_row) $my_reaction = $my_react_row['reaction_type'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($post['title']) ?> — Pair &amp; Path</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@0,9..144,400;0,9..144,500;0,9..144,600;1,9..144,400&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

  <style>
    *, *::before, *::after { margin: 0; padding: 0; box-sizing: border-box; }
    html, body { width: 100%; height: 100%; overflow: hidden; }

    :root {
      --forest: #14302a;
      --moss: #2d5b4c;
      --gold: #e3a83b;
      --gold-d: #c98f26;
      --mist: #f3f6f2;
      --ink: #14221f;
      --muted: #5d6c67;
      --soft: #93a19b;
      --line: #e1e7e1;
      --danger: #c4493f;
      --display: 'Fraunces', Georgia, serif;
      --body: 'Plus Jakarta Sans', system-ui, sans-serif;
      --ease: cubic-bezier(0.16, 1, 0.3, 1);
      --ease-back: cubic-bezier(0.34, 1.56, 0.64, 1);
    }

    body { font-family: var(--body); color: var(--ink); background: transparent; display: flex; align-items: center; justify-content: center; -webkit-font-smoothing: antialiased; }
    button, input { font-family: inherit; }
    :focus-visible { outline: 3px solid var(--gold); outline-offset: 2px; }

    /* Backdrop (hidden when inside the overlay iframe) */
    .page-bg { position: fixed; inset: 0; background: url('<?= htmlspecialchars(media_url($file)) ?>') center/cover no-repeat; filter: blur(40px) brightness(0.3) saturate(0.7); transform: scale(1.15); z-index: 0; }
    .page-scrim { position: fixed; inset: 0; background: rgba(10,24,20,.6); z-index: 1; cursor: pointer; }

    .btn-close { position: fixed; top: .85rem; right: 1rem; z-index: 100; width: 38px; height: 38px; border-radius: 50%; background: rgba(255,255,255,.16); border: 1px solid rgba(255,255,255,.25); backdrop-filter: blur(10px); color: #fff; font-size: 15px; display: flex; align-items: center; justify-content: center; cursor: pointer; transition: all .2s var(--ease); }
    .btn-close:hover { background: var(--gold); border-color: var(--gold); color: var(--forest); transform: rotate(90deg); }

    /* Modal shell */
    .modal { position: relative; z-index: 10; display: flex; width: min(96vw, 1060px); height: min(92vh, 680px); border-radius: 24px; overflow: hidden; background: #fff; box-shadow: 0 30px 80px rgba(0,0,0,.5); animation: modalPop .42s var(--ease) both; }
    @keyframes modalPop { from { opacity: 0; transform: scale(.94) translateY(24px); } to { opacity: 1; transform: none; } }

    /* Media panel */
    .panel-media { flex: 1.2; background: #0d1f1b; position: relative; overflow: hidden; display: flex; align-items: center; justify-content: center; min-width: 0; cursor: pointer; }
    .panel-media img, .panel-media video { width: 100%; height: 100%; object-fit: cover; display: block; pointer-events: none; }
    .panel-media::after { content: ''; position: absolute; inset: 0; background: linear-gradient(to top, rgba(10,24,20,.55) 0%, transparent 38%); pointer-events: none; }

    .heart-burst { position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%) scale(0); font-size: 88px; pointer-events: none; z-index: 5; filter: drop-shadow(0 4px 16px rgba(224,85,69,.5)); animation: heartBurst .68s var(--ease-back) forwards; }
    @keyframes heartBurst { 0% { transform: translate(-50%,-50%) scale(0); opacity: 1; } 55% { transform: translate(-50%,-50%) scale(1.2); opacity: 1; } 100% { transform: translate(-50%,-50%) scale(1); opacity: 0; } }

    .media-author-tag { position: absolute; bottom: 1.1rem; left: 1.2rem; z-index: 3; display: flex; align-items: center; gap: 8px; background: rgba(255,255,255,.95); border-radius: 999px; padding: 5px 14px 5px 5px; }
    .media-author-av { width: 28px; height: 28px; border-radius: 50%; background: var(--forest); display: flex; align-items: center; justify-content: center; font-size: 12px; font-weight: 700; color: var(--gold); overflow: hidden; flex-shrink: 0; }
    .media-author-av img { width: 100%; height: 100%; object-fit: cover; }
    .media-author-name { font-size: 12.5px; font-weight: 600; color: var(--forest); }
    .media-featured-badge { position: absolute; top: 1rem; left: 1rem; z-index: 3; background: var(--gold); color: var(--forest); font-size: 12px; font-weight: 700; padding: .3rem .9rem; border-radius: 999px; }

    /* Content panel */
    .panel-content { width: 380px; flex-shrink: 0; background: #fff; display: flex; flex-direction: column; overflow: hidden; }
    .panel-header { display: flex; align-items: center; gap: 12px; padding: 14px 64px 14px 18px; background: linear-gradient(135deg, var(--forest), var(--moss)); color: #fff; flex-shrink: 0; }
    .avatar-ring { width: 42px; height: 42px; border-radius: 50%; padding: 2px; background: var(--gold); flex-shrink: 0; }
    .avatar-inner { width: 100%; height: 100%; border-radius: 50%; background: var(--forest); display: flex; align-items: center; justify-content: center; font-family: var(--display); font-size: 16px; font-weight: 500; color: var(--gold); border: 2px solid var(--forest); overflow: hidden; }
    .avatar-inner img { width: 100%; height: 100%; object-fit: cover; }
    .header-info { flex: 1; min-width: 0; }
    .header-handle { font-size: 14px; font-weight: 600; color: #fff; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .header-sub { font-size: 12px; color: rgba(255,255,255,.72); margin-top: 1px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .header-more { display: none; }

    .panel-scroll { flex: 1; overflow-y: auto; overscroll-behavior: contain; }
    .panel-scroll::-webkit-scrollbar { width: 4px; }
    .panel-scroll::-webkit-scrollbar-track { background: transparent; }
    .panel-scroll::-webkit-scrollbar-thumb { background: var(--line); border-radius: 2px; }

    /* Caption */
    .post-desc-block { padding: 18px 18px 16px; border-bottom: 1px solid var(--line); }
    .post-desc-inner { display: flex; gap: 12px; }
    .post-desc-av { display: none; }
    .post-desc-body { flex: 1; min-width: 0; }
    .post-title-chip { display: block; font-family: var(--display); font-size: 1.6rem; font-weight: 500; line-height: 1.2; letter-spacing: -.01em; color: var(--ink); margin-bottom: .5rem; }
    .post-title-chip::before { content: ''; display: block; width: 28px; height: 2px; background: var(--gold); margin-bottom: .7rem; }
    .post-desc-text { font-size: 14px; color: var(--muted); line-height: 1.7; }
    .post-desc-date { font-size: 12px; font-weight: 600; color: var(--gold-d); margin-top: 10px; }

    .comments-count-bar { padding: 12px 18px 4px; font-size: 13px; font-weight: 700; color: var(--moss); }
    .comments-list { padding: 6px 18px 12px; }

    .c-item { display: flex; gap: 10px; padding: 8px 0; animation: cSlideIn .28s var(--ease) both; }
    @keyframes cSlideIn { from { opacity: 0; transform: translateY(5px); } to { opacity: 1; transform: none; } }
    .c-av { width: 32px; height: 32px; border-radius: 50%; flex-shrink: 0; background: var(--moss); display: flex; align-items: center; justify-content: center; font-size: 12px; font-weight: 700; color: #fff; margin-top: 1px; overflow: hidden; }
    .c-av img { width: 100%; height: 100%; object-fit: cover; }
    .c-bd { flex: 1; min-width: 0; }
    .c-bubble { background: var(--mist); border-radius: 16px; border-top-left-radius: 4px; padding: 9px 14px; display: inline-block; max-width: 100%; }
    .c-name { font-size: 12.5px; font-weight: 700; color: var(--forest); display: block; margin-bottom: 2px; }
    .c-text { font-size: 13.5px; color: var(--ink); line-height: 1.5; word-break: break-word; }
    .c-foot { display: flex; align-items: center; gap: 12px; padding: 5px 4px 0; }
    .c-time { font-size: 11.5px; color: var(--soft); }
    .c-action { font-size: 12px; font-weight: 600; color: var(--muted); background: none; border: none; cursor: pointer; padding: 0; transition: color .15s; }
    .c-action:hover { color: var(--moss); }
    .c-like-wrap { display: flex; align-items: center; gap: 4px; margin-left: auto; }
    .c-like-btn { background: none; border: none; cursor: pointer; font-size: 14px; line-height: 1; padding: 2px; transition: transform .22s var(--ease-back); display: flex; align-items: center; filter: grayscale(.5); }
    .c-like-btn:hover { transform: scale(1.25); filter: grayscale(0); }
    .c-like-btn.liked { filter: grayscale(0); animation: heartPop .35s var(--ease-back); }
    @keyframes heartPop { 0% { transform: scale(1); } 50% { transform: scale(1.55); } 100% { transform: scale(1); } }
    .c-like-count { font-size: 11.5px; color: var(--soft); min-width: 8px; }
    .c-like-count.has-likes { color: var(--danger); font-weight: 700; }
    .c-delete { font-size: 12px; color: var(--danger); text-decoration: none; opacity: .6; transition: opacity .15s; }
    .c-delete:hover { opacity: 1; }
    .c-del-form { display: inline; }
    button.c-delete { background: none; border: none; cursor: pointer; padding: 0; font-weight: 600; }
    .reply-item .c-del-form { display: block; padding: 2px 6px 0; }

    .reply-box { display: none; margin-top: 8px; background: #fff; border: 1.5px solid var(--line); border-radius: 14px; padding: 8px 12px; }
    .reply-box.open { display: block; animation: replySlide .2s var(--ease) both; }
    @keyframes replySlide { from { opacity: 0; transform: translateY(-4px); } to { opacity: 1; transform: none; } }
    .reply-box:focus-within { border-color: var(--moss); box-shadow: 0 0 0 3px rgba(45,91,76,.12); }
    .reply-box form { display: flex; align-items: center; gap: 8px; }
    .reply-box input { flex: 1; font-size: 13px; color: var(--ink); background: transparent; border: none; outline: none; padding: 2px 0; min-width: 0; }
    .reply-box input::placeholder { color: var(--soft); }
    .reply-box button[type="submit"] { font-size: 12.5px; font-weight: 700; color: var(--moss); background: none; border: none; cursor: pointer; padding: 4px 8px; border-radius: 999px; transition: background .15s; white-space: nowrap; }
    .reply-box button[type="submit"]:hover { background: var(--mist); }
    .reply-close { background: none; border: none; cursor: pointer; font-size: 15px; color: var(--soft); line-height: 1; padding: 2px 4px; border-radius: 4px; transition: color .15s; flex-shrink: 0; }
    .reply-close:hover { color: var(--danger); }

    .replies-wrap { margin-top: 5px; }
    .view-replies-btn { background: none; border: none; cursor: pointer; font-size: 12px; font-weight: 600; color: var(--muted); display: flex; align-items: center; gap: 8px; padding: 4px 0; margin-top: 2px; transition: color .15s; }
    .view-replies-btn::before { content: ''; display: inline-block; width: 22px; height: 2px; background: var(--gold); flex-shrink: 0; }
    .view-replies-btn:hover { color: var(--moss); }
    .replies-list { display: none; flex-direction: column; gap: 8px; margin-top: 8px; }
    .replies-list.open { display: flex; }
    .reply-item { display: flex; gap: 8px; align-items: flex-start; animation: cSlideIn .22s var(--ease) both; }
    .reply-av { width: 26px; height: 26px; border-radius: 50%; flex-shrink: 0; background: var(--gold); display: flex; align-items: center; justify-content: center; font-size: 10px; font-weight: 700; color: var(--forest); overflow: hidden; }
    .reply-av img { width: 100%; height: 100%; object-fit: cover; }
    .reply-bubble { background: var(--mist); border-radius: 14px; border-top-left-radius: 4px; padding: 7px 12px; display: inline-block; }
    .reply-name { font-size: 12px; font-weight: 700; color: var(--forest); display: block; margin-bottom: 1px; }
    .reply-text { font-size: 13px; color: var(--ink); line-height: 1.5; }

    .no-c { text-align: center; padding: 2.5rem 1rem; color: var(--muted); font-size: 13.5px; }
    .no-c-icon { font-size: 1.6rem; width: 56px; height: 56px; display: inline-grid; place-items: center; border-radius: 16px; background: var(--forest); margin-bottom: 12px; }
    .no-c-title { font-family: var(--display); font-size: 1.25rem; font-weight: 500; color: var(--ink); margin-bottom: 4px; }

    /* Reactions */
    .reactions-bar { padding: 10px 16px 10px; border-top: 1px solid var(--line); flex-shrink: 0; }
    .reaction-btns { display: flex; align-items: center; gap: 2px; margin-bottom: 8px; }
    .r-btn { background: none; border: none; font-size: 21px; cursor: pointer; padding: 5px 8px; border-radius: 999px; transition: transform .25s var(--ease-back), background .15s; line-height: 1; }
    .r-btn:hover { transform: scale(1.25); background: var(--mist); }
    .r-btn.active { background: rgba(227,168,59,.2); box-shadow: inset 0 0 0 1.5px var(--gold); animation: reactPop .35s var(--ease-back); }
    @keyframes reactPop { 0% { transform: scale(1); } 50% { transform: scale(1.5); } 100% { transform: scale(1); } }
    .r-share, .r-bookmark { background: none; border: none; cursor: pointer; padding: 7px; color: var(--muted); border-radius: 50%; transition: all .2s var(--ease-back); display: flex; align-items: center; }
    .r-share { margin-left: 6px; }
    .r-share:hover, .r-bookmark:hover { color: var(--forest); background: var(--mist); transform: scale(1.1); }
    .r-bookmark { margin-left: auto; }
    .r-bookmark.saved { color: var(--gold-d); }
    .r-bookmark.saved svg { fill: var(--gold); }
    .stats-row { display: flex; align-items: center; gap: 8px; margin-bottom: 2px; flex-wrap: wrap; }
    .stats-count { font-size: 13px; font-weight: 700; color: var(--forest); }
    .stats-reacts { font-size: 12.5px; color: var(--muted); }
    .date-line { font-size: 11px; color: var(--soft); letter-spacing: .06em; }

    /* Comment input */
    .comment-bar { display: flex; align-items: center; gap: 10px; padding: 10px 16px 14px; border-top: 1px solid var(--line); flex-shrink: 0; }
    .cb-av { width: 30px; height: 30px; border-radius: 50%; flex-shrink: 0; background: var(--forest); display: flex; align-items: center; justify-content: center; font-size: 12px; color: var(--gold); font-weight: 700; overflow: hidden; }
    .cb-av img { width: 100%; height: 100%; object-fit: cover; }
    .comment-bar form { flex: 1; display: flex; align-items: center; gap: 8px; min-width: 0; }
    .comment-input-wrap { flex: 1; background: var(--mist); border-radius: 999px; display: flex; align-items: center; padding: 8px 14px; gap: 6px; border: 1.5px solid var(--line); transition: border-color .2s, background .2s, box-shadow .2s; min-width: 0; }
    .comment-input-wrap:focus-within { background: #fff; border-color: var(--moss); box-shadow: 0 0 0 4px rgba(45,91,76,.12); }
    .comment-bar input { flex: 1; font-size: 13.5px; color: var(--ink); background: transparent; border: none; outline: none; min-width: 0; }
    .comment-bar input::placeholder { color: var(--soft); }
    .cb-emoji { font-size: 16px; background: none; border: none; cursor: pointer; padding: 0; opacity: .55; transition: opacity .15s, transform .15s; flex-shrink: 0; }
    .cb-emoji:hover { opacity: 1; transform: scale(1.2); }
    .cb-submit { font-size: 13px; font-weight: 700; color: var(--forest); background: var(--gold); border: none; cursor: pointer; padding: 8px 16px; border-radius: 999px; opacity: .4; pointer-events: none; transition: opacity .15s, background .15s; flex-shrink: 0; }
    .cb-submit.active { opacity: 1; pointer-events: auto; }
    .cb-submit.active:hover { background: #efba57; }

    .login-bar { padding: 14px 16px 16px; border-top: 1px solid var(--line); text-align: center; background: var(--mist); }
    .login-bar p { font-size: 13.5px; color: var(--muted); }
    .login-bar a { color: var(--moss); font-weight: 700; text-decoration: none; }
    .login-bar a:hover { text-decoration: underline; }

    /* Delete confirmation dialog */
    .dlg-backdrop { position: fixed; inset: 0; z-index: 300; display: flex; align-items: center; justify-content: center; padding: 1.2rem; background: rgba(10,24,20,.62); backdrop-filter: blur(6px); animation: dlgFade .2s ease both; }
    .dlg-backdrop[hidden] { display: none; }
    @keyframes dlgFade { from { opacity: 0; } to { opacity: 1; } }
    .dlg { width: min(380px, 100%); background: #fff; border-radius: 24px; padding: 2rem 1.8rem 1.6rem; text-align: center; box-shadow: 0 30px 80px rgba(0,0,0,.45); animation: dlgPop .3s var(--ease) both; }
    @keyframes dlgPop { from { opacity: 0; transform: scale(.92) translateY(16px); } to { opacity: 1; transform: none; } }
    .dlg-icon { width: 60px; height: 60px; margin: 0 auto 1.1rem; display: grid; place-items: center; border-radius: 18px; background: var(--forest); color: var(--gold); }
    .dlg-icon svg { width: 26px; height: 26px; }
    .dlg h3 { font: 500 1.55rem/1.2 var(--display); letter-spacing: -.01em; margin-bottom: .4rem; }
    .dlg-text { font-size: 14px; color: var(--muted); line-height: 1.6; }
    .dlg-quote { margin: 1.1rem 0 0; padding: .7rem 1rem; text-align: left; background: var(--mist); border-left: 3px solid var(--gold); border-radius: 4px 12px 12px 4px; font-size: 13.5px; color: var(--ink); line-height: 1.5; overflow: hidden; display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; word-break: break-word; }
    .dlg-quote b { display: block; font-size: 12px; color: var(--forest); margin-bottom: 1px; }
    .dlg-warn { margin-top: .8rem; font-size: 12.5px; font-weight: 600; color: var(--danger); }
    .dlg-actions { display: flex; gap: .7rem; margin-top: 1.5rem; }
    .dlg-btn { flex: 1; font: 600 14px var(--body); padding: .8rem 1rem; border-radius: 999px; border: 1.5px solid transparent; cursor: pointer; transition: background .2s, border-color .2s, color .2s, transform .2s; }
    .dlg-btn:hover { transform: translateY(-2px); }
    .dlg-btn.ghost { background: #fff; border-color: var(--line); color: var(--ink); }
    .dlg-btn.ghost:hover { border-color: var(--moss); color: var(--moss); }
    .dlg-btn.danger { background: var(--danger); color: #fff; }
    .dlg-btn.danger:hover { background: #ad3b32; }
    .dlg-btn:disabled { opacity: .6; cursor: default; transform: none; }

    /* Live removal */
    .c-item.removing, .reply-item.removing { overflow: hidden; opacity: 0; transform: translateX(14px); transition: height .32s var(--ease), opacity .22s ease, transform .3s ease, padding .32s var(--ease), margin .32s var(--ease); height: 0 !important; padding-top: 0 !important; padding-bottom: 0 !important; margin: 0 !important; }

    /* Toast */
    .toast { position: fixed; left: 50%; bottom: 1.4rem; z-index: 400; transform: translateX(-50%) translateY(16px); background: var(--forest); color: #fff; border: 1px solid rgba(227,168,59,.6); padding: .65rem 1.3rem; border-radius: 999px; font-size: 13px; font-weight: 600; opacity: 0; pointer-events: none; transition: all .3s ease; white-space: nowrap; box-shadow: 0 10px 30px rgba(0,0,0,.3); }
    .toast.show { opacity: 1; transform: translateX(-50%) translateY(0); }
    .toast.error { background: var(--danger); border-color: transparent; }

    /* Mobile */
    @media (max-width: 700px) {
      html, body { overflow: auto; }
      .page-bg, .page-scrim { display: none; }
      body { background: #fff; align-items: flex-start; }
      .btn-close { background: rgba(255,255,255,.95); border-color: transparent; color: var(--forest); box-shadow: 0 4px 14px rgba(0,0,0,.25); }
      .modal { flex-direction: column; width: 100%; height: auto; min-height: 100dvh; border-radius: 0; box-shadow: none; animation: none; }
      .panel-media { flex: none; width: 100%; height: 60vw; min-height: 240px; }
      .panel-content { width: 100%; overflow: visible; }
      .panel-header { padding-right: 18px; }
      .panel-scroll { overflow: visible; flex: none; }
    }
    @media (prefers-reduced-motion: reduce) {
      *, *::before, *::after { transition: none !important; animation: none !important; }
    }
  </style>
  <script>
    // Hide backdrop elements when running inside an iframe (overlay mode)
    if (window.self !== window.top) {
      document.addEventListener('DOMContentLoaded', function() {
        var bg = document.querySelector('.page-bg');
        var scrim = document.querySelector('.page-scrim');
        if (bg) bg.style.display = 'none';
        if (scrim) scrim.style.display = 'none';
      });
    }
  </script>
</head>
<body>

<div class="page-bg"></div>
<div class="page-scrim" onclick="closeAndGoBack()"></div>
<button class="btn-close" title="Close (Esc)" onclick="closeAndGoBack()">✕</button>

<div class="modal">

  <!-- LEFT: MEDIA -->
  <div class="panel-media" id="media-panel" ondblclick="doubleTapLike()">
    <?php if ($isVideo): ?>
      <video autoplay muted loop playsinline>
        <source src="<?= htmlspecialchars(media_url($file)) ?>" type="video/<?= $ext ?>">
      </video>
    <?php else: ?>
      <img src="<?= htmlspecialchars(media_url($file)) ?>"
           alt="<?= htmlspecialchars($post['title']) ?>"
           onerror="this.src='https://images.unsplash.com/photo-1506744038136-46273834b3fb?auto=format&fit=crop&w=1400&q=80'">
    <?php endif; ?>

    <?php if (!empty($post['featured']) && $post['featured'] == 1): ?>
      <div class="media-featured-badge">✦ Featured</div>
    <?php endif; ?>

    <div class="media-author-tag">
      <div class="media-author-av">
        <?php if (!empty($author_pic)): ?>
          <img src="profiles/<?= htmlspecialchars($author_pic) ?>" alt="">
        <?php else: ?>
          <?= strtoupper(substr($post['uploaded_by'] ?? 'P', 0, 1)) ?>
        <?php endif; ?>
      </div>
      <span class="media-author-name"><?= htmlspecialchars($post['uploaded_by'] ?? 'Pair & Path') ?></span>
    </div>
  </div>

  <!-- RIGHT: CONTENT PANEL -->
  <div class="panel-content">

    <!-- Header -->
    <div class="panel-header">
      <div class="avatar-ring">
        <div class="avatar-inner">
          <?php if (!empty($author_pic)): ?>
            <img src="profiles/<?= htmlspecialchars($author_pic) ?>" alt="">
          <?php else: ?>
            <?= strtoupper(substr($post['uploaded_by'] ?? 'P', 0, 1)) ?>
          <?php endif; ?>
        </div>
      </div>
      <div class="header-info">
        <div class="header-handle"><?= htmlspecialchars($post['uploaded_by'] ?? 'Pair & Path') ?></div>
        <div class="header-sub"><?= htmlspecialchars($post['title']) ?></div>
      </div>
      <button class="header-more" title="More">···</button>
    </div>

    <!-- Scrollable area -->
    <div class="panel-scroll" id="scroll-area">

      <!-- Post caption -->
      <div class="post-desc-block">
        <div class="post-desc-inner">
          <div class="post-desc-av">
            <?php if (!empty($author_pic)): ?>
              <img src="profiles/<?= htmlspecialchars($author_pic) ?>" alt="">
            <?php else: ?>
              <?= strtoupper(substr($post['uploaded_by'] ?? 'P', 0, 1)) ?>
            <?php endif; ?>
          </div>
          <div class="post-desc-body">
            <span class="post-title-chip"><?= htmlspecialchars($post['title']) ?></span>
            <p class="post-desc-text"><?= nl2br(htmlspecialchars($post['description'])) ?></p>
            <div class="post-desc-date"><?= date("F j, Y", strtotime($post['uploaded_at'])) ?></div>
          </div>
        </div>
      </div>

      <!-- Comments count header -->
      <?php if ($count > 0): ?>
      <div class="comments-count-bar">
        <?= $count ?> comment<?= $count !== 1 ? 's' : '' ?>
      </div>
      <?php endif; ?>

      <!-- Comments -->
      <div class="comments-list">
        <?php if ($count > 0): ?>
          <?php foreach ($comments_all as $i => $c): ?>
            <?php if ($c['parent_id'] == NULL): ?>

              <?php
              $user_q = $conn->prepare("SELECT profile_pic FROM user WHERE name=?");
              $user_q->bind_param("s", $c['user_name']);
              $user_q->execute();
              $u = $user_q->get_result()->fetch_assoc();

              $rcount_q = $conn->prepare("SELECT COUNT(*) as n FROM comments WHERE parent_id=?");
              $rcount_q->bind_param("i", $c['id']);
              $rcount_q->execute();
              $rcount = $rcount_q->get_result()->fetch_assoc()['n'];
              ?>

              <div class="c-item" style="animation-delay:<?= $i * 40 ?>ms">

                <div class="c-av">
                  <?php if (!empty($u['profile_pic'])): ?>
                    <img src="profiles/<?= htmlspecialchars($u['profile_pic']) ?>" alt="">
                  <?php else: ?>
                    <?= strtoupper(substr($c['user_name'], 0, 1)) ?>
                  <?php endif; ?>
                </div>

                <div class="c-bd">
                  <div class="c-bubble">
                    <span class="c-name"><?= htmlspecialchars($c['user_name']) ?></span>
                    <span class="c-text"><?= htmlspecialchars($c['comment']) ?></span>
                  </div>

                  <div class="c-foot">
                    <span class="c-time">
                      <?= !empty($c['created_at']) ? date("M j", strtotime($c['created_at'])) : "Recently" ?>
                    </span>
                    <button class="c-action" onclick="showReplyBox(<?= $c['id'] ?>)">Reply</button>
                    <?php if ($canDelete($c['user_name'])): ?>
                      <form method="POST" action="delete_comment.php" class="c-del-form" onsubmit="return askDelete(event, this)">
                        <input type="hidden" name="comment_id" value="<?= (int)$c['id'] ?>">
                        <input type="hidden" name="csrf" value="<?= $csrf ?>">
                        <button type="submit" class="c-delete">Delete</button>
                      </form>
                    <?php endif; ?>
                    <div class="c-like-wrap">
                      <button class="c-like-btn" id="like-btn-<?= $c['id'] ?>"
                              onclick="likeComment(<?= $c['id'] ?>)" title="Like">❤️</button>
                      <span class="c-like-count" id="like-count-<?= $c['id'] ?>"></span>
                    </div>
                  </div>

                  <!-- Reply input -->
                  <div class="reply-box" id="reply-box-<?= $c['id'] ?>">
                    <form onsubmit="submitComment(event, this, <?= $id ?>)">
                      <input type="hidden" name="post_id" value="<?= $id ?>">
                      <input type="hidden" name="parent_id" value="<?= $c['id'] ?>">
                      <input type="text" name="comment"
                             placeholder="Reply to <?= htmlspecialchars($c['user_name']) ?>…"
                             autocomplete="off">
                      <button type="submit">Post</button>
                      <button type="button" class="reply-close" onclick="closeAllForms()" title="Close">✕</button>
                    </form>
                  </div>

                  <!-- Replies toggle -->
                  <?php if ($rcount > 0): ?>
                  <div class="replies-wrap">
                    <button class="view-replies-btn"
                            onclick="toggleReplies(<?= $c['id'] ?>, this)"
                            id="replies-toggle-<?= $c['id'] ?>">
                      View <?= $rcount ?> repl<?= $rcount === 1 ? 'y' : 'ies' ?>
                    </button>
                    <div class="replies-list" id="replies-list-<?= $c['id'] ?>">
                      <?php
                      $reply_q = $conn->prepare("SELECT * FROM comments WHERE parent_id=? ORDER BY id ASC");
                      $reply_q->bind_param("i", $c['id']);
                      $reply_q->execute();
                      $replies = $reply_q->get_result();
                      ?>
                      <?php while ($r = $replies->fetch_assoc()): ?>
                        <?php
                        $user_q2 = $conn->prepare("SELECT profile_pic FROM user WHERE name=?");
                        $user_q2->bind_param("s", $r['user_name']);
                        $user_q2->execute();
                        $u2 = $user_q2->get_result()->fetch_assoc();
                        ?>
                        <div class="reply-item">
                          <div class="reply-av">
                            <?php if (!empty($u2['profile_pic'])): ?>
                              <img src="profiles/<?= htmlspecialchars($u2['profile_pic']) ?>" alt="">
                            <?php else: ?>
                              <?= strtoupper(substr($r['user_name'], 0, 1)) ?>
                            <?php endif; ?>
                          </div>
                          <div>
                            <div class="reply-bubble">
                              <span class="reply-name"><?= htmlspecialchars($r['user_name']) ?></span>
                              <span class="reply-text"><?= htmlspecialchars($r['comment']) ?></span>
                            </div>
                            <?php if ($canDelete($r['user_name'])): ?>
                      <form method="POST" action="delete_comment.php" class="c-del-form" onsubmit="return askDelete(event, this)">
                        <input type="hidden" name="comment_id" value="<?= (int)$r['id'] ?>">
                        <input type="hidden" name="csrf" value="<?= $csrf ?>">
                        <button type="submit" class="c-delete">Delete</button>
                      </form>
                            <?php endif; ?>
                          </div>
                        </div>
                      <?php endwhile; ?>
                    </div>
                  </div>
                  <?php endif; ?>

                </div>
              </div>

            <?php endif; ?>
          <?php endforeach; ?>

        <?php else: ?>
          <div class="no-c">
            <div class="no-c-icon">🌿</div>
            <div class="no-c-title">No comments yet</div>
            <p>Be the first to share your thoughts.</p>
          </div>
        <?php endif; ?>
      </div>

    </div><!-- /panel-scroll -->

    <!-- Reactions bar -->
    <div class="reactions-bar">
      <div class="reaction-btns">
        <button class="r-btn" id="r-heart" data-type="❤️" onclick="reactPost('❤️', this)" title="Love">❤️</button>
        <button class="r-btn" data-type="🌿" onclick="reactPost('🌿', this)" title="Nature">🌿</button>
        <button class="r-btn" data-type="🏕️" onclick="reactPost('🏕️', this)" title="Camp">🏕️</button>
        <button class="r-btn" data-type="😍" onclick="reactPost('😍', this)" title="Amazing">😍</button>

        <button class="r-share" title="Share"
                onclick="navigator.share ? navigator.share({title:'<?= addslashes(htmlspecialchars($post['title'])) ?>',url:window.location.href}) : copyLink()">
          <svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/>
          </svg>
        </button>

        <button class="r-bookmark" id="bookmark-btn" title="Save"
                onclick="this.classList.toggle('saved')">
          <svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M19 21l-7-5-7 5V5a2 2 0 012-2h10a2 2 0 012 2z"/>
          </svg>
        </button>
      </div>

      <div class="stats-row">
        <?php if ($total_reactions > 0): ?>
          <span class="stats-count"><?= $total_reactions ?> reaction<?= $total_reactions !== 1 ? 's' : '' ?></span>
          <span class="stats-reacts">
            <?php foreach ($reacts as $r): ?>
              <?= $r['reaction_type'] ?> <?= $r['total'] ?>&nbsp;
            <?php endforeach; ?>
          </span>
        <?php else: ?>
          <span class="stats-count">Be the first to react</span>
        <?php endif; ?>
      </div>
      <div class="date-line"><?= strtoupper(date("F j, Y", strtotime($post['uploaded_at']))) ?></div>
    </div>

    <!-- Comment input -->
    <?php if (isset($_SESSION['user'])): ?>
      <?php
      $sessuser_q = $conn->prepare("SELECT profile_pic FROM user WHERE name=?");
      $sessuser_q->bind_param("s", $_SESSION['user']);
      $sessuser_q->execute();
      $sessuser = $sessuser_q->get_result()->fetch_assoc();
      ?>
      <div class="comment-bar">
        <div class="cb-av">
          <?php if (!empty($sessuser['profile_pic'])): ?>
            <img src="profiles/<?= htmlspecialchars($sessuser['profile_pic']) ?>" alt="">
          <?php else: ?>
            <?= strtoupper(substr($_SESSION['user'], 0, 1)) ?>
          <?php endif; ?>
        </div>
        <form id="main-comment-form" onsubmit="submitComment(event, this, <?= $id ?>)">
          <input type="hidden" name="post_id" value="<?= isset($_GET['id']) ? (int)$_GET['id'] : 0 ?>">
          <div class="comment-input-wrap">
            <button class="cb-emoji" type="button" title="Emoji">🙂</button>
            <input type="text" name="comment" id="comment-input"
                   placeholder="Add a comment…" autocomplete="off"
                   oninput="togglePostBtn(this)">
          </div>
          <button type="submit" id="cb-post" class="cb-submit">Post</button>
        </form>
      </div>
    <?php else: ?>
      <div class="login-bar">
        <p><a href="index.php#login" target="_top">Log in</a> to like or comment.</p>
      </div>
    <?php endif; ?>

  </div><!-- /panel-content -->
</div><!-- /modal -->

<!-- Delete confirmation dialog -->
<div class="dlg-backdrop" id="del-dialog" role="alertdialog" aria-modal="true" aria-labelledby="del-title" aria-describedby="del-text" hidden>
  <div class="dlg">
    <div class="dlg-icon">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18"/><path d="M8 6V4a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1v2"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6M14 11v6"/></svg>
    </div>
    <h3 id="del-title">Delete this comment?</h3>
    <p class="dlg-text" id="del-text">This can't be undone.</p>
    <blockquote class="dlg-quote" id="del-quote"></blockquote>
    <p class="dlg-warn" id="del-warn" hidden></p>
    <div class="dlg-actions">
      <button type="button" class="dlg-btn ghost" id="del-cancel">Keep it</button>
      <button type="button" class="dlg-btn danger" id="del-confirm">Delete</button>
    </div>
  </div>
</div>
<div class="toast" id="toast" role="status"></div>



<script>
  // ── CLOSE ALL + GO BACK ──
function closeAndGoBack() {
  // 🔴 Close ALL reply boxes
  document.querySelectorAll('.reply-box').forEach(b => {
    b.classList.remove('open');
    const input = b.querySelector('input');
    if (input) input.value = '';
  });

  // 🔴 Clear main comment input
  const ci = document.getElementById('comment-input');
  if (ci) {
    ci.value = '';
    togglePostBtn(ci);
  }

  // 🔴 Reset reaction UI (optional but clean)
  document.querySelectorAll('.r-btn').forEach(b => b.classList.remove('active'));

  // 🔴 Remove any floating elements (like heart animation)
  document.querySelectorAll('.heart-burst').forEach(h => h.remove());

  // 🔴 Small delay to ensure UI updates BEFORE leaving
  setTimeout(() => {
    // If inside iframe on index.php, tell parent to close overlay
    if (window.self !== window.top) {
      window.parent.postMessage('closePostModal', '*');
    } else {
      history.back();
    }
  }, 50);
}

  // ── TOGGLE POST BUTTON ──
  function togglePostBtn(input) {
    const btn = document.getElementById('cb-post');
    if (btn) btn.classList.toggle('active', input.value.trim().length > 0);
  }

  // ── SHOW/HIDE REPLY BOX ──
function showReplyBox(id) {
  // 🔴 FORCE close ALL (even hidden ones)
  document.querySelectorAll('.reply-box').forEach(b => {
    b.classList.remove('open');
    const input = b.querySelector('input');
    if (input) input.value = '';
  });

  // 🔴 Open selected one
  const box = document.getElementById('reply-box-' + id);
  box.classList.add('open');

  setTimeout(() => box.querySelector('input').focus(), 50);
}

  // ── CLOSE ALL OPEN FORMS ──
function closeAllForms() {
  document.querySelectorAll('.reply-box').forEach(b => {
    b.classList.remove('open');
    const input = b.querySelector('input[name="comment"]');
    if (input) input.value = '';
  });
  const ci = document.getElementById('comment-input');
  if (ci) { ci.value = ''; togglePostBtn(ci); }
}

  // ── CLOSE A SINGLE REPLY BOX (kept for compat) ──
function closeReplyBox(id) {
  closeAllForms();
}

  // ── AJAX COMMENT / REPLY SUBMIT ──
function submitComment(e, form, postId) {
  e.preventDefault();
  const input = form.querySelector('input[name="comment"]');
  const comment = input ? input.value.trim() : '';
  if (!comment) return;

  const parentId = form.querySelector('input[name="parent_id"]')
    ? form.querySelector('input[name="parent_id"]').value
    : '';

  const body = new URLSearchParams({
    post_id: postId,
    comment: comment,
    ...(parentId !== '' ? { parent_id: parentId } : {})
  });

  fetch('comment.php?id=' + postId, {
    method: 'POST',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
    body: body.toString()
  }).then(() => {
    // Close all forms and reload comments section only
    closeAllForms();
    location.reload();
  }).catch(() => location.reload());
}

  // ── TOGGLE REPLIES ──
  function toggleReplies(id, btn) {
    const list = document.getElementById('replies-list-' + id);
    const isOpen = list.classList.contains('open');
    list.classList.toggle('open');
    const n = list.querySelectorAll('.reply-item').length;
    const word = n === 1 ? 'reply' : 'replies';
    btn.textContent = isOpen
      ? 'View ' + n + ' ' + word
      : 'Hide ' + word;
  }

  // ── LIKE COMMENT ──
  function likeComment(id) {
    fetch("like_comment.php", {
      method: "POST",
      headers: { "Content-Type": "application/x-www-form-urlencoded" },
      body: "comment_id=" + id
    })
    .then(r => r.text())
    .then(data => {
      if (data === "login_required") { alert("Please login first!"); return; }
      const btn = document.getElementById('like-btn-' + id);
      btn.classList.toggle('liked');
      btn.style.animation = 'none';
      void btn.offsetWidth;
      btn.style.animation = '';
      loadLikes(id);
    });
  }

  function loadLikes(id) {
    fetch("get_comment_likes.php?comment_id=" + id)
    .then(r => r.text())
    .then(count => {
      const el = document.getElementById('like-count-' + id);
      const n = parseInt(count) || 0;
      el.textContent = n > 0 ? n : '';
      el.classList.toggle('has-likes', n > 0);
    });
  }

  // ── REACT TO POST ──
  let baseReactions = <?= json_encode(
    empty($reacts)
      ? new stdClass()
      : array_combine(array_column($reacts, 'reaction_type'), array_column($reacts, 'total'))
  ) ?>;

  let myReaction = <?= json_encode($my_reaction) ?>;
  let reacting   = false;

  // Mark active button on page load using data-type attribute
  if (myReaction) {
    document.querySelectorAll('.r-btn').forEach(b => {
      if (b.dataset.type === myReaction) b.classList.add('active');
    });
  }

  function reactPost(type, btn) {
    if (reacting) return;
    reacting = true;

    const prev = myReaction;

    // Clear all active states
    document.querySelectorAll('.r-btn').forEach(b => b.classList.remove('active'));

    if (prev === type) {
      // Toggle OFF — same emoji clicked again
      myReaction = null;
    } else {
      // Switch to new reaction (even if already had one — allow switching)
      myReaction = type;
      btn.classList.add('active');
      btn.style.animation = 'none';
      void btn.offsetWidth;
      btn.style.animation = 'reactPop 0.35s var(--ease-back)';
    }

    updateReactStats(prev, myReaction);

    fetch("react.php", {
      method: "POST",
      headers: { "Content-Type": "application/x-www-form-urlencoded" },
      body: "post_id=<?= $post['id'] ?>&type=" + encodeURIComponent(myReaction || '')
    })
    .then(r => r.text())
    .then(data => {
      if (data === "success" || data === "removed" || data === "switched") {
        // Confirmed — sync base counts
        if (!baseReactions) baseReactions = {};
        if (prev) baseReactions[prev] = Math.max(0, (parseInt(baseReactions[prev]) || 0) - 1);
        if (data === "success" || data === "switched") baseReactions[type] = (parseInt(baseReactions[type]) || 0) + 1;
      } else {
        // Revert on error
        myReaction = prev;
        document.querySelectorAll('.r-btn').forEach(b => b.classList.remove('active'));
        if (prev) {
          const prevBtn = [...document.querySelectorAll('.r-btn')].find(b => b.dataset.type === prev);
          if (prevBtn) prevBtn.classList.add('active');
        }
        updateReactStats(myReaction, prev);
        if (data === "login_required") alert("Please login to react!");
      }
    })
    .catch(() => {
      myReaction = prev;
      updateReactStats(myReaction, prev);
    })
    .finally(() => { reacting = false; });
  }

  function updateReactStats(removed, added) {
    const totals = {};
    if (baseReactions && typeof baseReactions === 'object') {
      Object.entries(baseReactions).forEach(([k, v]) => { totals[k] = parseInt(v) || 0; });
    }
    if (removed) totals[removed] = Math.max(0, (totals[removed] || 0) - 1);
    if (added)   totals[added]   = (totals[added] || 0) + 1;

    const total = Object.values(totals).reduce((a, b) => a + b, 0);
    const countEl = document.querySelector('.stats-count');
    const reactEl = document.querySelector('.stats-reacts');

    if (countEl) countEl.textContent = total > 0
      ? total + ' reaction' + (total !== 1 ? 's' : '')
      : 'Be the first to react';
    if (reactEl) reactEl.textContent = Object.entries(totals)
      .filter(([, v]) => v > 0)
      .map(([k, v]) => k + ' ' + v).join('  ');
  }

  // ── DOUBLE TAP LIKE (desktop dblclick + mobile) ──
  let lastTap = 0;
  document.getElementById('media-panel').addEventListener('touchend', function(e) {
    const now = Date.now();
    if (now - lastTap < 350) doubleTapLike();
    lastTap = now;
  });

  function doubleTapLike() {
    const heart = document.createElement('div');
    heart.className = 'heart-burst';
    heart.textContent = '❤️';
    document.getElementById('media-panel').appendChild(heart);
    setTimeout(() => heart.remove(), 700);
    const heartBtn = document.getElementById('r-heart');
    if (heartBtn) reactPost('❤️', heartBtn);
  }

  // ── COPY LINK FALLBACK ──
  function copyLink() {
    navigator.clipboard.writeText(window.location.href)
      .then(() => alert('Link copied!'))
      .catch(() => {});
  }

  // ── ESC closes all open forms, then goes back ──
  document.addEventListener('keydown', e => {
  if (e.key === 'Escape') {

    const replyOpen = document.querySelector('.reply-box.open');
    const commentInput = document.getElementById('comment-input');
    const isTyping = commentInput && commentInput.value.trim() !== '';

    if (replyOpen || isTyping) {
      closeAllForms();
    } else {
      // 🔴 Nothing open → exit page
      closeAndGoBack();
    }
  }
});

  // ── DELETE COMMENT: styled confirmation + live removal ──
  let pendingDelete = null;

  function toast(msg, isError) {
    const t = document.getElementById('toast');
    t.textContent = msg;
    t.classList.toggle('error', !!isError);
    t.classList.add('show');
    clearTimeout(t._h);
    t._h = setTimeout(() => t.classList.remove('show'), 2400);
  }

  function askDelete(e, form) {
    e.preventDefault();
    const item = form.closest('.reply-item') || form.closest('.c-item');
    const isReply = item.classList.contains('reply-item');
    const name = item.querySelector(isReply ? '.reply-name' : '.c-name');
    const text = item.querySelector(isReply ? '.reply-text' : '.c-text');
    const nReplies = isReply ? 0 : item.querySelectorAll('.reply-item').length;

    pendingDelete = { form, item, isReply };

    document.getElementById('del-title').textContent = isReply ? 'Delete this reply?' : 'Delete this comment?';
    const q = document.getElementById('del-quote');
    q.innerHTML = '';
    const b = document.createElement('b');
    b.textContent = name ? name.textContent : '';
    q.appendChild(b);
    q.appendChild(document.createTextNode(text ? text.textContent : ''));

    const warn = document.getElementById('del-warn');
    warn.hidden = nReplies === 0;
    if (nReplies) warn.textContent = nReplies + (nReplies === 1 ? ' reply' : ' replies') + ' will be deleted too.';

    const btn = document.getElementById('del-confirm');
    btn.disabled = false; btn.textContent = 'Delete';
    document.getElementById('del-dialog').hidden = false;
    btn.focus();
    return false;
  }

  function closeDeleteDialog() {
    document.getElementById('del-dialog').hidden = true;
    pendingDelete = null;
  }

  function removeWithAnimation(el, done) {
    el.style.height = el.offsetHeight + 'px';
    void el.offsetHeight;
    el.classList.add('removing');
    setTimeout(() => { el.remove(); if (done) done(); }, 340);
  }

  function updateCommentCount(remaining) {
    let bar = document.querySelector('.comments-count-bar');
    const list = document.querySelector('.comments-list');
    if (remaining > 0) {
      const label = remaining + ' comment' + (remaining !== 1 ? 's' : '');
      if (bar) bar.textContent = label;
      return;
    }
    if (bar) bar.remove();
    if (list && !list.querySelector('.no-c')) {
      list.innerHTML = '<div class="no-c"><div class="no-c-icon">🌿</div>' +
        '<div class="no-c-title">No comments yet</div><p>Be the first to share your thoughts.</p></div>';
    }
  }

  function afterReplyRemoved(wrap) {
    if (!wrap) return;
    const list = wrap.querySelector('.replies-list');
    const n = list.querySelectorAll('.reply-item').length;
    if (n === 0) { wrap.remove(); return; }
    if (!list.classList.contains('open')) {
      wrap.querySelector('.view-replies-btn').textContent = 'View ' + n + (n === 1 ? ' reply' : ' replies');
    }
  }

  document.getElementById('del-cancel').addEventListener('click', closeDeleteDialog);
  document.getElementById('del-dialog').addEventListener('click', e => {
    if (e.target.id === 'del-dialog') closeDeleteDialog();
  });

  // Esc closes just the dialog (and doesn't close the whole story)
  document.addEventListener('keydown', e => {
    if (e.key === 'Escape' && !document.getElementById('del-dialog').hidden) {
      e.stopImmediatePropagation();
      closeDeleteDialog();
    }
  }, true);

  document.getElementById('del-confirm').addEventListener('click', function () {
    if (!pendingDelete) return;
    const { form, item, isReply } = pendingDelete;
    const btn = this;
    btn.disabled = true; btn.textContent = 'Deleting…';

    fetch(form.action, {
      method: 'POST',
      headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
      body: new URLSearchParams(new FormData(form))
    })
    .then(r => r.json().catch(() => ({ ok: false, error: 'Unexpected response.' })))
    .then(data => {
      if (!data.ok) throw new Error(data.error || 'Could not delete.');
      const wrap = isReply ? item.closest('.replies-wrap') : null;
      closeDeleteDialog();
      removeWithAnimation(item, () => {
        if (isReply) afterReplyRemoved(wrap);
        updateCommentCount(data.remaining);
      });
      toast(isReply ? 'Reply deleted' : 'Comment deleted');
    })
    .catch(err => {
      closeDeleteDialog();
      toast(err.message || 'Could not delete.', true);
    });
  });

  // ── INIT ──
  document.addEventListener("DOMContentLoaded", function () {
    <?php foreach ($comments_all as $c): ?>
      <?php if ($c['parent_id'] == NULL): ?>
        loadLikes(<?= $c['id'] ?>);
      <?php endif; ?>
    <?php endforeach; ?>

    const sa = document.getElementById('scroll-area');
    if (sa) sa.scrollTop = sa.scrollHeight;
  });
</script>

</body>
</html>