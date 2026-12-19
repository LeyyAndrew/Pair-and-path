<?php
session_start();
include "config.php";

$sort = $_GET['sort'] ?? 'newest';
$order = "ORDER BY id DESC";
if ($sort === 'oldest')   $order = "ORDER BY id ASC";
if ($sort === 'featured') $order = "ORDER BY featured DESC, id DESC";

$rows = $conn->query("SELECT id, title, description, file_name, featured, uploaded_by, uploaded_at FROM uploads $order")->fetch_all(MYSQLI_ASSOC);

function is_video($f) { return in_array(strtolower(pathinfo($f, PATHINFO_EXTENSION)), ['mp4', 'webm']); }

$images   = array_values(array_filter($rows, fn($r) => !is_video($r['file_name'])));
$featured = array_values(array_filter($rows, fn($r) => $r['featured'] == 1));
$spotlight = $featured ?: array_slice($rows, 0, 6);

// Hero slides: featured images first, then newest, max 4
$slides = [];
foreach (array_merge(array_filter($images, fn($r) => $r['featured'] == 1), $images) as $r) {
  if (count($slides) >= 4) break;
  if (!in_array($r['id'], array_column($slides, 'id'))) $slides[] = $r;
}

$total    = count($rows);
$authors  = count(array_unique(array_filter(array_column($rows, 'uploaded_by'))));
$nFeat    = count($featured);
$isAdmin  = isset($_SESSION['role']) && strtolower($_SESSION['role']) === 'admin';
$h = fn($s) => htmlspecialchars((string)$s);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Destinations | Pair &amp; Path</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,700;0,900;1,400;1,700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="all-posts.css?v=<?= filemtime('all-posts.css') ?>">
</head>
<body>

<!-- NAV -->
<header class="nav" id="nav">
  <a href="index.php" class="brand">
    <svg viewBox="0 0 32 32" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 27 16 5l13 22Z"/><path d="M11 27l5-9 5 9"/></svg>
    Pair <em>&amp;</em> Path
  </a>
  <nav class="links">
    <a href="index.php">Home</a>
    <a href="all-posts.php" class="on">Blog</a>
    <a href="index.php#about">About</a>
    <a href="index.php#contact">Contact</a>
  </nav>
  <nav class="account">
    <?php if (isset($_SESSION['user'])): ?>
      <a href="<?= $isAdmin ? 'admin.php' : 'dashboard.php' ?>" class="btn"><?= $isAdmin ? 'Admin' : 'Account' ?></a>
      <span class="who"><?= $h($_SESSION['user']) ?></span>
      <a href="logout.php" class="btn">Logout</a>
    <?php else: ?>
      <a href="index.php#login" class="btn">Log in</a>
      <a href="index.php#register" class="btn">Register</a>
    <?php endif; ?>
  </nav>
</header>

<!-- HERO -->
<section class="hero" id="hero">
  <?php foreach ($slides as $i => $s): ?>
    <div class="slide <?= $i === 0 ? 'on' : '' ?>" style="background-image:url('uploads/<?= $h($s['file_name']) ?>')" data-title="<?= $h($s['title']) ?>" data-href="post.php?id=<?= (int)$s['id'] ?>"></div>
  <?php endforeach; ?>

  <div class="hero-inner">
    <p class="kicker">Every place we've been</p>
    <h1>Explore<br><em>Destinations.</em><br>Find Yours.</h1>
    <p class="lead">Real photos and stories from camps, trails and coasts. Browse them all, then plan your next escape.</p>

    <form class="finder" onsubmit="return false">
      <input type="search" id="hero-search" placeholder="Search a place or trip…" aria-label="Search destinations" autocomplete="off">
      <button type="button" id="hero-go">Search</button>
    </form>

    <div class="hero-btns">
      <a href="#gallery" class="btn solid">Browse photos</a>
      <a href="<?= isset($_SESSION['user']) ? ($isAdmin ? 'admin.php' : 'dashboard.php') : 'index.php#register' ?>" class="btn ghost">Share yours</a>
    </div>
  </div>

  <div class="est"><span>Est.</span><b>2025</b></div>
  <a href="#featured" class="scroll">Scroll</a>

  <div class="hero-foot">
    <?php if ($slides): ?>
      <a class="now" id="now" href="#" data-open>
        <span>Now showing</span><strong id="now-title"></strong>
      </a>
      <div class="dots" id="dots">
        <?php foreach ($slides as $i => $s): ?><button class="<?= $i === 0 ? 'on' : '' ?>" aria-label="Photo <?= $i + 1 ?>"></button><?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>

<!-- STATS -->
<section class="stats">
  <div><strong><?= $total ?></strong><span>Photos shared</span></div>
  <div><strong><?= $authors ?></strong><span>Travelers</span></div>
  <div><strong><?= $nFeat ?></strong><span>Featured spots</span></div>
  <div><strong>7,641</strong><span>Islands to explore</span></div>
</section>

