<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';

$id = (int)($_GET['id'] ?? 0);
if (!$id) { header('Location: index.php'); exit; }

$m = db()->prepare("
    SELECT m.*, g.name genre_name, l.name lang_name
    FROM movies m
    LEFT JOIN genres g ON g.id = m.genre_id
    LEFT JOIN languages l ON l.id = m.language_id
    WHERE m.id = ?
");
$m->execute([$id]);
$movie = $m->fetch();
if (!$movie) { header('Location: index.php'); exit; }

// Dates with shows
$dates = db()->prepare("
    SELECT DISTINCT s.show_date, s.id, th.name theater, sc.screen_name
    FROM shows s
    JOIN screens sc ON sc.id = s.screen_id
    JOIN theaters th ON th.id = sc.theater_id
    WHERE s.movie_id = ? AND s.show_date >= CURDATE() AND s.status = 'active'
    ORDER BY s.show_date
");
$dates->execute([$id]);
$show_dates = $dates->fetchAll();

// Group by date
$dates_grouped = [];
foreach ($show_dates as $sd) {
    $dates_grouped[$sd['show_date']] = true;
}
$dates_grouped = array_keys($dates_grouped);

$selected_date = $_GET['date'] ?? ($dates_grouped[0] ?? null);

// Shows on selected date
$shows_on_date = [];
if ($selected_date) {
    $st = db()->prepare("
        SELECT s.*, sc.screen_name, th.name theater, sc.id screen_id
        FROM shows s
        JOIN screens sc ON sc.id = s.screen_id
        JOIN theaters th ON th.id = sc.theater_id
        WHERE s.movie_id = ? AND s.show_date = ? AND s.status != 'cancelled'
        ORDER BY s.show_time
    ");
    $st->execute([$id, $selected_date]);
    $shows_on_date = $st->fetchAll();
}

// Reviews
$revs = db()->prepare("
    SELECT r.*, u.name user_name
    FROM reviews r JOIN users u ON u.id = r.user_id
    WHERE r.movie_id = ? ORDER BY r.created_at DESC LIMIT 5
");
$revs->execute([$id]);
$reviews = $revs->fetchAll();

$page_title = htmlspecialchars($movie['title']);
require_once __DIR__ . '/includes/header.php';
?>

<div class="main-wrap">
<div class="container">

  <!-- MOVIE DETAIL HERO -->
  <div class="flex gap-24 mt-40 mb-40" style="align-items:flex-start">
    <div style="flex-shrink:0;width:220px">
      <img src="<?= htmlspecialchars($movie['poster_url']) ?>"
           alt="<?= htmlspecialchars($movie['title']) ?>"
           style="width:100%;border-radius:4px;border:1px solid var(--border)">
    </div>
    <div style="flex:1">
      <div style="margin-bottom:10px">
        <span class="tag <?= $movie['status']==='now_showing'?'tag-red':'tag-gold' ?>">
          <?= $movie['status']==='now_showing'?'NOW SHOWING':'COMING SOON' ?>
        </span>
        <span class="tag tag-gray" style="margin-left:6px"><?= htmlspecialchars($movie['pg_rating']) ?></span>
      </div>
      <h1 style="font-size:2rem;margin-bottom:8px"><?= htmlspecialchars($movie['title']) ?></h1>
      <div class="flex gap-16 mb-16" style="flex-wrap:wrap">
        <span class="mono small muted"><?= htmlspecialchars($movie['genre_name']??'') ?></span>
        <span class="mono small muted">|</span>
        <span class="mono small muted"><?= $movie['duration_min'] ?> min</span>
        <span class="mono small muted">|</span>
        <span class="mono small muted"><?= htmlspecialchars($movie['lang_name']??'') ?></span>
        <span class="mono small muted">|</span>
        <span class="star">★</span>
        <span class="mono small gold"><?= $movie['rating'] ?>/10</span>
      </div>
      <p style="color:var(--text2);line-height:1.8;max-width:600px;margin-bottom:24px">
        <?= htmlspecialchars($movie['description']) ?>
      </p>
      <div class="flex gap-12">
        <?php if($movie['trailer_url']): ?>
        <a href="<?= htmlspecialchars($movie['trailer_url']) ?>" target="_blank" class="btn btn-outline">▶ TRAILER</a>
        <?php endif; ?>
        <?php if($movie['status']==='now_showing'): ?>
        <a href="#shows" class="btn btn-gold">BOOK TICKETS</a>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- SHOWTIMES -->
  <?php if($movie['status']==='now_showing' && count($shows_on_date)>0): ?>
  <section id="shows">
    <div class="section-head">
      <div class="section-title">SHOWTIMES</div>
    </div>

    <!-- DATE PICKER -->
    <div class="showtime-grid mb-24">
      <?php foreach($dates_grouped as $d): ?>
      <a href="movie.php?id=<?= $id ?>&date=<?= $d ?>#shows"
         class="showtime-btn <?= $d===$selected_date?'selected':'' ?>">
        <?= date('D, M j', strtotime($d)) ?>
      </a>
      <?php endforeach; ?>
    </div>

    <!-- SHOWS -->
    <?php foreach($shows_on_date as $sh): ?>
    <div class="card mb-16">
      <div class="card-body">
        <div class="flex-between">
          <div>
            <div class="mono small gold"><?= htmlspecialchars($sh['theater']) ?> — <?= htmlspecialchars($sh['screen_name']) ?></div>
            <div style="font-family:var(--mono);font-size:22px;font-weight:700;color:var(--text);margin-top:4px">
              <?= date('h:i A', strtotime($sh['show_time'])) ?>
            </div>
          </div>
          <?php if($sh['status']==='housefull'): ?>
          <span class="tag tag-red">HOUSEFULL</span>
          <?php else: ?>
          <?php if(is_logged_in()): ?>
          <a href="booking.php?show=<?= $sh['id'] ?>" class="btn btn-gold">SELECT SEATS</a>
          <?php else: ?>
          <a href="login.php?redirect=booking.php?show=<?= $sh['id'] ?>" class="btn btn-gold">LOGIN TO BOOK</a>
          <?php endif; ?>
          <?php endif; ?>
        </div>
      </div>
    </div>
    <?php endforeach; ?>
  </section>
  <?php endif; ?>

  <!-- REVIEWS -->
  <section class="mt-40 mb-40">
    <div class="section-head">
      <div class="section-title">AUDIENCE REVIEWS</div>
      <?php if(is_logged_in()): ?>
      <button class="btn btn-outline btn-sm" onclick="openModal('review-modal')">+ WRITE REVIEW</button>
      <?php endif; ?>
    </div>

    <?php if(empty($reviews)): ?>
      <p class="muted mono small">No reviews yet. Be the first.</p>
    <?php else: ?>
      <?php foreach($reviews as $r): ?>
      <div class="card mb-12">
        <div class="card-body">
          <div class="flex-between mb-8">
            <span class="mono small"><?= htmlspecialchars($r['user_name']) ?></span>
            <span class="mono small gold">
              <?= str_repeat('★', $r['rating']) ?><?= str_repeat('☆', 5-$r['rating']) ?>
            </span>
          </div>
          <p style="color:var(--text2);line-height:1.7;font-size:13px"><?= nl2br(htmlspecialchars($r['review_text'])) ?></p>
          <div class="mono small muted mt-8"><?= date('M j, Y', strtotime($r['created_at'])) ?></div>
        </div>
      </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </section>

</div></div>

<!-- REVIEW MODAL -->
<div class="modal-overlay" id="review-modal">
  <div class="modal-box">
    <div class="modal-header">
      Write Review — <?= htmlspecialchars($movie['title']) ?>
      <button class="modal-close" onclick="closeModal('review-modal')">✕</button>
    </div>
    <form action="submit_review.php" method="POST">
      <div class="modal-body">
        <input type="hidden" name="movie_id" value="<?= $id ?>">
        <div class="form-group">
          <label class="form-label">Rating</label>
          <select name="rating" class="form-control" required>
            <option value="">Select...</option>
            <?php for($i=5;$i>=1;$i--): ?>
            <option value="<?= $i ?>"><?= str_repeat('★',$i) ?> (<?= $i ?>/5)</option>
            <?php endfor; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Review</label>
          <textarea name="review_text" class="form-control" placeholder="Your thoughts on this movie..." rows="4"></textarea>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-ghost" onclick="closeModal('review-modal')">Cancel</button>
        <button type="submit" class="btn btn-gold">SUBMIT REVIEW</button>
      </div>
    </form>
  </div>
</div>

<script src="/TKT_book/assets/js/main.js"></script>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
