<?php
session_start();
include "config.php";
require_once __DIR__ . '/cloud.php';

// Categories used for the filter chips (must match the upload forms)
$categories = ["Leonabelle's Pic", "Lei's Pic", "Us"];

$rows = $conn->query("SELECT id, title, description, category, file_name, featured, uploaded_by, uploaded_at FROM uploads ORDER BY id DESC")->fetch_all(MYSQLI_ASSOC);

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
$loggedIn = isset($_SESSION['user']);
$isAdmin  = isset($_SESSION['role']) && strtolower($_SESSION['role']) === 'admin';
$ctaHref  = $loggedIn ? ($isAdmin ? 'admin.php' : 'dashboard.php') : 'index.php#register';
$h = fn($s) => htmlspecialchars((string)$s);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Trail Log | Pair &amp; Path</title>
  <meta name="description" content="Every place we've been: real photos and stories from camps, trails and coasts.">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Great+Vibes&family=Fraunces:ital,opsz,wght@0,9..144,400;0,9..144,500;0,9..144,600;1,9..144,400&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="all-posts.css?v=<?= filemtime('all-posts.css') ?>">
</head>
<body>

<!-- Header (same as home page) -->
<header id="main-header">
  <a href="index.php" class="logo" aria-label="Pair and Path home">
    <svg class="logo-mark" viewBox="22 34 212 194" aria-hidden="true" focusable="false"><path d="M157.84 219.76Q156.24 219.76 155.76 219.2Q155.28 218.64 155.28 218.0Q158.16 217.52 160.88 213.76Q163.6 210.0 163.6 205.04Q163.6 197.2 158.48000000000002 189.92Q153.36 182.64 144.08 176.56Q134.8 170.48 122.4 166.07999999999998Q110.0 161.68 95.28 159.6Q89.84 167.28 83.04 173.76Q76.24000000000001 180.24 68.0 184.16000000000003Q59.760000000000005 188.08 50.16 188.08Q40.08 188.08 34.8 183.44Q29.52 178.8 29.52 172.72Q29.52 167.12 34.08 161.44Q38.64 155.76 48.0 152.0Q57.36 148.24 71.75999999999999 148.24Q82.80000000000001 148.24 94.16 150.16Q98.16 143.12 101.36 136.07999999999998Q104.56 129.04 106.96000000000001 122.8Q91.12 122.16 82.0 117.92Q72.88 113.68 69.03999999999999 107.28Q65.2 100.88 65.2 94.16Q65.2 85.67999999999999 70.32 78.08Q75.44 70.48 84.24 65.68Q93.03999999999999 60.879999999999995 103.92 60.879999999999995Q105.2 60.879999999999995 105.52000000000001 61.839999999999996Q105.84 62.8 105.84 63.44Q99.76 63.44 94.08000000000001 66.16Q88.4 68.88 83.92 73.44Q79.44 78.0 76.8 83.6Q74.16 89.2 74.16 95.12Q74.16 100.88 77.2 106.4Q80.24000000000001 111.92 87.60000000000001 115.6Q94.96000000000001 119.28 108.24 119.6Q109.68 115.92 110.72 112.80000000000001Q111.76 109.68 112.56 107.44Q116.4 95.92 120.80000000000001 84.56Q125.2 73.2 130.88 63.92Q136.56 54.64 144.4 49.04Q152.24 43.44 163.12 43.44Q170.16 43.44 174.07999999999998 47.44Q178.0 51.44 178.0 58.480000000000004Q178.0 65.36 174.8 73.6Q171.6 81.84 165.84 90.0Q160.08 98.16 152.24 105.2Q144.4 112.24000000000001 135.12 116.88Q125.84 121.52 115.60000000000001 122.64Q113.2 127.75999999999999 109.52000000000001 135.51999999999998Q105.84 143.28 100.72 151.44Q114.64 154.64 127.03999999999999 160.07999999999998Q139.44 165.52 148.95999999999998 172.48000000000002Q158.48 179.44 163.92000000000002 187.36Q169.36 195.28 169.36 203.12Q169.36 210.16 165.84 214.95999999999998Q162.32 219.76 157.84 219.76ZM163.12 51.599999999999994Q156.24 51.599999999999994 150.16 57.599999999999994Q144.07999999999998 63.599999999999994 138.56 73.44Q133.04000000000002 83.28 127.76000000000002 95.28Q122.48 107.28 117.2 119.12Q126.64 117.84 134.8 113.36Q142.96 108.88 149.68 102.4Q156.4 95.92 161.2 88.56Q166.0 81.2 168.56 74.08Q171.12 66.96 171.12 61.36Q171.12 56.879999999999995 169.2 54.239999999999995Q167.28 51.599999999999994 163.12 51.599999999999994ZM33.52 174.96Q33.52 178.96 37.84 181.92000000000002Q42.16 184.88 50.16 184.88Q62.0 184.88 71.6 177.28Q81.2 169.68 88.72 158.8Q80.24000000000001 158.0 71.75999999999999 158.0Q58.64 158.0 50.16 160.64Q41.68 163.28 37.6 167.2Q33.52 171.12 33.52 174.96Z" fill="currentColor"/><path d="M205.84 219.76Q204.24 219.76 203.76 219.2Q203.28 218.64 203.28 218.0Q206.16 217.52 208.88 213.76Q211.6 210.0 211.6 205.04Q211.6 197.2 206.48000000000002 189.92Q201.36 182.64 192.08 176.56Q182.8 170.48 170.4 166.07999999999998Q158.0 161.68 143.28 159.6Q137.84 167.28 131.04000000000002 173.76Q124.24000000000001 180.24 116.0 184.16000000000003Q107.76 188.08 98.16 188.08Q88.08 188.08 82.8 183.44Q77.52 178.8 77.52 172.72Q77.52 167.12 82.08 161.44Q86.64 155.76 96.0 152.0Q105.36 148.24 119.75999999999999 148.24Q130.8 148.24 142.16 150.16Q146.16 143.12 149.36 136.07999999999998Q152.56 129.04 154.96 122.8Q139.12 122.16 130.0 117.92Q120.88 113.68 117.03999999999999 107.28Q113.2 100.88 113.2 94.16Q113.2 85.67999999999999 118.32 78.08Q123.44 70.48 132.24 65.68Q141.04 60.879999999999995 151.92000000000002 60.879999999999995Q153.2 60.879999999999995 153.51999999999998 61.839999999999996Q153.84 62.8 153.84 63.44Q147.76 63.44 142.07999999999998 66.16Q136.4 68.88 131.92000000000002 73.44Q127.44 78.0 124.8 83.6Q122.16 89.2 122.16 95.12Q122.16 100.88 125.2 106.4Q128.24 111.92 135.60000000000002 115.6Q142.96 119.28 156.24 119.6Q157.68 115.92 158.72 112.80000000000001Q159.76 109.68 160.56 107.44Q164.4 95.92 168.8 84.56Q173.2 73.2 178.88 63.92Q184.56 54.64 192.4 49.04Q200.24 43.44 211.12 43.44Q218.16 43.44 222.07999999999998 47.44Q226.0 51.44 226.0 58.480000000000004Q226.0 65.36 222.8 73.6Q219.6 81.84 213.84 90.0Q208.08 98.16 200.24 105.2Q192.4 112.24000000000001 183.12 116.88Q173.84 121.52 163.60000000000002 122.64Q161.2 127.75999999999999 157.51999999999998 135.51999999999998Q153.84 143.28 148.72 151.44Q162.64 154.64 175.04 160.07999999999998Q187.44 165.52 196.95999999999998 172.48000000000002Q206.48 179.44 211.92000000000002 187.36Q217.36 195.28 217.36 203.12Q217.36 210.16 213.84 214.95999999999998Q210.32 219.76 205.84 219.76ZM211.12 51.599999999999994Q204.24 51.599999999999994 198.16 57.599999999999994Q192.07999999999998 63.599999999999994 186.56 73.44Q181.04000000000002 83.28 175.76000000000002 95.28Q170.48000000000002 107.28 165.2 119.12Q174.64 117.84 182.8 113.36Q190.96 108.88 197.68 102.4Q204.4 95.92 209.2 88.56Q214.0 81.2 216.56 74.08Q219.12 66.96 219.12 61.36Q219.12 56.879999999999995 217.2 54.239999999999995Q215.28 51.599999999999994 211.12 51.599999999999994ZM81.52 174.96Q81.52 178.96 85.84 181.92000000000002Q90.16 184.88 98.16 184.88Q110.0 184.88 119.6 177.28Q129.2 169.68 136.72 158.8Q128.24 158.0 119.75999999999999 158.0Q106.64 158.0 98.16 160.64Q89.68 163.28 85.6 167.2Q81.52 171.12 81.52 174.96Z" fill="#d9962a"/></svg>
    <span class="logo-text">Pair <em>&amp;</em> Path</span>
  </a>

  <nav>
    <ul>
      <li><a href="index.php">Home</a></li>
      <li><a href="all-posts.php" class="active">Trail Log</a></li>
      <li><a href="index.php#about">About Us</a></li>
      <li><a href="index.php#contact">Write to Us</a></li>
    </ul>
  </nav>

  <div class="header-actions">
    <?php if ($loggedIn): ?>
      <?php if (!$isAdmin): ?>
        <a href="dashboard.php" class="btn-login">Account</a>
      <?php endif; ?>
      <span class="header-user"><?= $h($_SESSION['user']) ?></span>
      <?php if ($isAdmin): ?>
        <a href="admin.php" class="btn-register">Admin</a>
      <?php endif; ?>
      <a href="logout.php" class="btn-login">Log out</a>
    <?php else: ?>
      <a href="index.php#login" class="btn-login">Log in</a>
      <a href="index.php#register" class="btn-register">Join us</a>
    <?php endif; ?>
  </div>

  <button class="menu-toggle" id="menu-toggle" aria-label="Toggle menu">
    <span></span><span></span><span></span>
  </button>
