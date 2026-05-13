<?php
$page_title    = 'Manage Theaters';
$is_admin_page = true;
require_once dirname(__DIR__) . '/includes/auth.php';
require_admin();

if (isset($_GET['delete'])) {
    db()->prepare("DELETE FROM theaters WHERE id=?")->execute([(int)$_GET['delete']]);
    audit('DELETE','theaters',(int)$_GET['delete']);
    header('Location: theaters.php?msg=deleted'); exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tid  = (int)($_POST['id'] ?? 0);
    $data = [
        trim($_POST['name']),
        trim($_POST['location']),
        trim($_POST['city']),
        (int)$_POST['total_screens'],
    ];
    if ($tid) {
        db()->prepare("UPDATE theaters SET name=?,location=?,city=?,total_screens=? WHERE id=?")->execute([...$data, $tid]);
        audit('UPDATE','theaters',$tid);
    } else {
        db()->prepare("INSERT INTO theaters (name,location,city,total_screens) VALUES(?,?,?,?)")->execute($data);
        audit('INSERT','theaters',(int)db()->lastInsertId());
    }
    header('Location: theaters.php?msg=saved'); exit;
}

$theaters = db()->query("
    SELECT t.*, COUNT(sc.id) screen_count
    FROM theaters t
    LEFT JOIN screens sc ON sc.theater_id = t.id
    GROUP BY t.id
    ORDER BY t.name
")->fetchAll();

$edit = null;
if (isset($_GET['edit'])) {
    $e = db()->prepare("SELECT * FROM theaters WHERE id=?");
    $e->execute([(int)$_GET['edit']]);
    $edit = $e->fetch();
}

require_once dirname(__DIR__) . '/includes/header.php';
?>

<div class="admin-layout">
<?php require_once __DIR__ . '/includes/admin_sidebar.php'; ?>
<div class="admin-content">

  <div class="flex-between mb-24">
    <div class="admin-page-title">THEATERS MANAGEMENT</div>
    <button class="btn btn-gold btn-sm" onclick="openModal('th-modal')">+ ADD THEATER</button>
  </div>

  <?php if(isset($_GET['msg'])): ?>
    <div class="alert alert-success"><?= htmlspecialchars($_GET['msg']) ?></div>
  <?php endif; ?>

  <div class="card">
    <div class="table-wrap">
      <table class="data-table">
        <thead>
          <tr><th>ID</th><th>NAME</th><th>LOCATION</th><th>CITY</th><th>SCREENS</th><th>ACTIONS</th></tr>
        </thead>
        <tbody>
          <?php foreach($theaters as $t): ?>
          <tr>
            <td class="mono small"><?= $t['id'] ?></td>
            <td><?= htmlspecialchars($t['name']) ?></td>
            <td><?= htmlspecialchars($t['location']) ?></td>
            <td><?= htmlspecialchars($t['city']) ?></td>
            <td class="mono small gold"><?= $t['screen_count'] ?></td>
            <td>
              <a href="theaters.php?edit=<?= $t['id'] ?>" class="btn btn-outline btn-sm">EDIT</a>
              <a href="theaters.php?delete=<?= $t['id'] ?>" class="btn btn-ghost btn-sm" onclick="return confirm('Delete this theater?')">DEL</a>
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
<div class="modal-overlay <?= $edit ? 'open' : '' ?>" id="th-modal">
  <div class="modal-box">
    <div class="modal-header">
      <?= $edit ? 'EDIT THEATER' : 'ADD THEATER' ?>
      <button class="modal-close" onclick="closeModal('th-modal')">✕</button>
    </div>
    <form method="POST">
      <input type="hidden" name="id" value="<?= $edit['id'] ?? '' ?>">
      <div class="modal-body">

        <div class="form-group">
          <label class="form-label">Name</label>
          <input type="text" name="name" class="form-control" required value="<?= htmlspecialchars($edit['name'] ?? '') ?>">
        </div>

        <div class="form-group">
          <label class="form-label">Location</label>
          <input type="text" name="location" class="form-control" value="<?= htmlspecialchars($edit['location'] ?? '') ?>">
        </div>

        <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px">
          <div class="form-group">
            <label class="form-label">City</label>
            <input type="text" name="city" class="form-control" value="<?= htmlspecialchars($edit['city'] ?? '') ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Total Screens</label>
            <input type="number" name="total_screens" class="form-control" value="<?= htmlspecialchars($edit['total_screens'] ?? '') ?>">
          </div>
        </div>

      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-ghost" onclick="closeModal('th-modal')">Cancel</button>
        <button type="submit" class="btn btn-gold">SAVE</button>
      </div>
    </form>
  </div>
</div>

<script src="/TKT_book/assets/js/main.js"></script>
<?php if($edit) echo "<script>openModal('th-modal')</script>"; ?>
<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>