<!-- FEATURED CAROUSEL -->
<?php if ($spotlight): ?>
<section class="section wide" id="featured">
  <div class="head row">
    <div>
      <h2><?= $featured ? 'Featured destinations' : 'Latest destinations' ?></h2>
      <p>Hand-picked places to start your list.</p>
    </div>
    <div class="arrows">
      <button id="prev" aria-label="Previous">&larr;</button>
      <button id="next" aria-label="Next">&rarr;</button>
    </div>
  </div>
  <div class="rail" id="rail">
    <?php foreach ($spotlight as $row): ?>
    <a class="card" href="post.php?id=<?= (int)$row['id'] ?>" data-open>
      <div class="card-img">
        <?php if (is_video($row['file_name'])): ?>
          <video src="uploads/<?= $h($row['file_name']) ?>" muted loop playsinline preload="metadata"></video>
        <?php else: ?>
          <img src="uploads/<?= $h($row['file_name']) ?>" alt="<?= $h($row['title']) ?>" loading="lazy">
        <?php endif; ?>
        <span class="save" aria-hidden="true">
          <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"><path d="M12 21s-7-4.6-9.3-9A5.4 5.4 0 0 1 12 6a5.4 5.4 0 0 1 9.3 6C19 16.4 12 21 12 21Z"/></svg>
        </span>
      </div>
      <div class="card-body">
        <h3><?= $h($row['title']) ?></h3>
        <p><?= $h(mb_strimwidth($row['description'] ?? '', 0, 80, '…')) ?></p>
        <div class="meta">
          <span>by <?= $h($row['uploaded_by'] ?: 'Pair & Path') ?></span>
          <span><?= date("M j, Y", strtotime($row['uploaded_at'])) ?></span>
        </div>
      </div>
    </a>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<!-- ALL DESTINATIONS -->
<section class="section" id="gallery">
  <div class="head row">
    <div>
      <h2>All destinations</h2>
      <p><span id="count"><?= $total ?></span> photos<span id="filter-note"></span></p>
    </div>
    <div class="tools">
      <nav class="chips" aria-label="Sort">
        <a href="?sort=newest#gallery"   class="<?= $sort === 'newest' ? 'on' : '' ?>">Newest</a>
        <a href="?sort=oldest#gallery"   class="<?= $sort === 'oldest' ? 'on' : '' ?>">Oldest</a>
        <a href="?sort=featured#gallery" class="<?= $sort === 'featured' ? 'on' : '' ?>">Featured</a>
      </nav>
      <input type="search" id="search-input" placeholder="Search destinations" aria-label="Search destinations" autocomplete="off">
      <button class="clear" id="clear" hidden>Clear filter</button>
    </div>
  </div>

  <?php if (!$rows): ?>
    <p class="empty">No destinations yet. Check back soon.</p>
  <?php else: ?>
  <div class="grid" id="grid">
    <?php foreach ($rows as $row): ?>
    <a class="tile" href="post.php?id=<?= (int)$row['id'] ?>" data-open
       data-title="<?= $h(strtolower($row['title'] . ' ' . $row['description'])) ?>">
      <?php if (is_video($row['file_name'])): ?>
        <video src="uploads/<?= $h($row['file_name']) ?>" muted loop playsinline preload="metadata"></video>
      <?php else: ?>
        <img src="uploads/<?= $h($row['file_name']) ?>" alt="<?= $h($row['title']) ?>" loading="lazy">
      <?php endif; ?>
      <?php if ($row['featured'] == 1): ?><span class="tag">Featured</span><?php endif; ?>
      <div class="info">
        <h3><?= $h($row['title']) ?></h3>
        <p><?= $h(mb_strimwidth($row['description'] ?? '', 0, 90, '…')) ?></p>
      </div>
    </a>
    <?php endforeach; ?>
  </div>
  <p class="empty" id="no-match" hidden>No destinations match. Try another word or clear the filter.</p>
  <?php endif; ?>
</section>

<!-- WHY -->
<section class="section" id="why">
  <div class="head center">
    <h2>Plan it like a local</h2>
    <p>Everything on Pair &amp; Path comes from people who have actually been there.</p>
  </div>
  <div class="why">
    <article>
      <svg viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="6" y="10" width="36" height="28" rx="4"/><circle cx="24" cy="24" r="7"/><path d="M16 10l3-4h10l3 4"/></svg>
      <h3>Real photos</h3>
      <p>No stock images. Every shot was taken by a member on their own trip.</p>
    </article>
    <article>
      <svg viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M24 44S9 31 9 19a15 15 0 0 1 30 0c0 12-15 25-15 25Z"/><circle cx="24" cy="19" r="5"/></svg>
      <h3>Honest notes</h3>
      <p>Open any photo to read the story, then ask the traveler a question in the comments.</p>
    </article>
    <article>
      <svg viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M8 38c4-10 8-14 16-14s12 4 16 14"/><circle cx="24" cy="14" r="6"/><path d="M4 42h40"/></svg>
      <h3>A community</h3>
      <p>React, comment and share your own adventures once you join.</p>
    </article>
  </div>
</section>

<!-- CTA BAND -->
<section class="band">
  <div>
    <h2>Got a trip to share?</h2>
    <p>Join Pair &amp; Path and add your own photos to the map of places worth visiting.</p>
  </div>
  <a href="<?= isset($_SESSION['user']) ? ($isAdmin ? 'admin.php' : 'dashboard.php') : 'index.php#register' ?>" class="btn solid">
    <?= isset($_SESSION['user']) ? 'Go to my account' : 'Create an account' ?>
  </a>
</section>

<!-- FOOTER -->
<footer class="foot">
  <div class="foot-main">
    <div>
      <a href="index.php" class="brand">Pair &amp; Path</a>
      <p>A travel and outdoor journal for people who love the wild.</p>
    </div>
    <div><h4>Explore</h4><a href="#featured">Featured</a><a href="#gallery">Destinations</a></div>
    <div><h4>Company</h4><a href="index.php#about">About</a><a href="index.php#contact">Contact</a></div>
    <div><h4>Account</h4><a href="index.php#login">Log in</a><a href="index.php#register">Register</a></div>
  </div>
  <div class="foot-base"><span>&copy; <?= date('Y') ?> Pair &amp; Path</span><a href="#hero">Back to top</a></div>
</footer>

<div class="viewer" id="viewer" hidden><iframe id="viewer-frame" title="Destination" src="about:blank"></iframe></div>

<script src="all-posts.js?v=<?= filemtime('all-posts.js') ?>"></script>
</body>
</html>