</header>

<!-- Hero -->
<section class="hero" id="hero">
  <?php foreach ($slides as $i => $s): ?>
    <div class="slide <?= $i === 0 ? 'on' : '' ?>" style="background-image:url('<?= $h(media_url($s['file_name'])) ?>')" data-title="<?= $h($s['title']) ?>" data-href="post.php?id=<?= (int)$s['id'] ?>"></div>
  <?php endforeach; ?>
  <div class="hero-overlay"></div>

  <div class="hero-inner">
    <p class="kicker">Every place we've been</p>
    <h1>The trail log. <em>Find your next escape.</em></h1>
    <p class="lead">Real photos and stories from camps, trails and coasts. Browse them all, then plan your next trip for two.</p>

    <form class="finder" onsubmit="return false">
      <input type="search" id="hero-search" placeholder="Search a place or trip…" aria-label="Search destinations" autocomplete="off">
      <button type="button" id="hero-go">Search</button>
    </form>

    <div class="hero-btns">
      <a href="#gallery" class="btn btn-primary">Browse stories</a>
      <a href="<?= $ctaHref ?>" class="btn btn-ghost">Share yours</a>
    </div>
  </div>

  <div class="est">Walking together since<b>2025</b></div>

  <?php if ($slides): ?>
  <div class="hero-foot">
    <div class="hero-foot-in">
      <a class="now" id="now" href="#" data-open>
        <span>Now showing</span><strong id="now-title"></strong>
      </a>
      <div class="dots" id="dots">
        <?php foreach ($slides as $i => $s): ?><button class="<?= $i === 0 ? 'on' : '' ?>" aria-label="Photo <?= $i + 1 ?>"></button><?php endforeach; ?>
      </div>
    </div>
  </div>
  <?php endif; ?>
