<?php
$page_title    = 'Admin Dashboard';
$is_admin_page = true;
require_once dirname(__DIR__) . '/includes/auth.php';
require_admin();
require_once dirname(__DIR__) . '/includes/header.php';

$stats = [
    'movies'   => db()->query("SELECT COUNT(*) FROM movies")->fetchColumn(),
    'bookings' => db()->query("SELECT COUNT(*) FROM bookings WHERE booking_status='confirmed'")->fetchColumn(),
    'revenue'  => db()->query("SELECT COALESCE(SUM(total_amount),0) FROM bookings WHERE payment_status='paid'")->fetchColumn(),
    'users'    => db()->query("SELECT COUNT(*) FROM users WHERE role='user'")->fetchColumn(),
];

$recent = db()->query("
    SELECT b.*, m.title movie_title, u.name user_name
    FROM bookings b
    JOIN shows sh ON sh.id = b.show_id
    JOIN movies m  ON m.id = sh.movie_id
    JOIN users u   ON u.id = b.user_id
    ORDER BY b.booked_at DESC LIMIT 8
")->fetchAll();

$todays = db()->query("
    SELECT s.*, m.title movie_title, sc.screen_name, th.name theater,
           COUNT(bs.id) booked_seats
    FROM shows s
    JOIN movies m    ON m.id  = s.movie_id
    JOIN screens sc  ON sc.id = s.screen_id
    JOIN theaters th ON th.id = sc.theater_id
    LEFT JOIN bookings b        ON b.show_id    = s.id AND b.booking_status = 'confirmed'
    LEFT JOIN booking_seats bs  ON bs.booking_id = b.id
    WHERE s.show_date = CURDATE()
    GROUP BY s.id ORDER BY s.show_time
")->fetchAll();
?>

<div class="admin-layout">
<?php require_once __DIR__ . '/includes/admin_sidebar.php'; ?>
<div class="admin-content">

  <div class="admin-page-title">DASHBOARD — CONTROL TERMINAL</div>

  <div class="stat-grid">
    <div class="stat-card">
      <div class="stat-label">Active Movies</div>
      <div class="stat-value gold"><?= $stats['movies'] ?></div>
    </div>
    <div class="stat-card">
      <div class="stat-label">Confirmed Bookings</div>
      <div class="stat-value"><?= $stats['bookings'] ?></div>
    </div>
    <div class="stat-card">
      <div class="stat-label">Total Revenue</div>
      <div class="stat-value gold">₹<?= number_format($stats['revenue'],0) ?></div>
    </div>
    <div class="stat-card">
      <div class="stat-label">Registered Users</div>
      <div class="stat-value"><?= $stats['users'] ?></div>
    </div>
  </div>

  <div class="grid-2 gap-24">

    <div class="card">
      <div class="card-header">RECENT BOOKINGS</div>
      <div class="table-wrap">
        <table class="data-table">
          <thead>
            <tr><th>REF</th><th>MOVIE</th><th>USER</th><th>AMT</th><th>STATUS</th></tr>
          </thead>
          <tbody>
            <?php foreach($recent as $b): ?>
            <tr>
              <td><span class="mono small gold"><?= substr($b['booking_ref'],0,10) ?></span></td>
              <td><?= htmlspecialchars(substr($b['movie_title'],0,20)) ?></td>
              <td><?= htmlspecialchars($b['user_name']) ?></td>
              <td class="mono small">₹<?= number_format($b['total_amount'],0) ?></td>
              <td>
                <span class="tag <?= $b['booking_status']==='confirmed' ? 'tag-green' : 'tag-red' ?>">
                  <?= strtoupper($b['booking_status']) ?>
                </span>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

    <div class="card">
      <div class="card-header">TODAY'S SHOWS</div>
      <div class="table-wrap">
        <table class="data-table">
          <thead>
            <tr><th>TIME</th><th>MOVIE</th><th>SCREEN</th><th>BOOKED</th></tr>
          </thead>
          <tbody>
            <?php if(empty($todays)): ?>
              <tr>
                <td colspan="4" class="text-center muted mono small" style="padding:20px">
                  No shows today
                </td>
              </tr>
            <?php else: foreach($todays as $s): ?>
              <tr>
                <td class="mono small"><?= date('h:i A', strtotime($s['show_time'])) ?></td>
                <td><?= htmlspecialchars(substr($s['movie_title'],0,20)) ?></td>
                <td class="mono small"><?= htmlspecialchars($s['screen_name']) ?></td>
                <td class="mono small gold"><?= $s['booked_seats'] ?></td>
              </tr>
            <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
    </div>

  </div>

</div>
</div>

<script src="/TKT_book/assets/js/main.js"></script>
<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
