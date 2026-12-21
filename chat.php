<?php
session_start();
include "config.php";

if (!isset($_SESSION['user'])) { header("Location: index.php"); exit(); }

$me      = $_SESSION['user'];
$isAdmin = ($_SESSION['role'] ?? '') === 'admin';
$_SESSION['csrf'] = $_SESSION['csrf'] ?? bin2hex(random_bytes(16));
$csrf = $_SESSION['csrf'];
session_write_close(); // don't block other requests while polling

// Creates the table the first time the page is opened
$conn->query("CREATE TABLE IF NOT EXISTS chat_messages (
  id INT AUTO_INCREMENT PRIMARY KEY,
  thread VARCHAR(190) NOT NULL,
  from_admin TINYINT(1) NOT NULL DEFAULT 0,
  body TEXT NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX (thread, id)
) DEFAULT CHARSET=utf8mb4");
$conn->set_charset('utf8mb4');
if (!$conn->query("SHOW COLUMNS FROM chat_messages LIKE 'is_read'")->num_rows) {
  $conn->query("ALTER TABLE chat_messages ADD is_read TINYINT(1) NOT NULL DEFAULT 0");
}

// A visitor only ever sees their own thread; an admin picks one
$thread = $isAdmin ? (string)($_GET['thread'] ?? '') : $me;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $body = trim($_POST['body'] ?? '');
  if (!hash_equals($csrf, $_POST['csrf'] ?? '') || $thread === '' || $body === '' || mb_strlen($body) > 1000) {
    http_response_code(400); exit();
  }
  $from = $isAdmin ? 1 : 0;
  $s = $conn->prepare("INSERT INTO chat_messages (thread, from_admin, body) VALUES (?, ?, ?)");
  $s->bind_param("sis", $thread, $from, $body);
  $s->execute();
  http_response_code(204); exit();
}

