<?php
$page_title    = 'Manage Offers';
$is_admin_page = true;
require_once dirname(__DIR__) . '/includes/auth.php';
require_admin();

if (isset($_GET['delete'])) {
    db()->prepare("DELETE FROM offers WHERE id=?")->execute([(int)$_GET['delete']]);
    audit('DELETE','offers',(int)$_GET['delete']);
    header('Location: offers.php?msg=deleted'); exit;
}

if (isset($_GET['toggle'])) {
    $oid = (int)$_GET['toggle'];
    $cur = db()->prepare("SELECT is_active FROM offers WHERE id=?");
    $cur->execute([$oid]);
    $new = $cur->fetchColumn() ? 0 : 1;
    db()->prepare("UPDATE offers SET is_active=? WHERE id=?")->execute([$new, $oid]);
    header('Location: offers.php?msg=updated'); exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $oid  = (int)($_POST['id'] ?? 0);
    $data = [
        strtoupper(trim($_POST['code'])),
        trim($_POST['description']),
        (float)$_POST['discount_pct'],
        (float)$_POST['max_discount'],
        $_POST['valid_from'],
        $_POST['valid_to'],
        isset($_POST['is_active']) ? 1 : 0,
    ];
    if ($oid) {
        db()->prepare("UPDATE offers SET code=?,description=?,discount_pct=?,max_discount=?,valid_from=?,valid_to=?,is_active=? WHERE id=?")->execute([...$data, $oid]);
        audit('UPDATE','offers',$oid);
    } else {
        db()->prepare("INSERT INTO offers (code,description,discount_pct,max_discount,valid_from,valid_to,is_active) VALUES(?,?,?,?,?,?,?)")->execute($data);
        audit('INSERT','offers',(int)db()->lastInsertId());
    }
    header('Location: offers.php?msg=saved'); exit;
}

$offers = db()->query("SELECT * FROM offers ORDER BY id DESC")->fetchAll();
$edit   = null;
if (isset($_GET['edit'])) {
    $e = db()->prepare("SELECT * FROM offers WHERE id=?");
    $e->execute([(int)$_GET['edit']]);
    $edit = $e->fetch();
}

require_once dirname(__DIR__) . '/includes/header.php';
?>

<div class="admin-layout">
<?php require_once __DIR__ . '/includes/admin_sidebar.php'; ?>
<div class="admin-content">

  <div class="flex-between mb-24">
    <div class="admin-page-title">OFFERS & PROMO CODES</div>
    <button class="btn btn-gold btn-sm" onclick="openModal('offer-modal')">+ ADD OFFER</button>
  </div>

  <?php if(isset($_GET['msg'])): ?>
    <div class="alert alert-success"><?= htmlspecialchars($_GET['msg']) ?></div>
  <?php endif; ?>

  <div class="card">
    <div class="table-wrap">
      <table class="data-table">
        <thead>
          <tr><th>CODE</th><th>DESCRIPTION</th><th>DISCOUNT</th><th>MAX</th><th>VALID UNTIL</th><th>ACTIVE</th><th>ACTIONS</th></tr>
        </thead>
        <tbody>
          <?php foreach($offers as $o): ?>
          <tr>
            <td><span class="mono gold"><?= htmlspecialchars($o['code']) ?></span></td>
            <td><?= htmlspecialchars($o['description']) ?></td>
            <td class="mono small"><?= $o['discount_pct'] ?>%</td>
            <td class="mono small">₹<?= $o['max_discount'] ?></td>
            <td class="mono small"><?= date('M j Y', strtotime($o['valid_to'])) ?></td>
            <td>
              <span class="tag <?= $o['is_active'] ? 'tag-green' : 'tag-red' ?>">
                <?= $o['is_active'] ? 'YES' : 'NO' ?>
              </span>
            </td>
            <td>
              <a href="offers.php?edit=<?= $o['id'] ?>"   class="btn btn-outline btn-sm">EDIT</a>
              <a href="offers.php?toggle=<?= $o['id'] ?>" class="btn btn-ghost btn-sm"><?= $o['is_active'] ? 'DISABLE' : 'ENABLE' ?></a>
              <a href="offers.php?delete=<?= $o['id'] ?>" class="btn btn-ghost btn-sm" onclick="return confirm('Delete this offer?')">DEL</a>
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
<div class="modal-overlay <?= $edit ? 'open' : '' ?>" id="offer-modal">
  <div class="modal-box">
    <div class="modal-header">
      <?= $edit ? 'EDIT OFFER' : 'ADD OFFER' ?>
      <button class="modal-close" onclick="closeModal('offer-modal')">✕</button>
    </div>
    <form method="POST">
      <input type="hidden" name="id" value="<?= $edit['id'] ?? '' ?>">
      <div class="modal-body">
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px">

          <div class="form-group">
            <label class="form-label">Code</label>
            <input type="text" name="code" class="form-control" required value="<?= htmlspecialchars($edit['code'] ?? '') ?>" style="text-transform:uppercase">
          </div>

          <div class="form-group">
            <label class="form-label">Discount %</label>
            <input type="number" step="0.01" name="discount_pct" class="form-control" value="<?= $edit['discount_pct'] ?? 10 ?>">
          </div>

          <div class="form-group" style="grid-column:1/-1">
            <label class="form-label">Description</label>
            <input type="text" name="description" class="form-control" value="<?= htmlspecialchars($edit['description'] ?? '') ?>">
          </div>

          <div class="form-group">
            <label class="form-label">Max Discount (₹)</label>
            <input type="number" name="max_discount" class="form-control" value="<?= $edit['max_discount'] ?? 200 ?>">
          </div>

          <div class="form-group">
            <label class="form-label">Valid From</label>
            <input type="date" name="valid_from" class="form-control" value="<?= $edit['valid_from'] ?? date('Y-m-d') ?>">
          </div>

          <div class="form-group">
            <label class="form-label">Valid To</label>
            <input type="date" name="valid_to" class="form-control" value="<?= $edit['valid_to'] ?? date('Y-12-31') ?>">
          </div>

          <div class="form-group" style="display:flex;align-items:center;gap:8px">
            <input type="checkbox" name="is_active" id="is_active" <?= ($edit['is_active'] ?? 1) ? 'checked' : '' ?>>
            <label for="is_active" class="form-label" style="margin:0">Active</label>
          </div>

        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-ghost" onclick="closeModal('offer-modal')">Cancel</button>
        <button type="submit" class="btn btn-gold">SAVE</button>
      </div>
    </form>
  </div>
</div>

<script src="/TKT_book/assets/js/main.js"></script>
<?php if($edit) echo "<script>openModal('offer-modal')</script>"; ?>
<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>