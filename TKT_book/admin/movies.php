<?php
$page_title    = 'Manage Movies';
$is_admin_page = true;
require_once dirname(__DIR__) . '/includes/auth.php';
require_admin();

if (isset($_GET['delete'])) {
    db()->prepare("DELETE FROM movies WHERE id=?")->execute([(int)$_GET['delete']]);
    audit('DELETE','movies',(int)$_GET['delete']);
    header('Location: movies.php?msg=deleted'); exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $mid  = (int)($_POST['id'] ?? 0);
    $data = [
        trim($_POST['title']),
        trim($_POST['description']),
        (int)$_POST['genre_id'],
        (int)$_POST['language_id'],
        (int)$_POST['duration_min'],
        (float)$_POST['rating'],
        $_POST['pg_rating'],
        trim($_POST['poster_url']),
        trim($_POST['trailer_url']),
        $_POST['release_date'],
        $_POST['status'],
    ];
    if ($mid) {
        db()->prepare("UPDATE movies SET title=?,description=?,genre_id=?,language_id=?,duration_min=?,rating=?,pg_rating=?,poster_url=?,trailer_url=?,release_date=?,status=? WHERE id=?")->execute([...$data, $mid]);
        audit('UPDATE','movies',$mid);
    } else {
        db()->prepare("INSERT INTO movies (title,description,genre_id,language_id,duration_min,rating,pg_rating,poster_url,trailer_url,release_date,status) VALUES(?,?,?,?,?,?,?,?,?,?,?)")->execute($data);
        audit('INSERT','movies',(int)db()->lastInsertId());
    }
    header('Location: movies.php?msg=saved'); exit;
}

