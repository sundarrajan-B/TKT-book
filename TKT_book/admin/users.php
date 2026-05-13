<?php
$page_title    = 'Manage Users';
$is_admin_page = true;
require_once dirname(__DIR__) . '/includes/auth.php';
require_admin();

if (isset($_GET['toggle'])) {
    $tid = (int)$_GET['toggle'];
    $cur = db()->prepare("SELECT status FROM users WHERE id=?");
    $cur->execute([$tid]);
    $new = $cur->fetchColumn() === 'active' ? 'banned' : 'active';
    db()->prepare("UPDATE users SET status=? WHERE id=?")->execute([$new, $tid]);
    audit('UPDATE','users',$tid,"status=$new");
    header('Location: users.php?msg=updated'); exit;
}

if (isset($_GET['role'], $_GET['uid'])) {
    $uid  = (int)$_GET['uid'];
    $role = in_array($_GET['role'], ['user','admin']) ? $_GET['role'] : 'user';
    db()->prepare("UPDATE users SET role=? WHERE id=?")->execute([$role, $uid]);
    audit('UPDATE','users',$uid,"role=$role");
    header('Location: users.php?msg=updated'); exit;
}

$users = db()->query("
    SELECT u.*, COUNT(b.id) booking_count
    FROM users u
    LEFT JOIN bookings b ON b.user_id = u.id
    GROUP BY u.id
    ORDER BY u.created_at DESC
")->fetchAll();

require_once dirname(__DIR__) . '/includes/header.php';
?>

<div class="admin-layout">
<?php require_once __DIR__ . '/includes/admin_sidebar.php'; ?>
<div class="admin-content">

  <div class="admin-page-title">USERS MANAGEMENT</div>

  <?php if(isset($_GET['msg'])): ?>
    <div class="alert alert-success"><?= htmlspecialchars($_GET['msg']) ?></div>
  <?php endif; ?>

  <div class="card">
    <div class="table-wrap">
      <table class="data-table">
        <thead>
          <tr><th>ID</th><th>NAME</th><th>EMAIL</th><th>PHONE</th><th>ROLE</th><th>BOOKINGS</th><th>STATUS</th><th>JOINED</th><th>ACTIONS</th></tr>
        </thead>
        <tbody>
          <?php foreach($users as $u): ?>
          <tr>
            <td class="mono small"><?= $u['id'] ?></td>
            <td><?= htmlspecialchars($u['name']) ?></td>
            <td class="mono small"><?= htmlspecialchars($u['email']) ?></td>
            <td class="mono small"><?= htmlspecialchars($u['phone'] ?? '—') ?></td>
            <td>
              <span class="tag <?= $u['role'] === 'admin' ? 'tag-red' : 'tag-gray' ?>">
                <?= strtoupper($u['role']) ?>
              </span>
            </td>
            <td class="mono small gold"><?= $u['booking_count'] ?></td>
            <td>
              <span class="tag <?= $u['status'] === 'active' ? 'tag-green' : 'tag-red' ?>">
                <?= strtoupper($u['status']) ?>
              </span>
            </td>
            <td class="mono small"><?= date('M j Y', strtotime($u['created_at'])) ?></td>
            <td>
              <?php if($u['id'] != $_SESSION['user_id']): ?>
                <a href="users.php?toggle=<?= $u['id'] ?>" class="btn btn-outline btn-sm">
                  <?= $u['status'] === 'active' ? 'BAN' : 'UNBAN' ?>
                </a>
                <?php if($u['role'] === 'user'): ?>
                  <a href="users.php?uid=<?= $u['id'] ?>&role=admin" class="btn btn-ghost btn-sm" onclick="return confirm('Make admin?')">→ADMIN</a>
                <?php else: ?>
                  <a href="users.php?uid=<?= $u['id'] ?>&role=user" class="btn btn-ghost btn-sm" onclick="return confirm('Remove admin?')">→USER</a>
                <?php endif; ?>
              <?php else: ?>
                <span class="mono small muted">YOU</span>
              <?php endif; ?>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

</div>
</div>

<script src="/TKT_book/assets/js/main.js"></script>
<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>