if (isset($_GET['list'])) {
  $other = $isAdmin ? 0 : 1; // whose messages count as unread for me
  $s = $conn->prepare("SELECT m.thread, m.body, m.from_admin, m.created_at,
      (SELECT COUNT(*) FROM chat_messages u WHERE u.thread = m.thread AND u.from_admin = ? AND u.is_read = 0) AS unread
    FROM chat_messages m
    JOIN (SELECT MAX(id) AS id FROM chat_messages GROUP BY thread) x ON x.id = m.id
    WHERE ? = 1 OR m.thread = ?
    ORDER BY m.id DESC");
  $admin = $isAdmin ? 1 : 0;
  $s->bind_param("iis", $other, $admin, $me);
  $s->execute();
  $out = [];
  foreach ($s->get_result() as $r) {
    $t = strtotime($r['created_at']);
    $out[] = ['thread' => $r['thread'], 'body' => $r['body'], 'unread' => (int)$r['unread'],
              'mine' => (bool)$r['from_admin'] === $isAdmin,
              'time' => date(date('Ymd', $t) === date('Ymd') ? 'g:i A' : 'M j', $t)];
  }
  header('Content-Type: application/json');
  echo json_encode($out); exit();
}

if (isset($_GET['after'])) {
  $other = $isAdmin ? 0 : 1;
  $u = $conn->prepare("UPDATE chat_messages SET is_read = 1 WHERE thread = ? AND from_admin = ? AND is_read = 0");
  $u->bind_param("si", $thread, $other);
  $u->execute();
  $after = (int)$_GET['after'];
  $s = $conn->prepare("SELECT id, from_admin, body, created_at FROM chat_messages WHERE thread = ? AND id > ? ORDER BY id");
  $s->bind_param("si", $thread, $after);
  $s->execute();
  $out = [];
  foreach ($s->get_result() as $r) {
    $out[] = ['id' => (int)$r['id'], 'mine' => (bool)$r['from_admin'] === $isAdmin,
              'body' => $r['body'], 'day' => date('F j, Y', strtotime($r['created_at'])),
              'time' => date('g:i A', strtotime($r['created_at']))];
  }
  header('Content-Type: application/json');
  echo json_encode($out); exit();
}

function e($v) { return htmlspecialchars($v, ENT_QUOTES, 'UTF-8'); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Chat | Pair &amp; Path</title>
  <link href="https://fonts.googleapis.com/css2?family=Great+Vibes&family=Fraunces:opsz,wght@9..144,500&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
  <style>
    :root { --forest:#14302a; --moss:#2d5b4c; --gold:#e3a83b; --mist:#f3f6f2; --ink:#14221f; --muted:#5d6c67; --line:#e1e7e1;
      --display:'Fraunces',Georgia,serif; --body:'Plus Jakarta Sans',system-ui,sans-serif; }
    * { box-sizing:border-box; margin:0; padding:0; }
    body { font-family:var(--body); background:var(--forest); color:var(--ink); line-height:1.6; height:100vh; height:100dvh; display:flex; flex-direction:column; }
    :focus-visible { outline:3px solid var(--gold); outline-offset:2px; }
    header { display:flex; justify-content:space-between; align-items:center; gap:1rem; padding:.6rem clamp(1rem,5vw,3.5rem); color:#fff; border-bottom:1px solid rgba(255,255,255,.12); }
    .logo { display:flex; align-items:center; gap:.6rem; color:#fff; text-decoration:none; font:400 2rem/1 'Great Vibes',cursive; }
    .logo svg { height:50px; width:auto; overflow:visible; }
    .logo em { font-style:normal; color:var(--gold); }
    nav { display:flex; gap:1.8rem; }
    nav a { color:rgba(255,255,255,.85); text-decoration:none; font-weight:500; font-size:.93rem; border-bottom:2px solid transparent; }
    nav a:hover { border-color:var(--gold); color:#fff; }
    main { flex:1; min-height:0; width:100%; max-width:1080px; margin:0 auto; padding:1.5rem 1rem; display:flex; gap:1rem; }
    .panel { background:#fff; border-radius:24px; overflow:hidden; box-shadow:0 24px 60px rgba(0,0,0,.25); }
    aside { width:310px; flex:none; display:flex; flex-direction:column; }
    aside h2 { font:500 1.5rem var(--display); padding:1.1rem 1.2rem .6rem; }
    #search { margin:0 1rem .6rem; font:inherit; padding:.55rem 1rem; border-radius:999px; border:1.5px solid var(--line); background:var(--mist); }
    #list { flex:1; overflow-y:auto; padding:0 .6rem .6rem; }
    #list a { display:flex; align-items:center; gap:.75rem; padding:.65rem; border-radius:14px; text-decoration:none; color:inherit; }
    #list a:hover, #list a.on { background:var(--mist); }
    .av { width:44px; height:44px; flex:none; border-radius:50%; display:grid; place-items:center; background:var(--moss); color:#fff; font-weight:700; }
    .info { flex:1; min-width:0; }
    .info span { display:block; color:var(--muted); font-size:.85rem; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
    .side { text-align:right; font-size:.74rem; color:var(--muted); }
    .side b { display:inline-block; min-width:20px; padding:0 6px; border-radius:999px; background:var(--gold); color:var(--forest); }
    #list .unread .info span { color:var(--ink); font-weight:700; }
    .day { align-self:center; color:var(--muted); font-size:.75rem; }
    .back { display:none; color:var(--gold); font-size:.9rem; }
    .chat { flex:1; min-width:0; display:flex; flex-direction:column; }
    .top { padding:1.2rem 1.5rem; background:linear-gradient(135deg,var(--forest),var(--moss)); color:#fff; }
    h1 { font:500 1.6rem/1.2 var(--display); overflow-wrap:anywhere; }
    .top p { color:rgba(255,255,255,.75); font-size:.9rem; }
    #log { flex:1; overflow-y:auto; padding:1.5rem; background:var(--mist); display:flex; flex-direction:column; gap:.8rem; }
    .msg { max-width:80%; align-self:flex-start; }
    .msg div { background:#fff; border:1px solid var(--line); border-radius:18px 18px 18px 4px; padding:.65rem 1rem; white-space:pre-wrap; overflow-wrap:anywhere; }
    .msg small { color:var(--muted); font-size:.74rem; }
    .msg.mine { align-self:flex-end; text-align:right; }
    .msg.mine div { background:var(--forest); border-color:var(--forest); color:#fff; border-radius:18px 18px 4px 18px; text-align:left; }
    .empty { margin:auto; color:var(--muted); text-align:center; }
    form { display:flex; gap:.6rem; padding:1rem; border-top:1px solid var(--line); }
    textarea { flex:1; min-width:0; resize:none; font:inherit; padding:.75rem 1rem; border-radius:14px; border:1.5px solid var(--line); background:var(--mist); }
    button { font:700 .92rem var(--body); background:var(--gold); color:var(--forest); border:0; border-radius:999px; padding:0 1.5rem; cursor:pointer; }
    button:disabled { opacity:.6; }
    #err { color:#a33; font-size:.85rem; padding:0 1rem .6rem; }
    @media (max-width:700px) {
      nav a:not(:first-child) { display:none; }
      main { padding:.6rem; }
      aside { width:100%; }
      .open aside, body:not(.open) .chat { display:none; }
      .open .back { display:inline-block; }
    }
  </style>
</head>
<body class="<?= $thread !== '' ? 'open' : '' ?>">
  <header>
    <a href="index.php" class="logo"><svg class="logo-mark" viewBox="22 34 212 194" aria-hidden="true" focusable="false"><path d="M157.84 219.76Q156.24 219.76 155.76 219.2Q155.28 218.64 155.28 218.0Q158.16 217.52 160.88 213.76Q163.6 210.0 163.6 205.04Q163.6 197.2 158.48000000000002 189.92Q153.36 182.64 144.08 176.56Q134.8 170.48 122.4 166.07999999999998Q110.0 161.68 95.28 159.6Q89.84 167.28 83.04 173.76Q76.24000000000001 180.24 68.0 184.16000000000003Q59.760000000000005 188.08 50.16 188.08Q40.08 188.08 34.8 183.44Q29.52 178.8 29.52 172.72Q29.52 167.12 34.08 161.44Q38.64 155.76 48.0 152.0Q57.36 148.24 71.75999999999999 148.24Q82.80000000000001 148.24 94.16 150.16Q98.16 143.12 101.36 136.07999999999998Q104.56 129.04 106.96000000000001 122.8Q91.12 122.16 82.0 117.92Q72.88 113.68 69.03999999999999 107.28Q65.2 100.88 65.2 94.16Q65.2 85.67999999999999 70.32 78.08Q75.44 70.48 84.24 65.68Q93.03999999999999 60.879999999999995 103.92 60.879999999999995Q105.2 60.879999999999995 105.52000000000001 61.839999999999996Q105.84 62.8 105.84 63.44Q99.76 63.44 94.08000000000001 66.16Q88.4 68.88 83.92 73.44Q79.44 78.0 76.8 83.6Q74.16 89.2 74.16 95.12Q74.16 100.88 77.2 106.4Q80.24000000000001 111.92 87.60000000000001 115.6Q94.96000000000001 119.28 108.24 119.6Q109.68 115.92 110.72 112.80000000000001Q111.76 109.68 112.56 107.44Q116.4 95.92 120.80000000000001 84.56Q125.2 73.2 130.88 63.92Q136.56 54.64 144.4 49.04Q152.24 43.44 163.12 43.44Q170.16 43.44 174.07999999999998 47.44Q178.0 51.44 178.0 58.480000000000004Q178.0 65.36 174.8 73.6Q171.6 81.84 165.84 90.0Q160.08 98.16 152.24 105.2Q144.4 112.24000000000001 135.12 116.88Q125.84 121.52 115.60000000000001 122.64Q113.2 127.75999999999999 109.52000000000001 135.51999999999998Q105.84 143.28 100.72 151.44Q114.64 154.64 127.03999999999999 160.07999999999998Q139.44 165.52 148.95999999999998 172.48000000000002Q158.48 179.44 163.92000000000002 187.36Q169.36 195.28 169.36 203.12Q169.36 210.16 165.84 214.95999999999998Q162.32 219.76 157.84 219.76ZM163.12 51.599999999999994Q156.24 51.599999999999994 150.16 57.599999999999994Q144.07999999999998 63.599999999999994 138.56 73.44Q133.04000000000002 83.28 127.76000000000002 95.28Q122.48 107.28 117.2 119.12Q126.64 117.84 134.8 113.36Q142.96 108.88 149.68 102.4Q156.4 95.92 161.2 88.56Q166.0 81.2 168.56 74.08Q171.12 66.96 171.12 61.36Q171.12 56.879999999999995 169.2 54.239999999999995Q167.28 51.599999999999994 163.12 51.599999999999994ZM33.52 174.96Q33.52 178.96 37.84 181.92000000000002Q42.16 184.88 50.16 184.88Q62.0 184.88 71.6 177.28Q81.2 169.68 88.72 158.8Q80.24000000000001 158.0 71.75999999999999 158.0Q58.64 158.0 50.16 160.64Q41.68 163.28 37.6 167.2Q33.52 171.12 33.52 174.96Z" fill="currentColor"/><path d="M205.84 219.76Q204.24 219.76 203.76 219.2Q203.28 218.64 203.28 218.0Q206.16 217.52 208.88 213.76Q211.6 210.0 211.6 205.04Q211.6 197.2 206.48000000000002 189.92Q201.36 182.64 192.08 176.56Q182.8 170.48 170.4 166.07999999999998Q158.0 161.68 143.28 159.6Q137.84 167.28 131.04000000000002 173.76Q124.24000000000001 180.24 116.0 184.16000000000003Q107.76 188.08 98.16 188.08Q88.08 188.08 82.8 183.44Q77.52 178.8 77.52 172.72Q77.52 167.12 82.08 161.44Q86.64 155.76 96.0 152.0Q105.36 148.24 119.75999999999999 148.24Q130.8 148.24 142.16 150.16Q146.16 143.12 149.36 136.07999999999998Q152.56 129.04 154.96 122.8Q139.12 122.16 130.0 117.92Q120.88 113.68 117.03999999999999 107.28Q113.2 100.88 113.2 94.16Q113.2 85.67999999999999 118.32 78.08Q123.44 70.48 132.24 65.68Q141.04 60.879999999999995 151.92000000000002 60.879999999999995Q153.2 60.879999999999995 153.51999999999998 61.839999999999996Q153.84 62.8 153.84 63.44Q147.76 63.44 142.07999999999998 66.16Q136.4 68.88 131.92000000000002 73.44Q127.44 78.0 124.8 83.6Q122.16 89.2 122.16 95.12Q122.16 100.88 125.2 106.4Q128.24 111.92 135.60000000000002 115.6Q142.96 119.28 156.24 119.6Q157.68 115.92 158.72 112.80000000000001Q159.76 109.68 160.56 107.44Q164.4 95.92 168.8 84.56Q173.2 73.2 178.88 63.92Q184.56 54.64 192.4 49.04Q200.24 43.44 211.12 43.44Q218.16 43.44 222.07999999999998 47.44Q226.0 51.44 226.0 58.480000000000004Q226.0 65.36 222.8 73.6Q219.6 81.84 213.84 90.0Q208.08 98.16 200.24 105.2Q192.4 112.24000000000001 183.12 116.88Q173.84 121.52 163.60000000000002 122.64Q161.2 127.75999999999999 157.51999999999998 135.51999999999998Q153.84 143.28 148.72 151.44Q162.64 154.64 175.04 160.07999999999998Q187.44 165.52 196.95999999999998 172.48000000000002Q206.48 179.44 211.92000000000002 187.36Q217.36 195.28 217.36 203.12Q217.36 210.16 213.84 214.95999999999998Q210.32 219.76 205.84 219.76ZM211.12 51.599999999999994Q204.24 51.599999999999994 198.16 57.599999999999994Q192.07999999999998 63.599999999999994 186.56 73.44Q181.04000000000002 83.28 175.76000000000002 95.28Q170.48000000000002 107.28 165.2 119.12Q174.64 117.84 182.8 113.36Q190.96 108.88 197.68 102.4Q204.4 95.92 209.2 88.56Q214.0 81.2 216.56 74.08Q219.12 66.96 219.12 61.36Q219.12 56.879999999999995 217.2 54.239999999999995Q215.28 51.599999999999994 211.12 51.599999999999994ZM81.52 174.96Q81.52 178.96 85.84 181.92000000000002Q90.16 184.88 98.16 184.88Q110.0 184.88 119.6 177.28Q129.2 169.68 136.72 158.8Q128.24 158.0 119.75999999999999 158.0Q106.64 158.0 98.16 160.64Q89.68 163.28 85.6 167.2Q81.52 171.12 81.52 174.96Z" fill="#d9962a"/></svg><span>Pair <em>&amp;</em> Path</span></a>
    <nav>
      <a href="index.php">Home</a>
      <a href="all-posts.php">Trail Log</a>
      <a href="index.php#about">About Us</a>
      <a href="index.php#contact">Write to Us</a>
    </nav>
  </header>

  <main>
    <aside class="panel" aria-label="Conversations">
      <h2>Chats</h2>
      <?php if ($isAdmin): ?><input type="search" id="search" placeholder="Search by name" aria-label="Search by name"><?php endif; ?>
      <div id="list"></div>
    </aside>

    <section class="panel chat">
      <div class="top">
        <?php if ($isAdmin): ?><a class="back" href="chat.php">Back to chats</a><?php endif; ?>
        <h1><?= $isAdmin ? e($thread ?: 'Choose a conversation') : 'Chat with the two of us' ?></h1>
        <p><?= $isAdmin ? 'Your replies show up in their chat.' : 'We reply when we have signal, so it may take a while.' ?></p>
      </div>
      <div id="log" aria-live="polite">
        <p class="empty"><?= $thread === '' ? 'Pick someone from the list to reply.' : 'No messages yet. Say hello.' ?></p>
      </div>
      <?php if ($thread !== ''): ?>
        <form id="send">
          <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
          <textarea name="body" rows="2" maxlength="1000" placeholder="Write a message" aria-label="Message" required></textarea>
          <button>Send</button>
        </form>
        <p id="err" role="alert"></p>
      <?php endif; ?>
    </section>
  </main>

<script>
  const isAdmin = <?= $isAdmin ? 'true' : 'false' ?>;
  const thread = <?= json_encode($thread, JSON_HEX_TAG) ?>;
  const url = 'chat.php?thread=' + encodeURIComponent(thread);
  const log = document.getElementById('log'), list = document.getElementById('list'),
        search = document.getElementById('search'), form = document.getElementById('send');
  let last = 0, day = '', busy = false, chats = [];

  function node(tag, cls, text) {
    const el = document.createElement(tag);
    el.className = cls || '';
    el.textContent = text || '';
    return el;
  }

  function drawList() {
    const q = search ? search.value.trim().toLowerCase() : '';
    let rows = chats.filter(c => c.thread.toLowerCase().includes(q));
    if (!isAdmin && !chats.length) rows = [{ thread, body: 'Say hello', time: '', unread: 0 }];
    list.replaceChildren(...rows.map(c => {
      const name = isAdmin ? c.thread : 'Pair & Path';
      const a = node('a', (c.thread === thread ? 'on ' : '') + (c.unread ? 'unread' : ''));
      a.href = isAdmin ? 'chat.php?thread=' + encodeURIComponent(c.thread) : 'chat.php';
      const info = node('div', 'info'), side = node('div', 'side', c.time);
      info.append(node('strong', '', name), node('span', '', (c.mine ? 'You: ' : '') + c.body));
      if (c.unread) side.append(node('br'), node('b', '', c.unread));
      a.append(node('div', 'av', name.charAt(0).toUpperCase()), info, side);
      return a;
    }));
    if (!rows.length) list.append(node('p', 'empty', q ? 'No name matches.' : 'No conversations yet.'));
  }

  async function load() {
    if (busy || document.hidden) return;
    busy = true;
    try {
      // On phones the open list and the open chat are never both visible
      if (thread) {
        const msgs = await (await fetch(url + '&after=' + last)).json();
        for (const m of msgs) {
          log.querySelector('.empty')?.remove();
          if (m.day !== day) { day = m.day; log.append(node('p', 'day', day)); }
          const el = node('article', 'msg' + (m.mine ? ' mine' : ''));
          el.append(node('div', '', m.body), node('small', '', m.time));
          log.append(el);
          last = m.id;
        }
        if (msgs.length) log.scrollTop = log.scrollHeight;
      }
      chats = await (await fetch('chat.php?list=1')).json();
      drawList();
    } catch (e) { /* try again on the next tick */ }
    busy = false;
  }

  if (form) {
    const box = form.body, err = document.getElementById('err'), btn = form.querySelector('button');
    form.addEventListener('submit', async e => {
      e.preventDefault();
      if (btn.disabled || !box.value.trim()) return;
      btn.disabled = true;
      err.textContent = '';
      try {
        const res = await fetch(url, { method: 'POST', body: new FormData(form) });
        if (!res.ok) throw new Error();
        box.value = '';
        await load();
      } catch (e) { err.textContent = 'Message not sent. Check your connection, then try again.'; }
      btn.disabled = false;
    });
    box.addEventListener('keydown', e => {
      if (e.key === 'Enter' && !e.shiftKey && !e.isComposing) { e.preventDefault(); form.requestSubmit(); }
    });
  }

  search?.addEventListener('input', drawList);
  load();
  setInterval(load, 4000);
</script>
</body>
</html>