$movies = db()->query("
    SELECT m.*, g.name gname, l.name lname
    FROM movies m
    LEFT JOIN genres g ON g.id = m.genre_id
    LEFT JOIN languages l ON l.id = m.language_id
    ORDER BY m.id DESC
")->fetchAll();

$genres = db()->query("SELECT * FROM genres ORDER BY name")->fetchAll();
$langs  = db()->query("SELECT * FROM languages ORDER BY name")->fetchAll();

$edit = null;
if (isset($_GET['edit'])) {
    $e = db()->prepare("SELECT * FROM movies WHERE id=?");
    $e->execute([(int)$_GET['edit']]);
    $edit = $e->fetch();
}

require_once dirname(__DIR__) . '/includes/header.php';
?>

<div class="admin-layout">
<?php require_once __DIR__ . '/includes/admin_sidebar.php'; ?>
<div class="admin-content">

  <div class="flex-between mb-24">
    <div class="admin-page-title">MOVIES MANAGEMENT</div>
    <button class="btn btn-gold btn-sm" onclick="openModal('movie-modal')">+ ADD MOVIE</button>
  </div>

  <?php if(isset($_GET['msg'])): ?>
    <div class="alert alert-success"><?= htmlspecialchars($_GET['msg']) ?></div>
  <?php endif; ?>

  <div class="card">
    <div class="table-wrap">
      <table class="data-table">
        <thead>
          <tr>
            <th>ID</th><th>POSTER</th><th>TITLE</th><th>GENRE</th>
            <th>LANG</th><th>RATING</th><th>STATUS</th><th>ACTIONS</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach($movies as $m): ?>
          <tr>
            <td class="mono small"><?= $m['id'] ?></td>
            <td><img src="<?= htmlspecialchars($m['poster_url']) ?>" style="width:36px;border-radius:2px"></td>
            <td><?= htmlspecialchars($m['title']) ?></td>
            <td><?= htmlspecialchars($m['gname'] ?? '—') ?></td>
            <td><?= htmlspecialchars($m['lname'] ?? '—') ?></td>
            <td class="mono small gold">★ <?= $m['rating'] ?></td>
            <td>
              <span class="tag <?= $m['status']==='now_showing' ? 'tag-green' : ($m['status']==='coming_soon' ? 'tag-gold' : 'tag-gray') ?>">
                <?= str_replace('_',' ', strtoupper($m['status'])) ?>
              </span>
            </td>
            <td>
              <a href="movies.php?edit=<?= $m['id'] ?>" class="btn btn-outline btn-sm">EDIT</a>
              <a href="movies.php?delete=<?= $m['id'] ?>" class="btn btn-ghost btn-sm" onclick="return confirm('Delete this movie?')">DEL</a>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

</div>
</div>

<!-- MODAL -->
<div class="modal-overlay <?= $edit !== null ? 'open' : '' ?>" id="movie-modal">
  <div class="modal-box" style="max-width:620px">
    <div class="modal-header">
      <?= ($edit && isset($edit['id'])) ? 'EDIT MOVIE' : 'ADD NEW MOVIE' ?>
      <button class="modal-close" onclick="closeModal('movie-modal')">✕</button>
    </div>
    <form method="POST">
      <input type="hidden" name="id" value="<?= $edit['id'] ?? '' ?>">
      <div class="modal-body">
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px">

          <div class="form-group" style="grid-column:1/-1">
            <label class="form-label">Title</label>
            <input type="text" name="title" class="form-control" required value="<?= htmlspecialchars($edit['title'] ?? '') ?>">
          </div>

          <div class="form-group" style="grid-column:1/-1">
            <label class="form-label">Description</label>
            <textarea name="description" class="form-control"><?= htmlspecialchars($edit['description'] ?? '') ?></textarea>
          </div>

          <div class="form-group">
            <label class="form-label">Genre</label>
            <select name="genre_id" class="form-control">
              <?php foreach($genres as $g): ?>
              <option value="<?= $g['id'] ?>" <?= ($edit['genre_id'] ?? 0) == $g['id'] ? 'selected' : '' ?>>
                <?= htmlspecialchars($g['name']) ?>
              </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="form-group">
            <label class="form-label">Language</label>
            <select name="language_id" class="form-control">
              <?php foreach($langs as $l): ?>
              <option value="<?= $l['id'] ?>" <?= ($edit['language_id'] ?? 0) == $l['id'] ? 'selected' : '' ?>>
                <?= htmlspecialchars($l['name']) ?>
              </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="form-group">
            <label class="form-label">Duration (min)</label>
            <input type="number" name="duration_min" class="form-control" value="<?= $edit['duration_min'] ?? 120 ?>">
          </div>

          <div class="form-group">
            <label class="form-label">Rating (0–10)</label>
            <input type="number" step="0.1" min="0" max="10" name="rating" class="form-control" value="<?= $edit['rating'] ?? 7.0 ?>">
          </div>

          <div class="form-group">
            <label class="form-label">PG Rating</label>
            <select name="pg_rating" class="form-control">
              <?php foreach(['U','UA','A','S'] as $pg): ?>
              <option <?= ($edit['pg_rating'] ?? 'UA') === $pg ? 'selected' : '' ?>><?= $pg ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="form-group">
            <label class="form-label">Status</label>
            <select name="status" class="form-control">
              <option value="now_showing" <?= ($edit['status'] ?? '') === 'now_showing' ? 'selected' : '' ?>>Now Showing</option>
              <option value="coming_soon" <?= ($edit['status'] ?? '') === 'coming_soon' ? 'selected' : '' ?>>Coming Soon</option>
              <option value="ended"       <?= ($edit['status'] ?? '') === 'ended'       ? 'selected' : '' ?>>Ended</option>
            </select>
          </div>

          <div class="form-group">
            <label class="form-label">Release Date</label>
            <input type="date" name="release_date" class="form-control" value="<?= $edit['release_date'] ?? date('Y-m-d') ?>">
          </div>

          <div class="form-group" style="grid-column:1/-1">
            <label class="form-label">Poster</label>
            <input type="url" name="poster_url" class="form-control" value="<?= htmlspecialchars($edit['poster_url'] ?? '') ?>" placeholder="https://...">
          </div>

          <div class="form-group" style="grid-column:1/-1">
            <label class="form-label">Trailer URL</label>
            <input type="url" name="trailer_url" class="form-control" value="<?= htmlspecialchars($edit['trailer_url'] ?? '') ?>" placeholder="https://...">
          </div>

        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-ghost" onclick="closeModal('movie-modal')">Cancel</button>
        <button type="submit" class="btn btn-gold">SAVE</button>
      </div>
    </form>
  </div>
</div>

<script src="/TKT_book/assets/js/main.js"></script>
<?php if($edit !== null) echo "<script>openModal('movie-modal')</script>"; ?>
<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>