<?php
$page_title = 'All Movies';
require_once __DIR__ . '/includes/header.php';

$genres = db()->query("SELECT * FROM genres ORDER BY name")->fetchAll();
$langs  = db()->query("SELECT * FROM languages ORDER BY name")->fetchAll();

$where = "WHERE 1=1";
$params = [];
if (!empty($_GET['genre'])) { $where .= " AND m.genre_id=?"; $params[] = $_GET['genre']; }
if (!empty($_GET['lang']))  { $where .= " AND m.language_id=?"; $params[] = $_GET['lang']; }
if (!empty($_GET['status'])){ $where .= " AND m.status=?"; $params[] = $_GET['status']; }
if (!empty($_GET['rating'])){ $where .= " AND m.rating >= ?"; $params[] = $_GET['rating']; }
if (!empty($_GET['q']))     { $where .= " AND m.title LIKE ?"; $params[] = '%'.$_GET['q'].'%'; }

$st = db()->prepare("
    SELECT m.*, g.name genre_name, l.name lang_name
    FROM movies m
    LEFT JOIN genres g ON g.id = m.genre_id
    LEFT JOIN languages l ON l.id = m.language_id
    $where
    ORDER BY m.status DESC, m.rating DESC
");
$st->execute($params);
$movies = $st->fetchAll();
?>
<div class="main-wrap">
<div class="container">

<div class="section-head">
  <div class="section-title">MOVIE CATALOGUE</div>
  <span class="mono small muted" id="movie-count"><?= count($movies) ?></span> <span class="mono small muted"> titles</span>
</div>

<!-- FILTER BAR -->
<div class="filter-bar">
  <div class="filter-group">
    <label class="filter-label">Search</label>
    <input type="text" id="filter-search" class="form-control"
      placeholder="Movie title..." value="<?= htmlspecialchars($_GET['q'] ?? '') ?>"
      oninput="applyFilters()">
  </div>
  <div class="filter-group">
    <label class="filter-label">Genre</label>
    <select id="filter-genre" class="form-control" onchange="applyFilters()">
      <option value="">All Genres</option>
      <?php foreach($genres as $g): ?>
      <option value="<?= $g['name'] ?>" <?= ($_GET['genre'] ?? '') === $g['name'] ? 'selected' : '' ?>><?= htmlspecialchars($g['name']) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="filter-group">
    <label class="filter-label">Language</label>
    <select id="filter-lang" class="form-control" onchange="applyFilters()">
      <option value="">All Languages</option>
      <?php foreach($langs as $l): ?>
      <option value="<?= $l['name'] ?>" <?= ($_GET['lang'] ?? '') === $l['name'] ? 'selected' : '' ?>><?= htmlspecialchars($l['name']) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="filter-group">
    <label class="filter-label">Min Rating</label>
    <select id="filter-rating" class="form-control" onchange="applyFilters()">
      <option value="">Any</option>
      <option value="9">9+</option>
      <option value="8">8+</option>
      <option value="7">7+</option>
      <option value="6">6+</option>
    </select>
  </div>
  <div class="filter-group">
    <label class="filter-label">Status</label>
    <select id="filter-status" class="form-control" onchange="applyFilters()">
      <option value="">All</option>
      <option value="now_showing">Now Showing</option>
      <option value="coming_soon">Coming Soon</option>
    </select>
  </div>
</div>

<!-- GRID -->
<div class="movie-grid" id="movie-grid">
  <?php foreach($movies as $m): ?>
  <div class="movie-card"
       data-genre="<?= htmlspecialchars($m['genre_name'] ?? '') ?>"
       data-lang="<?= htmlspecialchars($m['lang_name'] ?? '') ?>"
       data-rating="<?= $m['rating'] ?>"
       data-status="<?= $m['status'] ?>"
       data-title="<?= htmlspecialchars(strtolower($m['title'])) ?>">
    <div class="movie-poster">
      <img src="<?= htmlspecialchars($m['poster_url']) ?>" alt="<?= htmlspecialchars($m['title']) ?>" loading="lazy">
      <span class="movie-badge <?= $m['status'] === 'now_showing' ? 'badge-now' : 'badge-soon' ?>">
        <?= $m['status'] === 'now_showing' ? 'Now Showing' : 'Coming Soon' ?>
      </span>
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
      <?php if($m['status'] === 'now_showing'): ?>
      <a href="movie.php?id=<?= $m['id'] ?>#shows" class="btn btn-gold btn-sm" style="flex:1">BOOK</a>
      <?php endif; ?>
    </div>
  </div>
  <?php endforeach; ?>
</div>

</div></div>
<script src="/TKT_book/assets/js/main.js"></script>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
