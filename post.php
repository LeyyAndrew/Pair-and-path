<?php
session_start();
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");
include "config.php";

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
  <title><?= htmlspecialchars($post['title']) ?> — WanderCamp</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@0,9..144,300;0,9..144,600;1,9..144,400&family=Geist:wght@300;400;500;600&display=swap" rel="stylesheet">

  <style>
    *, *::before, *::after { margin: 0; padding: 0; box-sizing: border-box; }
    html, body { width: 100%; height: 100%; overflow: hidden; }

    :root {
      --forest:   #0f1f13;
      --pine:     #1c3622;
      --moss:     #2e5538;
      --sage:     #5a8a68;
      --mist:     #a8c8b0;
      --cream:    #faf8f4;
      --sand:     #e8e0d0;
      --amber:    #c8873a;
      --gold:     #d4a843;
      --ember:    #e05545;
      --ink:      #141210;
      --charcoal: #38352f;
      --stone:    #7a756c;
      --fog:      #b0ab9f;
      --white:    #ffffff;
      --panel-bg: rgba(255,255,255,0.12);
      --border:   rgba(0,0,0,0.07);
      --ease:     cubic-bezier(0.16, 1, 0.3, 1);
      --ease-back: cubic-bezier(0.34, 1.56, 0.64, 1);
    }

    body {
      font-family: 'Geist', system-ui, sans-serif;
      background: transparent;
      display: flex;
      align-items: center;
      justify-content: center;
    }

    /* ── BLURRED BG — hidden when inside iframe ── */
    .page-bg {
      position: fixed; inset: 0;
      background: url('uploads/<?= htmlspecialchars($file) ?>') center/cover no-repeat;
      filter: blur(40px) brightness(0.25) saturate(0.6);
      transform: scale(1.15);
      z-index: 0;
    }

    /* ── SCRIM ── */
    .page-scrim {
      position: fixed; inset: 0;
      background: rgba(0,0,0,0.55);
      z-index: 1;
      cursor: pointer;
    }

    /* ── CLOSE BUTTON ── */
    .btn-close {
      position: fixed; top: 1rem; right: 1.2rem;
      z-index: 100;
      width: 38px; height: 38px;
      border-radius: 50%;
      background: rgba(255,255,255,0.08);
      border: 1px solid rgba(255,255,255,0.12);
      backdrop-filter: blur(16px);
      color: rgba(255,255,255,0.7);
      font-size: 15px;
      display: flex; align-items: center; justify-content: center;
      cursor: pointer; text-decoration: none;
      transition: all 0.2s var(--ease);
    }
    .btn-close:hover {
      background: rgba(255,255,255,0.18);
      color: #fff;
      transform: scale(1.1) rotate(90deg);
    }

    /* ── MODAL SHELL ── */
    .modal {
      position: relative; z-index: 10;
      display: flex;
      width: min(96vw, 1060px);
      height: min(92vh, 680px);
      border-radius: 20px;
      overflow: hidden;
      box-shadow:
        0 0 0 1px rgba(255,255,255,0.13),
        0 32px 80px rgba(0,0,0,0.65),
        0 8px 32px rgba(0,0,0,0.3),
        inset 0 0 0 1px rgba(255,255,255,0.07);
      animation: modalPop 0.42s var(--ease) both;
      backdrop-filter: blur(0px);
    }
    @keyframes modalPop {
      from { opacity: 0; transform: scale(0.88) translateY(28px); }
      to   { opacity: 1; transform: scale(1) translateY(0); }
    }

    /* ── LEFT: MEDIA PANEL ── */
    .panel-media {
      flex: 1.2;
      background: #000;
      position: relative;
      overflow: hidden;
      display: flex; align-items: center; justify-content: center;
      min-width: 0;
      cursor: pointer;
    }
    .panel-media img,
    .panel-media video {
      width: 100%; height: 100%;
      object-fit: cover;
      display: block;
      pointer-events: none;
    }
    .panel-media::after {
      content: '';
      position: absolute; inset: 0;
      background:
        linear-gradient(to top, rgba(0,0,0,0.38) 0%, transparent 40%),
        radial-gradient(ellipse at 70% 30%, transparent 50%, rgba(0,0,0,0.22) 100%);
      pointer-events: none;
    }

    /* Double-tap heart */
    .heart-burst {
      position: absolute; top: 50%; left: 50%;
      transform: translate(-50%, -50%) scale(0);
      font-size: 88px;
      pointer-events: none;
      z-index: 5;
      filter: drop-shadow(0 4px 16px rgba(224,85,69,0.5));
      animation: heartBurst 0.68s var(--ease-back) forwards;
    }
    @keyframes heartBurst {
      0%   { transform: translate(-50%, -50%) scale(0); opacity: 1; }
      55%  { transform: translate(-50%, -50%) scale(1.2); opacity: 1; }
      100% { transform: translate(-50%, -50%) scale(1); opacity: 0; }
    }

    .media-author-tag {
      position: absolute; bottom: 1.1rem; left: 1.2rem;
      z-index: 3;
      display: flex; align-items: center; gap: 8px;
      background: rgba(0,0,0,0.42);
      backdrop-filter: blur(14px);
      border: 1px solid rgba(255,255,255,0.1);
      border-radius: 999px;
      padding: 5px 12px 5px 5px;
    }
    .media-author-av {
      width: 26px; height: 26px; border-radius: 50%;
      background: linear-gradient(135deg, var(--sage), var(--forest));
      display: flex; align-items: center; justify-content: center;
      font-size: 11px; font-weight: 600; color: #fff;
      overflow: hidden; flex-shrink: 0;
    }
    .media-author-av img { width: 100%; height: 100%; object-fit: cover; }
    .media-author-name {
      font-size: 12px; font-weight: 500; color: rgba(255,255,255,0.92);
    }

    .media-featured-badge {
      position: absolute; top: 1rem; left: 1rem; z-index: 3;
      background: var(--gold);
      color: var(--forest);
      font-size: 9px; font-weight: 700; letter-spacing: 0.18em;
      text-transform: uppercase;
      padding: 4px 11px; border-radius: 999px;
    }

    /* ── RIGHT: CONTENT PANEL ── */
    .panel-content {
      width: 360px;
      flex-shrink: 0;
      background: rgba(10, 20, 12, 0.45);
      backdrop-filter: blur(40px) saturate(1.6) brightness(1.1);
      -webkit-backdrop-filter: blur(40px) saturate(1.6) brightness(1.1);
      display: flex; flex-direction: column;
      overflow: hidden;
      border-left: 1px solid rgba(255,255,255,0.10);
      position: relative;
    }
    /* subtle noise texture overlay for glass feel */
    .panel-content::before {
      content: '';
      position: absolute; inset: 0;
      background: 
        linear-gradient(135deg, rgba(255,255,255,0.04) 0%, transparent 60%),
        linear-gradient(to bottom, rgba(255,255,255,0.03) 0%, rgba(0,0,0,0.1) 100%);
      pointer-events: none;
      z-index: 0;
    }
    .panel-content > * { position: relative; z-index: 1; }
    /* Glass-mode text overrides */
    .panel-content .header-handle,
    .panel-content .c-name,
    .panel-content .reply-name,
    .panel-content .post-desc-handle,
    .panel-content .no-c-title,
    .panel-content .stats-count { color: rgba(255,255,255,0.97); }
    .panel-content .header-sub,
    .panel-content .c-time,
    .panel-content .post-desc-date,
    .panel-content .date-line,
    .panel-content .stats-reacts,
    .panel-content .comments-count-bar { color: rgba(255,255,255,0.50); }
    .panel-content .c-text,
    .panel-content .reply-text,
    .panel-content .post-desc-text { color: rgba(255,255,255,0.85); }
    .panel-content .post-title-chip { color: rgba(200,235,210,0.97); }
    .panel-content .panel-header,
    .panel-content .post-desc-block,
    .panel-content .comments-count-bar,
    .panel-content .reactions-bar,
    .panel-content .comment-bar,
    .panel-content .login-bar { border-color: rgba(255,255,255,0.08); }
    .panel-content .c-bubble {
      background: rgba(255,255,255,0.10);
      border: 1px solid rgba(255,255,255,0.10);
    }
    .panel-content .reply-bubble { background: rgba(255,255,255,0.08); }
    .panel-content .comment-input-wrap {
      background: rgba(255,255,255,0.09);
      border-color: rgba(255,255,255,0.08);
    }
    .panel-content .comment-input-wrap:focus-within {
      background: rgba(255,255,255,0.15);
      border-color: rgba(255,255,255,0.20);
    }
    .panel-content .comment-bar input,
    .panel-content .reply-box input { color: rgba(255,255,255,0.92); }
    .panel-content .comment-bar input::placeholder,
    .panel-content .reply-box input::placeholder { color: rgba(255,255,255,0.32); }
    .panel-content .reply-box {
      background: rgba(255,255,255,0.07);
      border-color: rgba(255,255,255,0.12);
    }
    .panel-content .header-more { color: rgba(255,255,255,0.45); }
    .panel-content .header-more:hover { background: rgba(255,255,255,0.08); color: rgba(255,255,255,0.9); }
    .panel-content .c-action { color: rgba(255,255,255,0.50); }
    .panel-content .c-action:hover { color: rgba(255,255,255,0.92); }
    .panel-content .c-like-count { color: rgba(255,255,255,0.40); }
    .panel-content .no-c { color: rgba(255,255,255,0.35); }
    .panel-content .r-share,
    .panel-content .r-bookmark { color: rgba(255,255,255,0.75); }
    .panel-content .r-bookmark.saved svg { fill: rgba(255,255,255,0.9); }
    .panel-content .r-btn:hover { background: rgba(255,255,255,0.08); }
    .panel-content .login-bar p { color: rgba(255,255,255,0.50); }
    .panel-content .login-bar a { color: rgba(255,255,255,0.92); }
    .panel-content .view-replies-btn { color: rgba(255,255,255,0.45); }
    .panel-content .view-replies-btn::before { background: rgba(255,255,255,0.20); }
    .panel-content .view-replies-btn:hover { color: rgba(255,255,255,0.92); }
    /* scrollbar for glass panel */
    .panel-content .panel-scroll::-webkit-scrollbar-thumb { background: rgba(255,255,255,0.15); }

    /* ── PANEL HEADER ── */
    .panel-header {
      display: flex; align-items: center; gap: 10px;
      padding: 13px 16px;
      border-bottom: 1px solid var(--border);
      flex-shrink: 0;
    }
    .avatar-ring {
      width: 40px; height: 40px; border-radius: 50%;
      padding: 2.5px;
      background: linear-gradient(135deg, #f9a825, #e05545, #9c27b0);
      flex-shrink: 0;
    }
    .avatar-inner {
      width: 100%; height: 100%;
      border-radius: 50%;
      background: linear-gradient(135deg, var(--moss), var(--forest));
      display: flex; align-items: center; justify-content: center;
      font-family: 'Fraunces', serif;
      font-size: 15px; font-weight: 600; color: #fff;
      border: 2.5px solid rgba(255,255,255,0.5);
      overflow: hidden;
    }
    .avatar-inner img { width: 100%; height: 100%; object-fit: cover; }
    .header-info { flex: 1; min-width: 0; }
    .header-handle {
      font-size: 13.5px; font-weight: 600; color: var(--ink);
      overflow: hidden; text-overflow: ellipsis; white-space: nowrap;
    }
    .header-sub {
      font-size: 11px; color: var(--fog); margin-top: 1px;
      overflow: hidden; text-overflow: ellipsis; white-space: nowrap;
    }
    .header-more {
      font-size: 18px; color: var(--stone); background: none; border: none;
      cursor: pointer; padding: 4px 8px; border-radius: 6px;
      line-height: 1; letter-spacing: 1px;
      transition: background 0.15s;
    }
    .header-more:hover { background: var(--cream); }

    /* ── SCROLLABLE AREA ── */
    .panel-scroll {
      flex: 1; overflow-y: auto; overscroll-behavior: contain;
    }
    .panel-scroll::-webkit-scrollbar { width: 3px; }
    .panel-scroll::-webkit-scrollbar-track { background: transparent; }
    .panel-scroll::-webkit-scrollbar-thumb {
      background: var(--sand); border-radius: 2px;
    }

    /* ── POST DESCRIPTION ── */
    .post-desc-block {
      padding: 14px 16px 12px;
      border-bottom: 1px solid var(--border);
    }
    .post-desc-inner { display: flex; gap: 10px; }
    .post-desc-av {
      width: 32px; height: 32px; border-radius: 50%; flex-shrink: 0;
      background: linear-gradient(135deg, var(--moss), var(--forest));
      display: flex; align-items: center; justify-content: center;
      font-family: 'Fraunces', serif; font-size: 13px; color: #fff; font-weight: 600;
      overflow: hidden;
    }
    .post-desc-av img { width: 100%; height: 100%; object-fit: cover; }
    .post-desc-body { flex: 1; min-width: 0; }
    .post-title-chip {
      display: block;
      font-family: 'Fraunces', serif; font-style: italic;
      font-size: 14.5px; font-weight: 300; color: var(--pine);
      margin-bottom: 3px; line-height: 1.4;
    }
    .post-desc-handle { font-size: 13px; font-weight: 600; color: var(--ink); }
    .post-desc-text {
      font-size: 13px; color: var(--charcoal); line-height: 1.6;
      margin-top: 3px;
    }
    .post-desc-date {
      font-size: 10.5px; color: var(--fog);
      text-transform: uppercase; letter-spacing: 0.07em;
      margin-top: 7px;
    }
    .post-tags {
      display: flex; flex-wrap: wrap; gap: 3px; margin-top: 7px;
    }
    .post-tag {
      font-size: 12px; color: #0095f6;
      cursor: pointer; transition: opacity 0.15s;
    }
    .post-tag:hover { opacity: 0.65; }

    /* ── COMMENTS COUNT ── */
    .comments-count-bar {
      padding: 9px 16px 6px;
      font-size: 12px; font-weight: 600; color: var(--stone);
      border-bottom: 1px solid var(--border);
    }

    /* ── COMMENTS LIST ── */
    .comments-list { padding: 6px 16px 10px; }

    .c-item {
      display: flex; gap: 10px;
      padding: 7px 0;
      animation: cSlideIn 0.28s var(--ease) both;
    }
    @keyframes cSlideIn {
      from { opacity: 0; transform: translateY(5px); }
      to   { opacity: 1; transform: translateY(0); }
    }

    .c-av {
      width: 32px; height: 32px; border-radius: 50%; flex-shrink: 0;
      background: linear-gradient(135deg, var(--sage), var(--pine));
      display: flex; align-items: center; justify-content: center;
      font-family: 'Fraunces', serif; font-size: 12px; font-weight: 600;
      color: #fff; margin-top: 1px; overflow: hidden;
    }
    .c-av img { width: 100%; height: 100%; object-fit: cover; }

    .c-bd { flex: 1; min-width: 0; }

    .c-bubble {
      background: #f4f4f4;
      border-radius: 18px;
      padding: 8px 13px;
      display: inline-block;
      max-width: 100%;
    }
    .c-name {
      font-size: 12.5px; font-weight: 600; color: var(--ink);
      display: block; margin-bottom: 2px;
    }
    .c-text {
      font-size: 13px; color: var(--charcoal); line-height: 1.5;
      word-break: break-word;
    }

    .c-foot {
      display: flex; align-items: center; gap: 10px;
      padding: 5px 4px 0;
    }
    .c-time { font-size: 11px; color: var(--fog); }
    .c-action {
      font-size: 11.5px; font-weight: 600; color: var(--stone);
      background: none; border: none; cursor: pointer;
      font-family: 'Geist', sans-serif; padding: 0;
      transition: color 0.15s;
    }
    .c-action:hover { color: var(--ink); }

    .c-like-wrap {
      display: flex; align-items: center; gap: 4px; margin-left: auto;
    }
    .c-like-btn {
      background: none; border: none; cursor: pointer;
      font-size: 14px; line-height: 1; padding: 2px;
      transition: transform 0.22s var(--ease-back);
      display: flex; align-items: center; filter: grayscale(0.4);
    }
    .c-like-btn:hover { transform: scale(1.25); filter: grayscale(0); }
    .c-like-btn.liked {
      filter: grayscale(0);
      animation: heartPop 0.35s var(--ease-back);
    }
    @keyframes heartPop {
      0%   { transform: scale(1); }
      50%  { transform: scale(1.55); }
      100% { transform: scale(1); }
    }
    .c-like-count {
      font-size: 11px; color: var(--fog); min-width: 8px;
      transition: color 0.2s;
    }
    .c-like-count.has-likes { color: var(--ember); font-weight: 600; }

    .c-delete {
      font-size: 11px; color: var(--ember); text-decoration: none;
      opacity: 0.5; transition: opacity 0.15s;
    }
    .c-delete:hover { opacity: 1; }

    /* ── REPLY BOX ── */
    .reply-box {
      display: none;
      margin-top: 7px;
      background: #f8f8f8;
      border: 1.5px solid var(--sand);
      border-radius: 14px;
      padding: 8px 12px;
    }
    .reply-box.open { display: block; animation: replySlide 0.2s var(--ease) both; }
    @keyframes replySlide {
      from { opacity: 0; transform: translateY(-4px); }
      to   { opacity: 1; transform: translateY(0); }
    }
    .reply-box form {
      display: flex; align-items: center; gap: 8px;
    }
    .reply-box input {
      flex: 1; font-family: 'Geist', sans-serif; font-size: 13px;
      color: var(--ink); background: transparent; border: none;
      outline: none; padding: 2px 0;
    }
    .reply-box input::placeholder { color: var(--fog); }
    .reply-box button[type="submit"] {
      font-size: 12px; font-weight: 600; color: #0095f6;
      background: none; border: none; cursor: pointer;
      font-family: 'Geist', sans-serif; padding: 4px 8px;
      border-radius: 6px; transition: background 0.15s; white-space: nowrap;
    }
    .reply-box button[type="submit"]:hover { background: #e8f4fd; }
    .reply-close {
      background: none; border: none; cursor: pointer;
      font-size: 15px; color: var(--fog); line-height: 1;
      padding: 2px 4px; border-radius: 4px;
      transition: color 0.15s;
      flex-shrink: 0;
    }
    .reply-close:hover { color: var(--ember); }

    /* ── REPLIES ── */
    .replies-wrap { margin-top: 5px; padding-left: 10px; }

    .view-replies-btn {
      background: none; border: none; cursor: pointer;
      font-size: 11.5px; font-weight: 600; color: var(--stone);
      font-family: 'Geist', sans-serif;
      display: flex; align-items: center; gap: 8px;
      padding: 4px 0; margin-top: 2px;
      transition: color 0.15s;
    }
    .view-replies-btn::before {
      content: '';
      display: inline-block;
      width: 22px; height: 1px;
      background: var(--fog);
      flex-shrink: 0;
    }
    .view-replies-btn:hover { color: var(--ink); }

    .replies-list {
      display: none;
      flex-direction: column; gap: 6px;
      margin-top: 7px;
    }
    .replies-list.open { display: flex; }

    .reply-item {
      display: flex; gap: 8px; align-items: flex-start;
      animation: cSlideIn 0.22s var(--ease) both;
    }

    .reply-av {
      width: 26px; height: 26px; border-radius: 50%; flex-shrink: 0;
      background: linear-gradient(135deg, var(--mist), var(--sage));
      display: flex; align-items: center; justify-content: center;
      font-family: 'Fraunces', serif; font-size: 10px; font-weight: 600;
      color: var(--forest); overflow: hidden;
    }
    .reply-av img { width: 100%; height: 100%; object-fit: cover; }

    .reply-bubble {
      background: #ededec;
      border-radius: 14px;
      padding: 7px 11px;
      display: inline-block;
    }
    .reply-name {
      font-size: 11.5px; font-weight: 600; color: var(--ink);
      display: block; margin-bottom: 1px;
    }
    .reply-text { font-size: 12.5px; color: var(--charcoal); line-height: 1.5; }

    /* ── NO COMMENTS ── */
    .no-c {
      text-align: center; padding: 2.5rem 1rem;
      color: var(--fog); font-size: 13px;
    }
    .no-c-icon { font-size: 2rem; margin-bottom: 8px; opacity: 0.35; }
    .no-c-title { font-size: 15px; font-weight: 600; color: var(--ink); margin-bottom: 5px; }

    /* ── REACTIONS BAR ── */
    .reactions-bar {
      padding: 10px 14px 8px;
      border-top: 1px solid var(--border);
      flex-shrink: 0;
    }

    .reaction-btns {
      display: flex; align-items: center; gap: 0;
      margin-bottom: 9px;
    }

    .r-btn {
      background: none; border: none;
      font-size: 22px; cursor: pointer;
      padding: 5px 7px; border-radius: 8px;
      transition: transform 0.25s var(--ease-back), background 0.15s;
      line-height: 1;
    }
    .r-btn:hover { transform: scale(1.35); background: rgba(0,0,0,0.04); }
    .r-btn.active { animation: reactPop 0.35s var(--ease-back); }
    @keyframes reactPop {
      0%   { transform: scale(1); }
      50%  { transform: scale(1.5); }
      100% { transform: scale(1); }
    }

    .r-share, .r-bookmark {
      background: none; border: none;
      cursor: pointer; padding: 6px;
      color: var(--charcoal); border-radius: 8px;
      transition: all 0.2s var(--ease-back);
      display: flex; align-items: center;
    }
    .r-share:hover { transform: scale(1.2); color: var(--ink); }
    .r-bookmark { margin-left: auto; }
    .r-bookmark:hover { transform: scale(1.2); }
    .r-bookmark.saved svg { fill: var(--ink); }

    .stats-row {
      display: flex; align-items: center; gap: 6px;
      margin-bottom: 2px;
    }
    .stats-count {
      font-size: 13px; font-weight: 600; color: var(--ink);
    }
    .stats-reacts {
      font-size: 12px; color: var(--stone);
    }
    .date-line {
      font-size: 10px; color: var(--fog);
      text-transform: uppercase; letter-spacing: 0.08em;
    }

    /* ── COMMENT INPUT BAR ── */
    .comment-bar {
      display: flex; align-items: center; gap: 9px;
      padding: 9px 14px 11px;
      border-top: 1px solid var(--border);
      flex-shrink: 0;
    }
    .cb-av {
      width: 28px; height: 28px; border-radius: 50%; flex-shrink: 0;
      background: linear-gradient(135deg, var(--moss), var(--forest));
      display: flex; align-items: center; justify-content: center;
      font-family: 'Fraunces', serif; font-size: 11px; color: #fff; font-weight: 600;
      overflow: hidden;
    }
    .cb-av img { width: 100%; height: 100%; object-fit: cover; }

    .comment-bar form {
      flex: 1; display: flex; align-items: center; gap: 7px;
    }
    .comment-input-wrap {
      flex: 1;
      background: #f3f3f3;
      border-radius: 22px;
      display: flex; align-items: center;
      padding: 7px 13px;
      gap: 6px;
      border: 1.5px solid transparent;
      transition: border-color 0.2s, background 0.2s;
    }
    .comment-input-wrap:focus-within {
      background: #fff;
      border-color: #e0dbd0;
    }
    .comment-bar input {
      flex: 1;
      font-family: 'Geist', sans-serif; font-size: 13px; color: var(--ink);
      background: transparent; border: none; outline: none;
    }
    .comment-bar input::placeholder { color: var(--fog); }
    .cb-emoji {
      font-size: 16px; background: none; border: none; cursor: pointer;
      padding: 0; opacity: 0.45; transition: opacity 0.15s, transform 0.15s;
      flex-shrink: 0;
    }
    .cb-emoji:hover { opacity: 1; transform: scale(1.2); }
    .cb-submit {
      font-family: 'Geist', sans-serif; font-size: 13px; font-weight: 600;
      color: #0095f6; background: none; border: none; cursor: pointer;
      padding: 4px 6px; border-radius: 6px;
      opacity: 0.4; pointer-events: none;
      transition: opacity 0.15s, background 0.15s;
      flex-shrink: 0;
    }
    .cb-submit.active { opacity: 1; pointer-events: auto; }
    .cb-submit.active:hover { background: #e8f4fd; }

    .login-bar {
      padding: 11px 14px 13px;
      border-top: 1px solid var(--border);
      text-align: center;
    }
    .login-bar p { font-size: 13px; color: var(--stone); }
    .login-bar a { color: var(--ink); font-weight: 600; text-decoration: none; }
    .login-bar a:hover { text-decoration: underline; }

    /* ── MOBILE ── */
    @media (max-width: 700px) {
      html, body { overflow: auto; }
      .page-bg, .page-scrim { display: none; }
      body { background: var(--cream); align-items: flex-start; }
      .btn-close {
        background: rgba(26,46,30,0.1);
        border-color: rgba(26,46,30,0.15);
        color: var(--forest);
      }
      .modal {
        flex-direction: column;
        width: 100%; height: auto; min-height: 100dvh;
        border-radius: 0; box-shadow: none; animation: none;
      }
      .panel-media {
        flex: none; width: 100%;
        height: 60vw; min-height: 240px;
      }
      .panel-content { width: 100%; overflow: visible; }
      .panel-scroll { overflow: visible; flex: none; }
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
        <source src="uploads/<?= htmlspecialchars($file) ?>" type="video/<?= $ext ?>">
      </video>
    <?php else: ?>
      <img src="uploads/<?= htmlspecialchars($file) ?>"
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
          <?= strtoupper(substr($post['uploaded_by'] ?? 'W', 0, 1)) ?>
        <?php endif; ?>
      </div>
      <span class="media-author-name"><?= htmlspecialchars($post['uploaded_by'] ?? 'WanderCamp') ?></span>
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
            <?= strtoupper(substr($post['uploaded_by'] ?? 'W', 0, 1)) ?>
          <?php endif; ?>
        </div>
      </div>
      <div class="header-info">
        <div class="header-handle"><?= htmlspecialchars($post['uploaded_by'] ?? 'WanderCamp') ?></div>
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
              <?= strtoupper(substr($post['uploaded_by'] ?? 'W', 0, 1)) ?>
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
                    <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
                      <a href="delete_comment.php?id=<?= $c['id'] ?>&post_id=<?= $post['id'] ?>"
                         class="c-delete"
                         onclick="return confirm('Delete this comment?')">Delete</a>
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
        <p><a href="index.php">Log in</a> to like or comment.</p>
      </div>
    <?php endif; ?>

  </div><!-- /panel-content -->
</div><!-- /modal -->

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