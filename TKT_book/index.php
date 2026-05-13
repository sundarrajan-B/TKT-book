<?php
$page_title = 'Now Showing';
require_once __DIR__ . '/includes/header.php';

// Fetch now-showing movies
$movies = db()->query("
    SELECT m.*, g.name genre_name, l.name lang_name,
           COUNT(DISTINCT s.id) show_count
    FROM movies m
    LEFT JOIN genres g ON g.id = m.genre_id
    LEFT JOIN languages l ON l.id = m.language_id
    LEFT JOIN shows s ON s.movie_id = m.id AND s.show_date >= CURDATE() AND s.status = 'active'
    WHERE m.status IN ('now_showing','coming_soon')
    GROUP BY m.id
    ORDER BY m.status DESC, m.rating DESC
")->fetchAll();

$now     = array_filter($movies, fn($m) => $m['status'] === 'now_showing');
$coming  = array_filter($movies, fn($m) => $m['status'] === 'coming_soon');
?>

<!-- HERO -->
<section class="hero-banner">
  <div class="container">
    <div class="hero-content">
      <div class="hero-label">CineMaster Pro — Graduate Project</div>
      <h1 class="hero-title">Book Your <span>Perfect</span> Cinema Experience</h1>
      <p style="color:var(--muted2);max-width:500px;margin-bottom:28px;line-height:1.7;">
        Premium seats, exclusive shows, real-time booking — all in one place.
        Explore the latest releases and secure your seats today.
      </p>
      <div class="flex gap-12">
        <a href="#now-showing" class="btn btn-gold btn-lg">▶ NOW SHOWING</a>
        <a href="movies.php" class="btn btn-outline btn-lg">ALL MOVIES</a>
      </div>
    </div>
  </div>
</section>

<div class="main-wrap">
  <div class="container">

    <?php if(isset($_GET['msg'])): ?>
      <div class="alert alert-info"><?= htmlspecialchars($_GET['msg']) ?></div>
    <?php endif; ?>

    <!-- NOW SHOWING -->
    <section id="now-showing" class="mt-40">
      <div class="section-head">
        <div class="section-title">NOW SHOWING</div>
        <a href="movies.php?status=now_showing" class="btn btn-ghost btn-sm">VIEW ALL →</a>
      </div>
      <div class="movie-grid">
        <?php foreach($now as $m): ?>
        <div class="movie-card">
          <div class="movie-poster">
            <img src="<?= htmlspecialchars($m['poster_url']) ?>" alt="<?= htmlspecialchars($m['title']) ?>" loading="lazy">
            <span class="movie-badge badge-now">Now Showing</span>
            <span class="movie-rating-badge">★ <?= $m['rating'] ?></span>
          </div>
          <div class="movie-info">
            <div class="movie-title"><?= htmlspecialchars($m['title']) ?></div>
            <div class="movie-meta">
              <span><?= htmlspecialchars($m['genre_name'] ?? '—') ?></span>
              <span class="sep">|</span>
              <span><?= $m['duration_min'] ?>m</span>
              <span class="sep">|</span>
              <span><?= htmlspecialchars($m['lang_name'] ?? '—') ?></span>
            </div>
          </div>
          <div class="movie-actions">
            <a href="movie.php?id=<?= $m['id'] ?>" class="btn btn-outline btn-sm" style="flex:1">INFO</a>
            <?php if($m['show_count'] > 0): ?>
            <a href="movie.php?id=<?= $m['id'] ?>#shows" class="btn btn-gold btn-sm" style="flex:1">BOOK</a>
            <?php else: ?>
            <span class="btn btn-ghost btn-sm" style="flex:1;opacity:.5;cursor:default">NO SHOWS</span>
            <?php endif; ?>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
    </section>

    <!-- COMING SOON -->
    <?php if($coming): ?>
    <section id="coming-soon" class="mt-40">
      <div class="section-head">
        <div class="section-title">COMING SOON</div>
      </div>
      <div class="movie-grid">
        <?php foreach($coming as $m): ?>
        <div class="movie-card">
          <div class="movie-poster">
            <img src="<?= htmlspecialchars($m['poster_url']) ?>" alt="<?= htmlspecialchars($m['title']) ?>" loading="lazy">
            <span class="movie-badge badge-soon">Coming Soon</span>
            <span class="movie-rating-badge">★ <?= $m['rating'] ?></span>
          </div>
          <div class="movie-info">
            <div class="movie-title"><?= htmlspecialchars($m['title']) ?></div>
            <div class="movie-meta">
              <span><?= htmlspecialchars($m['genre_name'] ?? '—') ?></span>
              <span class="sep">|</span>
              <span><?= date('M j', strtotime($m['release_date'])) ?></span>
            </div>
          </div>
          <div class="movie-actions">
            <a href="movie.php?id=<?= $m['id'] ?>" class="btn btn-outline btn-sm" style="flex:1">INFO</a>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
    </section>
    <?php endif; ?>

  </div><!-- /container -->
</div><!-- /main-wrap -->
<script src="/TKT_book/assets/js/main.js"></script>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
