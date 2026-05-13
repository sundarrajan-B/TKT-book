<?php
$page_title    = 'Manage Shows';
$is_admin_page = true;
require_once dirname(__DIR__) . '/includes/auth.php';
require_admin();

if (isset($_GET['delete'])) {
    db()->prepare("DELETE FROM shows WHERE id=?")->execute([(int)$_GET['delete']]);
    audit('DELETE','shows',(int)$_GET['delete']);
    header('Location: shows.php?msg=deleted'); exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $sid  = (int)($_POST['id'] ?? 0);
    $data = [
        (int)$_POST['movie_id'],
        (int)$_POST['screen_id'],
        $_POST['show_date'],
        $_POST['show_time'],
        $_POST['status'],
    ];
    if ($sid) {
        db()->prepare("UPDATE shows SET movie_id=?,screen_id=?,show_date=?,show_time=?,status=? WHERE id=?")->execute([...$data, $sid]);
        audit('UPDATE','shows',$sid);
    } else {
        db()->prepare("INSERT INTO shows (movie_id,screen_id,show_date,show_time,status) VALUES(?,?,?,?,?)")->execute($data);
        audit('INSERT','shows',(int)db()->lastInsertId());
    }
    header('Location: shows.php?msg=saved'); exit;
}

$shows = db()->query("
    SELECT s.*, m.title movie_title, sc.screen_name, th.name theater,
           COUNT(DISTINCT b.id) booking_count
    FROM shows s
    JOIN movies m    ON m.id  = s.movie_id
    JOIN screens sc  ON sc.id = s.screen_id
    JOIN theaters th ON th.id = sc.theater_id
    LEFT JOIN bookings b ON b.show_id = s.id AND b.booking_status = 'confirmed'
    GROUP BY s.id
    ORDER BY s.show_date DESC, s.show_time
")->fetchAll();

$movies  = db()->query("SELECT id,title FROM movies WHERE status IN ('now_showing','coming_soon') ORDER BY title")->fetchAll();
$screens = db()->query("SELECT sc.id, sc.screen_name, th.name theater FROM screens sc JOIN theaters th ON th.id=sc.theater_id ORDER BY th.name, sc.screen_name")->fetchAll();

$edit = null;
if (isset($_GET['edit'])) {
    $e = db()->prepare("SELECT * FROM shows WHERE id=?");
    $e->execute([(int)$_GET['edit']]);
    $edit = $e->fetch();
}

require_once dirname(__DIR__) . '/includes/header.php';
?>

<div class="admin-layout">
<?php require_once __DIR__ . '/includes/admin_sidebar.php'; ?>
<div class="admin-content">

  <div class="flex-between mb-24">
    <div class="admin-page-title">SHOWS MANAGEMENT</div>
    <button class="btn btn-gold btn-sm" onclick="openModal('show-modal')">+ ADD SHOW</button>
  </div>

  <?php if(isset($_GET['msg'])): ?>
    <div class="alert alert-success"><?= htmlspecialchars($_GET['msg']) ?></div>
  <?php endif; ?>

  <div class="card">
    <div class="table-wrap">
      <table class="data-table">
        <thead>
          <tr><th>ID</th><th>MOVIE</th><th>DATE</th><th>TIME</th><th>SCREEN</th><th>BOOKINGS</th><th>STATUS</th><th>ACTIONS</th></tr>
        </thead>
        <tbody>
          <?php foreach($shows as $s): ?>
          <tr>
            <td class="mono small"><?= $s['id'] ?></td>
            <td><?= htmlspecialchars($s['movie_title']) ?></td>
            <td class="mono small"><?= date('D, M j Y', strtotime($s['show_date'])) ?></td>
            <td class="mono small gold"><?= date('h:i A', strtotime($s['show_time'])) ?></td>
            <td class="mono small"><?= htmlspecialchars($s['theater']) ?> — <?= htmlspecialchars($s['screen_name']) ?></td>
            <td class="mono small"><?= $s['booking_count'] ?></td>
            <td>
              <span class="tag <?= $s['status']==='active' ? 'tag-green' : ($s['status']==='housefull' ? 'tag-red' : 'tag-gray') ?>">
                <?= strtoupper($s['status']) ?>
              </span>
            </td>
            <td>
              <a href="shows.php?edit=<?= $s['id'] ?>" class="btn btn-outline btn-sm">EDIT</a>
              <a href="shows.php?delete=<?= $s['id'] ?>" class="btn btn-ghost btn-sm" onclick="return confirm('Delete this show?')">DEL</a>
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
<div class="modal-overlay <?= $edit ? 'open' : '' ?>" id="show-modal">
  <div class="modal-box">
    <div class="modal-header">
      <?= $edit ? 'EDIT SHOW' : 'ADD NEW SHOW' ?>
      <button class="modal-close" onclick="closeModal('show-modal')">✕</button>
    </div>
    <form method="POST">
      <input type="hidden" name="id" value="<?= $edit['id'] ?? '' ?>">
      <div class="modal-body">

        <div class="form-group">
          <label class="form-label">Movie</label>
          <select name="movie_id" class="form-control" required>
            <?php foreach($movies as $mv): ?>
            <option value="<?= $mv['id'] ?>" <?= ($edit['movie_id'] ?? 0) == $mv['id'] ? 'selected' : '' ?>>
              <?= htmlspecialchars($mv['title']) ?>
            </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-group">
          <label class="form-label">Screen</label>
          <select name="screen_id" class="form-control" required>
            <?php foreach($screens as $sc): ?>
            <option value="<?= $sc['id'] ?>" <?= ($edit['screen_id'] ?? 0) == $sc['id'] ? 'selected' : '' ?>>
              <?= htmlspecialchars($sc['theater']) ?> — <?= htmlspecialchars($sc['screen_name']) ?>
            </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px">
          <div class="form-group">
            <label class="form-label">Date</label>
            <input type="date" name="show_date" class="form-control" required value="<?= $edit['show_date'] ?? date('Y-m-d') ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Time</label>
            <input type="time" name="show_time" class="form-control" required value="<?= $edit['show_time'] ?? '10:00' ?>">
          </div>
        </div>

        <div class="form-group">
          <label class="form-label">Status</label>
          <select name="status" class="form-control">
            <option value="active"    <?= ($edit['status'] ?? '') === 'active'    ? 'selected' : '' ?>>Active</option>
            <option value="housefull" <?= ($edit['status'] ?? '') === 'housefull' ? 'selected' : '' ?>>Housefull</option>
            <option value="cancelled" <?= ($edit['status'] ?? '') === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
          </select>
        </div>

      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-ghost" onclick="closeModal('show-modal')">Cancel</button>
        <button type="submit" class="btn btn-gold">SAVE</button>
      </div>
    </form>
  </div>
</div>

<script src="/TKT_book/assets/js/main.js"></script>
<?php if($edit) echo "<script>openModal('show-modal')</script>"; ?>
<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>