</section>

<!-- Stats -->
<div class="stats">
  <div><strong><?= $total ?></strong><span>Stories shared</span></div>
  <div><strong><?= $authors ?></strong><span>Travelers</span></div>
  <div><strong><?= $nFeat ?></strong><span>Our picks</span></div>
  <div><strong>7,641</strong><span>Islands to explore</span></div>
</div>

<!-- Featured -->
<?php if ($spotlight): ?>
<section class="section wide" id="featured">
  <div class="head row">
    <div>
      <h2><?= $featured ? 'Our picks' : 'Latest from the trail' ?></h2>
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
          <video src="<?= $h(media_url($row['file_name'])) ?>" muted loop playsinline preload="metadata"></video>
        <?php else: ?>
          <img src="<?= $h(media_url($row['file_name'])) ?>" alt="<?= $h($row['title']) ?>" loading="lazy">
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

<!-- All stories -->
<section class="section" id="gallery">
  <div class="head row">
    <div>
      <h2>Every story</h2>
      <p><span id="count"><?= $total ?></span> stories<span id="filter-note"></span></p>
    </div>
    <div class="tools">
      <nav class="chips" aria-label="Filter by category">
        <button type="button" class="on" data-cat="">All</button>
        <?php foreach ($categories as $c): ?>
          <button type="button" data-cat="<?= $h($c) ?>"><?= $h($c) ?></button>
        <?php endforeach; ?>
      </nav>
      <input type="search" id="search-input" placeholder="Search stories" aria-label="Search stories" autocomplete="off">
      <button class="clear" id="clear" hidden>Clear filter</button>
    </div>
  </div>

  <?php if (!$rows): ?>
    <p class="empty">No stories yet. We're still out on the trail, so check back soon.</p>
  <?php else: ?>
  <div class="grid" id="grid">
    <?php foreach ($rows as $row): ?>
    <a class="tile" href="post.php?id=<?= (int)$row['id'] ?>" data-open
       data-title="<?= $h(strtolower($row['title'] . ' ' . $row['description'])) ?>"
       data-cat="<?= $h($row['category'] ?? '') ?>">
      <div class="tile-img">
        <?php if (is_video($row['file_name'])): ?>
          <video src="<?= $h(media_url($row['file_name'])) ?>" muted loop playsinline preload="metadata"></video>
        <?php else: ?>
          <img src="<?= $h(media_url($row['file_name'])) ?>" alt="<?= $h($row['title']) ?>" loading="lazy">
        <?php endif; ?>
        <?php if ($row['featured'] == 1): ?>
          <span class="tag">Our pick</span>
        <?php else: ?>
          <span class="tag plain">Our story</span>
        <?php endif; ?>
      </div>
      <div class="info">
        <span class="when"><?= date("M d, Y", strtotime($row['uploaded_at'])) ?> · by <?= $h($row['uploaded_by'] ?: 'Pair & Path') ?></span>
        <h3><?= $h($row['title']) ?></h3>
        <p><?= $h(mb_strimwidth($row['description'] ?? '', 0, 90, '…')) ?></p>
        <span class="more">Read this story</span>
      </div>
    </a>
    <?php endforeach; ?>
  </div>
  <p class="empty" id="no-match" hidden>No stories match. Try another word or clear the filter.</p>
  <?php endif; ?>
