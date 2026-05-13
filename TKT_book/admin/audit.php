<?php
$page_title    = 'Audit Log';
$is_admin_page = true;
require_once dirname(__DIR__) . '/includes/auth.php';
require_admin();

$page   = max(1, (int)($_GET['p'] ?? 1));
$limit  = 50;
$offset = ($page - 1) * $limit;
$total  = db()->query("SELECT COUNT(*) FROM audit_log")->fetchColumn();
$pages  = ceil($total / $limit);

$logs = db()->prepare("
    SELECT al.*, u.name user_name
    FROM audit_log al
    LEFT JOIN users u ON u.id = al.user_id
    ORDER BY al.logged_at DESC
    LIMIT $limit OFFSET $offset
");
$logs->execute();
$logs = $logs->fetchAll();

require_once dirname(__DIR__) . '/includes/header.php';
?>

<div class="admin-layout">
<?php require_once __DIR__ . '/includes/admin_sidebar.php'; ?>
<div class="admin-content">

  <div class="flex-between mb-24">
    <div class="admin-page-title">AUDIT LOG</div>
    <span class="mono small muted"><?= $total ?> total entries</span>
  </div>

  <div class="card">
    <div class="table-wrap">
      <table class="data-table">
        <thead>
          <tr><th>#</th><th>USER</th><th>ACTION</th><th>TABLE</th><th>RECORD</th><th>DETAILS</th><th>IP</th><th>TIME</th></tr>
        </thead>
        <tbody>
          <?php foreach($logs as $l): ?>
          <tr>
            <td class="mono small"><?= $l['id'] ?></td>
            <td><?= htmlspecialchars($l['user_name'] ?? 'Guest') ?></td>
            <td>
              <?php
              $ac = in_array($l['action'], ['DELETE','CANCEL']) ? 'tag-red'
                  : (in_array($l['action'], ['INSERT','BOOK','REGISTER']) ? 'tag-green' : 'tag-gray');
              ?>
              <span class="tag <?= $ac ?>"><?= htmlspecialchars($l['action']) ?></span>
            </td>
            <td class="mono small"><?= htmlspecialchars($l['table_name']) ?></td>
            <td class="mono small gold"><?= $l['record_id'] ?></td>
            <td class="mono small" style="max-width:180px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">
              <?= htmlspecialchars($l['details']) ?>
            </td>
            <td class="mono small"><?= htmlspecialchars($l['ip_address']) ?></td>
            <td class="mono small"><?= date('M j, h:i A', strtotime($l['logged_at'])) ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <?php if($pages > 1): ?>
  <div class="pagination mt-24">
    <?php for($i = 1; $i <= $pages; $i++): ?>
    <a href="?p=<?= $i ?>" class="page-btn <?= $i == $page ? 'active' : '' ?>"><?= $i ?></a>
    <?php endfor; ?>
  </div>
  <?php endif; ?>

</div>
</div>

<script src="/TKT_book/assets/js/main.js"></script>
<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>