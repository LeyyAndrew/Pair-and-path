<?php session_start(); ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Wander & Camp | Travel Blog</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,700;0,900;1,400;1,700&family=DM+Sans:opsz,wght@9..40,300;9..40,400;9..40,500&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="style.css" />
</head>
<body data-logged="<?php echo isset($_SESSION['user']) ? 'true' : 'false'; ?>">

  <!-- Header -->
  <header id="main-header">
    <a href="#home" class="logo">
      <span class="logo-icon">⛺</span>
      <span class="logo-text">Pair <em>&</em> Path</span>
    </a>
    <nav>
      <ul>
        <li><a href="#home" class="active">Home</a></li>
        <li><a href="#blog">Blog</a></li>
        <li><a href="#about">About</a></li>
        <li><a href="#contact">Contact</a></li>
      </ul>
    </nav>
   <div class="header-actions">
  <div class="header-actions">

  <?php if(isset($_SESSION['user'])): ?>
      <?php if(isset($_SESSION['user']) && $_SESSION['role'] !== 'admin'): ?>
  <a href="dashboard.php" class="btn-login">ACCOUNT</a>
<?php endif; ?>

    <span style="color:white; font-size:12px;">
      <?php echo $_SESSION['user']; ?>
    </span>

    <?php if(isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
      <a href="admin.php" class="btn-register">Admin</a>
    <?php endif; ?>

    <a href="logout.php" class="btn-login">Logout</a>

  <?php else: ?>

    <a href="#" class="btn-login" id="login-btn">Log In</a>
    <a href="#" class="btn-register" id="register-btn">Register</a>

  <?php endif; ?>

</div>
</div> 


    </div>
    <button class="menu-toggle" id="menu-toggle" aria-label="Toggle menu">
      <span></span><span></span><span></span>
    </button>
  </header>

  <!-- Hero Section -->
  <section class="hero" id="home">
    <div class="hero-bg" id="hero-bg"></div>
    <div class="hero-overlay"></div>
    <div class="hero-content">
      <p class="hero-eyebrow">Our Outdoor Journey Starts Here</p>
      <h1 class="hero-title">
        Explore<br>
        <em>Nature.</em><br>
        Find Adventure.
      </h1>
      <p class="hero-sub">Travel stories, camping tips, and guides to inspire your next outdoor escape.</p>
      <div class="hero-actions">
        <a href="#blog" class="btn btn-primary">Read the Blog</a>
        <a href="#about" class="btn btn-ghost">Our Story</a>
      </div>
    </div>
    <div class="hero-scroll-hint">
      <span>Scroll</span>
      <div class="scroll-line"></div>
    </div>
    <div class="hero-badge">
      <span>Est.</span>
      <strong>2025</strong>
    </div>
  </section>


  <section class="blog-section" id="blog">
  <div class="section-header reveal">
    <div>
      <p class="section-label">Field Notes</p>
      <h2 class="section-title">Latest Posts</h2>
    </div>
    <a href="all-posts.php" class="btn btn-dark" style="font-size:0.75rem; padding: 0.7rem 1.4rem;">View All</a>
  </div>

<?php
include "config.php";
$featured = $conn->query("SELECT * FROM uploads WHERE featured = 1 LIMIT 1");
$data = $featured->fetch_assoc();
?>

<?php if ($data): ?>

<article class="featured-post reveal">
  <div class="featured-img">
    <img src="uploads/<?= $data['file_name'] ?>" 
         onerror="this.src='https://via.placeholder.com/600x400?text=No+Image';">
    <span class="featured-tag">Featured</span>
  </div>

  <div class="featured-body">
    <p class="featured-eyebrow">Admin Post</p>
    <h3 class="featured-title"><?= htmlspecialchars($data['title']) ?></h3>
    <p class="featured-excerpt"><?= htmlspecialchars($data['description']) ?></p>
  </div>
</article>

<?php endif; ?>

<!-- ✅ DYNAMIC BLOG GRID -->
<div class="blog-grid">

<?php
$posts = $conn->query("SELECT * FROM uploads ORDER BY id DESC");

if ($posts->num_rows > 0):
  while($row = $posts->fetch_assoc()):
?>

  <article class="blog-card reveal">
    <div class="blog-card-img">
      <?php
$file = $row['file_name'];
$ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
?>

<?php if(in_array($ext, ['mp4','webm'])): ?>

  <video width="100%" controls>
    <source src="uploads/<?= $file ?>" type="video/<?= $ext ?>">
  </video>

<?php else: ?>

  <img src="uploads/<?= $file ?>" 
       onerror="this.src='https://via.placeholder.com/600x400?text=No+Image';">

<?php endif; ?>
      <span class="card-category">Post</span>
    </div>

    <div class="card-content">
      <p class="card-meta">
        <?= date("M d, Y", strtotime($row['uploaded_at'])) ?>
      </p>

      <h3><?= htmlspecialchars($row['title']) ?></h3>

      <p><?= htmlspecialchars(substr($row['description'], 0, 80)) ?>...</p>

      <a href="post.php?id=<?= $row['id'] ?>" class="read-more">Read More</a>
    </div>
  </article>

<?php
  endwhile;
else:
?>

  <p>No posts yet.</p>

<?php endif; ?>

</div>
</section>



  <!-- About Section -->
  <section class="about" id="about">
    <div class="about-inner">
      <div class="about-image">
        <img src="https://images.unsplash.com/photo-1455763916899-e8b50eca9967?auto=format&fit=crop&w=900&q=80" alt="Campfire in the wild">
      </div>
      <div class="about-content reveal">
        <p class="section-label">Who We Are</p>
        <h2 class="section-title">About Pair &amp; Path</h2>
        <p class="about-text">
          Pair &amp; Path is a travel and outdoor adventure blog created by enthusiasts who love exploring the wild.
          Our mission is to share authentic travel stories, practical camping tips, and guides to inspire your next trip into the unknown.
        </p>
        <div class="about-stats">
          <div class="stat-item">
            <div class="stat-number">120+</div>
            <div class="stat-label">Stories</div>
          </div>
          <div class="stat-item">
            <div class="stat-number">38</div>
            <div class="stat-label">Countries</div>
          </div>
          <div class="stat-item">
            <div class="stat-number">12K</div>
            <div class="stat-label">Readers</div>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- Contact Section -->
<section class="contact" id="contact">
  <div class="contact-inner">

    <!-- LEFT SIDE -->
    <div class="contact-info reveal">
      <p class="section-label">Say Hello</p>
      <h2 class="section-title">FEEDBACK</h2>

      <p class="contact-tagline">
        Have a story to share, a collaboration in mind, or just want to talk about the outdoors? We'd love to hear from you.
      </p>

      <div class="contact-detail">
        <div class="contact-detail-icon">✉</div>
        <span>your@email.com</span>
      </div>

      <div class="contact-detail">
        <div class="contact-detail-icon">📍</div>
        <span>The Great Outdoors, Earth</span>
      </div>
    </div>

    <!-- RIGHT SIDE (FORM) -->
    <div class="reveal">

      <form method="POST" action="send_message.php" id="contact-form">

        <div class="form-group">
          <label>Your Name</label>
          <input type="text" name="name" placeholder="lei Explorer" required>
        </div>

        <div class="form-group">
          <label>Email Address</label>
          <input type="email" name="email" placeholder="leiexample.com" required>
        </div>

        <div class="form-group">
          <label>Message</label>
          <textarea name="message" rows="5" placeholder="Tell us what's on your mind…" required></textarea>
        </div>

        <button type="submit" class="btn-primary">SEND MESSAGE →</button>

      </form>

      <!-- SUCCESS MESSAGE -->
      <?php if(isset($_GET['sent'])): ?>
        <div class="form-success">
          <div class="success-icon">🌿</div>
          <div class="success-title">Message sent!</div>
          <p class="success-text">
            Thanks for reaching out. We'll get back to you on the trail.
          </p>
        </div>
      <?php endif; ?>

    </div>

  </div>
</section>

  <!-- Footer -->
  <footer>
    <div class="footer-inner">
      <div class="footer-logo">Wander <em>&</em> Camp</div>
      <div class="footer-links">
        <a href="#home">Home</a>
        <a href="#blog">Blog</a>
        <a href="#about">About</a>
        <a href="#contact">Contact</a>
      </div>
    </div>
    <p class="footer-copy">© 2025 Wander &amp; Camp — Travel Blog. All rights reserved.</p>
  </footer>


  <!-- Login Modal -->
  <div class="modal-backdrop" id="login-modal">
    <div class="modal">
      <div class="modal-header">
        <button class="modal-close" data-close="login-modal">✕</button>
        <p class="modal-eyebrow">Wander &amp; Camp</p>
        <h2 class="modal-title">Welcome <em>back</em></h2>
        <p class="modal-sub">Log in to continue your adventure</p>
      </div>
      <div class="modal-body">
        <form class="modal-form" method="POST" id="login-form" action="login.php">
          <div class="form-group">
            <label for="login-email">Email Address</label>
            <input type="email" name="email" id="login-email" placeholder="lei@example.com" required>
          </div>
          <div class="form-group">
            <label for="login-password">Password</label>
            <input type="password" name="password"   id="login-password" placeholder="••••••••" required>
          </div>
          <div class="modal-options">
            <label class="checkbox-label">
              <input type="checkbox"> Remember me
            </label>
            <a href="forgot_password.php" class="forgot-link">Forgot password?</a>
          </div>
          <button type="submit" class="btn btn-primary modal-btn">Log In →</button>
        </form>
        <p class="modal-footer-text">
          Don't have an account?
          <a href="#" class="modal-link modal-switch" data-open="register-modal" data-close="login-modal">Register here</a>
        </p>
      </div>
    </div>
  </div>

  <!-- Register Modal -->
  <div class="modal-backdrop" id="register-modal">
    <div class="modal">
      <div class="modal-header">
        <button class="modal-close" data-close="register-modal">✕</button>
        <p class="modal-eyebrow">Wander &amp; Camp</p>
        <h2 class="modal-title">Join the <em>adventure</em></h2>
        <p class="modal-sub">Create your free account and start exploring</p>
      </div>
      <div class="modal-body">
        <form class="modal-form" id="register-form" method="POST" action="register.php" autocomplete="off">
          <div class="form-group">
            <label for="reg-name">Full Name</label>
            <input type="text" name="name" id="reg-name" placeholder="Lei Explorer" required>
          </div>
          <div class="form-group">
            <label for="reg-email">Email Address</label>
            <input type="email" name="email" id="reg-email" placeholder="Lei@example.com" autocomplete="off" required>
          </div>
          <div class="form-group">
            <label for="reg-password">Password</label>
            <input type="password" name="password" id="reg-password" placeholder="Choose a strong password" required>
          </div>
          <button type="submit" class="btn btn-primary modal-btn">Create Account →</button>
        </form>
        <p class="modal-footer-text">
          Already have an account?
          <a href="#" class="modal-link modal-switch" data-open="login-modal" data-close="register-modal">Log in here</a>
        </p>
      </div>
    </div>
  </div>

  <script src="script.js"></script>

  <!-- ══ POST VIEWER OVERLAY ══ -->
  <div id="post-overlay" style="
    display: none;
    position: fixed; inset: 0; z-index: 9999;
    background: rgba(6, 14, 8, 0.72);
    backdrop-filter: blur(6px);
    -webkit-backdrop-filter: blur(6px);
    align-items: center;
    justify-content: center;
  ">
    <iframe
      id="post-iframe"
      src=""
      style="
        width: min(96vw, 1060px);
        height: min(92vh, 680px);
        border: none;
        border-radius: 20px;
        box-shadow:
          0 0 0 1.5px rgba(255,255,255,0.35),
          0 0 40px rgba(255,255,255,0.08),
          0 32px 80px rgba(0,0,0,0.65),
          0 8px 32px rgba(0,0,0,0.3);
        background: transparent;
        display: block;
        opacity: 0;
        transform: scale(0.9) translateY(24px);
        transition: opacity 0.38s cubic-bezier(0.16,1,0.3,1), transform 0.38s cubic-bezier(0.16,1,0.3,1);
      "
      allowfullscreen
    ></iframe>
  </div>

  <style>
    #post-overlay.active { display: flex !important; }
    body.overlay-open { overflow: hidden; }
  </style>

  <script>
    // Intercept all "Read More" links to open in overlay
    document.addEventListener('click', function(e) {
      const link = e.target.closest('a.read-more');
      if (!link) return;
      e.preventDefault();
      openPostOverlay(link.href);
    });

    function openPostOverlay(url) {
      const overlay = document.getElementById('post-overlay');
      const iframe  = document.getElementById('post-iframe');

      iframe.style.opacity = '0';
      iframe.style.transform = 'scale(0.9) translateY(24px)';
      iframe.src = url;

      overlay.style.display = 'flex';
      document.body.classList.add('overlay-open');

      iframe.onload = function() {
        requestAnimationFrame(() => {
          iframe.style.opacity = '1';
          iframe.style.transform = 'scale(1) translateY(0)';
        });
      };
    }

    function closePostOverlay() {
      const overlay = document.getElementById('post-overlay');
      const iframe  = document.getElementById('post-iframe');

      iframe.style.opacity = '0';
      iframe.style.transform = 'scale(0.9) translateY(24px)';

      setTimeout(() => {
        overlay.style.display = 'none';
        iframe.src = '';
        document.body.classList.remove('overlay-open');
      }, 320);
    }

    // Close when clicking dark backdrop
    document.getElementById('post-overlay').addEventListener('click', function(e) {
      if (e.target === this) closePostOverlay();
    });

    // Listen for close message from post.php iframe
    window.addEventListener('message', function(e) {
      if (e.data === 'closePostModal') closePostOverlay();
    });

    // ESC closes overlay
    document.addEventListener('keydown', function(e) {
      if (e.key === 'Escape') {
        const overlay = document.getElementById('post-overlay');
        if (overlay.style.display === 'flex') closePostOverlay();
      }
    });
  </script>

</body>
</html>