</section>

<!-- Why -->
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
      <p>Open any story to read the details, then ask the traveler a question in the comments.</p>
    </article>
    <article>
      <svg viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M8 38c4-10 8-14 16-14s12 4 16 14"/><circle cx="24" cy="14" r="6"/><path d="M4 42h40"/></svg>
      <h3>A community</h3>
      <p>React, comment and share your own adventures once you join.</p>
    </article>
  </div>
</section>

<!-- CTA band -->
<section class="band">
  <div class="band-wrap">
    <div>
      <h2>Got a trip to share?</h2>
      <p>Join Pair &amp; Path and add your own photos to the map of places worth visiting.</p>
    </div>
    <a href="<?= $ctaHref ?>" class="btn btn-primary"><?= $loggedIn ? 'Go to my account' : 'Create an account' ?></a>
  </div>
</section>

<!-- Footer -->
<footer>
  <div class="footer-inner">
    <a href="index.php" class="footer-logo"><svg class="logo-mark" viewBox="22 34 212 194" aria-hidden="true" focusable="false"><path d="M157.84 219.76Q156.24 219.76 155.76 219.2Q155.28 218.64 155.28 218.0Q158.16 217.52 160.88 213.76Q163.6 210.0 163.6 205.04Q163.6 197.2 158.48000000000002 189.92Q153.36 182.64 144.08 176.56Q134.8 170.48 122.4 166.07999999999998Q110.0 161.68 95.28 159.6Q89.84 167.28 83.04 173.76Q76.24000000000001 180.24 68.0 184.16000000000003Q59.760000000000005 188.08 50.16 188.08Q40.08 188.08 34.8 183.44Q29.52 178.8 29.52 172.72Q29.52 167.12 34.08 161.44Q38.64 155.76 48.0 152.0Q57.36 148.24 71.75999999999999 148.24Q82.80000000000001 148.24 94.16 150.16Q98.16 143.12 101.36 136.07999999999998Q104.56 129.04 106.96000000000001 122.8Q91.12 122.16 82.0 117.92Q72.88 113.68 69.03999999999999 107.28Q65.2 100.88 65.2 94.16Q65.2 85.67999999999999 70.32 78.08Q75.44 70.48 84.24 65.68Q93.03999999999999 60.879999999999995 103.92 60.879999999999995Q105.2 60.879999999999995 105.52000000000001 61.839999999999996Q105.84 62.8 105.84 63.44Q99.76 63.44 94.08000000000001 66.16Q88.4 68.88 83.92 73.44Q79.44 78.0 76.8 83.6Q74.16 89.2 74.16 95.12Q74.16 100.88 77.2 106.4Q80.24000000000001 111.92 87.60000000000001 115.6Q94.96000000000001 119.28 108.24 119.6Q109.68 115.92 110.72 112.80000000000001Q111.76 109.68 112.56 107.44Q116.4 95.92 120.80000000000001 84.56Q125.2 73.2 130.88 63.92Q136.56 54.64 144.4 49.04Q152.24 43.44 163.12 43.44Q170.16 43.44 174.07999999999998 47.44Q178.0 51.44 178.0 58.480000000000004Q178.0 65.36 174.8 73.6Q171.6 81.84 165.84 90.0Q160.08 98.16 152.24 105.2Q144.4 112.24000000000001 135.12 116.88Q125.84 121.52 115.60000000000001 122.64Q113.2 127.75999999999999 109.52000000000001 135.51999999999998Q105.84 143.28 100.72 151.44Q114.64 154.64 127.03999999999999 160.07999999999998Q139.44 165.52 148.95999999999998 172.48000000000002Q158.48 179.44 163.92000000000002 187.36Q169.36 195.28 169.36 203.12Q169.36 210.16 165.84 214.95999999999998Q162.32 219.76 157.84 219.76ZM163.12 51.599999999999994Q156.24 51.599999999999994 150.16 57.599999999999994Q144.07999999999998 63.599999999999994 138.56 73.44Q133.04000000000002 83.28 127.76000000000002 95.28Q122.48 107.28 117.2 119.12Q126.64 117.84 134.8 113.36Q142.96 108.88 149.68 102.4Q156.4 95.92 161.2 88.56Q166.0 81.2 168.56 74.08Q171.12 66.96 171.12 61.36Q171.12 56.879999999999995 169.2 54.239999999999995Q167.28 51.599999999999994 163.12 51.599999999999994ZM33.52 174.96Q33.52 178.96 37.84 181.92000000000002Q42.16 184.88 50.16 184.88Q62.0 184.88 71.6 177.28Q81.2 169.68 88.72 158.8Q80.24000000000001 158.0 71.75999999999999 158.0Q58.64 158.0 50.16 160.64Q41.68 163.28 37.6 167.2Q33.52 171.12 33.52 174.96Z" fill="currentColor"/><path d="M205.84 219.76Q204.24 219.76 203.76 219.2Q203.28 218.64 203.28 218.0Q206.16 217.52 208.88 213.76Q211.6 210.0 211.6 205.04Q211.6 197.2 206.48000000000002 189.92Q201.36 182.64 192.08 176.56Q182.8 170.48 170.4 166.07999999999998Q158.0 161.68 143.28 159.6Q137.84 167.28 131.04000000000002 173.76Q124.24000000000001 180.24 116.0 184.16000000000003Q107.76 188.08 98.16 188.08Q88.08 188.08 82.8 183.44Q77.52 178.8 77.52 172.72Q77.52 167.12 82.08 161.44Q86.64 155.76 96.0 152.0Q105.36 148.24 119.75999999999999 148.24Q130.8 148.24 142.16 150.16Q146.16 143.12 149.36 136.07999999999998Q152.56 129.04 154.96 122.8Q139.12 122.16 130.0 117.92Q120.88 113.68 117.03999999999999 107.28Q113.2 100.88 113.2 94.16Q113.2 85.67999999999999 118.32 78.08Q123.44 70.48 132.24 65.68Q141.04 60.879999999999995 151.92000000000002 60.879999999999995Q153.2 60.879999999999995 153.51999999999998 61.839999999999996Q153.84 62.8 153.84 63.44Q147.76 63.44 142.07999999999998 66.16Q136.4 68.88 131.92000000000002 73.44Q127.44 78.0 124.8 83.6Q122.16 89.2 122.16 95.12Q122.16 100.88 125.2 106.4Q128.24 111.92 135.60000000000002 115.6Q142.96 119.28 156.24 119.6Q157.68 115.92 158.72 112.80000000000001Q159.76 109.68 160.56 107.44Q164.4 95.92 168.8 84.56Q173.2 73.2 178.88 63.92Q184.56 54.64 192.4 49.04Q200.24 43.44 211.12 43.44Q218.16 43.44 222.07999999999998 47.44Q226.0 51.44 226.0 58.480000000000004Q226.0 65.36 222.8 73.6Q219.6 81.84 213.84 90.0Q208.08 98.16 200.24 105.2Q192.4 112.24000000000001 183.12 116.88Q173.84 121.52 163.60000000000002 122.64Q161.2 127.75999999999999 157.51999999999998 135.51999999999998Q153.84 143.28 148.72 151.44Q162.64 154.64 175.04 160.07999999999998Q187.44 165.52 196.95999999999998 172.48000000000002Q206.48 179.44 211.92000000000002 187.36Q217.36 195.28 217.36 203.12Q217.36 210.16 213.84 214.95999999999998Q210.32 219.76 205.84 219.76ZM211.12 51.599999999999994Q204.24 51.599999999999994 198.16 57.599999999999994Q192.07999999999998 63.599999999999994 186.56 73.44Q181.04000000000002 83.28 175.76000000000002 95.28Q170.48000000000002 107.28 165.2 119.12Q174.64 117.84 182.8 113.36Q190.96 108.88 197.68 102.4Q204.4 95.92 209.2 88.56Q214.0 81.2 216.56 74.08Q219.12 66.96 219.12 61.36Q219.12 56.879999999999995 217.2 54.239999999999995Q215.28 51.599999999999994 211.12 51.599999999999994ZM81.52 174.96Q81.52 178.96 85.84 181.92000000000002Q90.16 184.88 98.16 184.88Q110.0 184.88 119.6 177.28Q129.2 169.68 136.72 158.8Q128.24 158.0 119.75999999999999 158.0Q106.64 158.0 98.16 160.64Q89.68 163.28 85.6 167.2Q81.52 171.12 81.52 174.96Z" fill="#d9962a"/></svg><span>Pair <em>&amp;</em> Path</span></a>
    <div class="footer-links">
      <a href="index.php">Home</a>
      <a href="all-posts.php">Trail Log</a>
      <a href="index.php#about">About Us</a>
      <a href="index.php#contact">Write to Us</a>
    </div>
  </div>
  <p class="footer-copy"><span>© <?= date('Y') ?> Pair &amp; Path. Written by two people, on the move.</span><a href="#hero">Back to top ↑</a></p>
</footer>

<!-- Post viewer overlay -->
<div id="post-overlay"><iframe id="post-iframe" src="about:blank" allowfullscreen title="Story viewer"></iframe></div>

<script src="all-posts.js?v=<?= filemtime('all-posts.js') ?>"></script>
</body>
</html>