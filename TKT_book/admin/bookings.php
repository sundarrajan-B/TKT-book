<?php
$page_title    = 'All Bookings';
$is_admin_page = true;
require_once dirname(__DIR__) . '/includes/auth.php';
require_admin();

if (isset($_GET['cancel'])) {
    $cid = (int)$_GET['cancel'];
    db()->prepare("UPDATE bookings SET booking_status='cancelled' WHERE id=?")->execute([$cid]);
    audit('UPDATE','bookings',$cid,'status=cancelled');
    header('Location: bookings.php?msg=cancelled'); exit;
}

$bookings = db()->query("
    SELECT b.*, m.title movie_title, u.name user_name, u.email user_email,
           sh.show_date, sh.show_time, th.name theater
    FROM bookings b
    JOIN shows sh    ON sh.id  = b.show_id
    JOIN movies m    ON m.id   = sh.movie_id
    JOIN screens sc  ON sc.id  = sh.screen_id
    JOIN theaters th ON th.id  = sc.theater_id
    JOIN users u     ON u.id   = b.user_id
    ORDER BY b.booked_at DESC
")->fetchAll();

$total_rev = array_sum(array_column(
    array_filter($bookings, fn($b) => $b['payment_status'] === 'paid'),
    'total_amount'
));

require_once dirname(__DIR__) . '/includes/header.php';
?>

<div class="admin-layout">
<?php require_once __DIR__ . '/includes/admin_sidebar.php'; ?>
<div class="admin-content">

  <div class="flex-between mb-16">
    <div class="admin-page-title">ALL BOOKINGS</div>
    <div class="mono small gold">Total Revenue: ₹<?= number_format($total_rev, 2) ?></div>
  </div>

  <?php if(isset($_GET['msg'])): ?>
    <div class="alert alert-success"><?= htmlspecialchars($_GET['msg']) ?></div>
  <?php endif; ?>

  <div class="card">
    <div class="table-wrap">
      <table class="data-table">
        <thead>
          <tr><th>REF</th><th>USER</th><th>MOVIE</th><th>DATE</th><th>SEATS</th><th>AMOUNT</th><th>PAYMENT</th><th>STATUS</th><th>ACTION</th></tr>
        </thead>
        <tbody>
          <?php foreach($bookings as $b): ?>
          <tr>
            <td><span class="mono small gold"><?= htmlspecialchars($b['booking_ref']) ?></span></td>
            <td>
              <div><?= htmlspecialchars($b['user_name']) ?></div>
              <div class="mono small muted"><?= htmlspecialchars($b['user_email']) ?></div>
            </td>
            <td>
              <div><?= htmlspecialchars(substr($b['movie_title'], 0, 22)) ?></div>
              <div class="mono small muted"><?= htmlspecialchars($b['theater']) ?></div>
            </td>
            <td class="mono small">
              <?= date('M j', strtotime($b['show_date'])) ?><br>
              <span class="muted"><?= date('h:i A', strtotime($b['show_time'])) ?></span>
            </td>
            <td class="mono small"><?= $b['total_seats'] ?></td>
            <td class="mono small">₹<?= number_format($b['total_amount'], 2) ?></td>
            <td>
              <span class="tag <?= $b['payment_status'] === 'paid' ? 'tag-green' : 'tag-red' ?>">
                <?= strtoupper($b['payment_status']) ?>
              </span>
            </td>
            <td>
              <span class="tag <?= $b['booking_status'] === 'confirmed' ? 'tag-green' : 'tag-red' ?>">
                <?= strtoupper($b['booking_status']) ?>
              </span>
            </td>
            <td>
              <?php if($b['booking_status'] === 'confirmed'): ?>
                <a href="bookings.php?cancel=<?= $b['id'] ?>" class="btn btn-ghost btn-sm" onclick="return confirm('Cancel this booking?')">CANCEL</a>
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