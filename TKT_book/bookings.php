<?php
$page_title = 'My Tickets';
require_once __DIR__ . '/includes/auth.php';
require_login();

$bookings = db()->prepare("
    SELECT b.*, m.title movie_title, m.poster_url,
           sh.show_date, sh.show_time, th.name theater, sc.screen_name
    FROM bookings b
    JOIN shows sh ON sh.id = b.show_id
    JOIN movies m  ON m.id  = sh.movie_id
    JOIN screens sc ON sc.id = sh.screen_id
    JOIN theaters th ON th.id = sc.theater_id
    WHERE b.user_id = ?
    ORDER BY b.booked_at DESC
");
$bookings->execute([$_SESSION['user_id']]);
$all = $bookings->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>
<div class="main-wrap">
<div class="container">

<div class="section-head mb-24">
  <div class="section-title">MY TICKETS</div>
  <a href="index.php" class="btn btn-gold btn-sm">+ BOOK NEW</a>
</div>

<?php if(empty($all)): ?>
  <div class="card">
    <div class="card-body text-center" style="padding:60px">
      <div style="font-size:40px;margin-bottom:16px">🎬</div>
      <div class="mono small muted">No bookings yet. Book your first ticket!</div>
      <a href="index.php" class="btn btn-gold mt-16">BROWSE MOVIES</a>
    </div>
  </div>
<?php else: ?>
  <div class="table-wrap">
    <table class="data-table">
      <thead>
        <tr>
          <th>REF</th>
          <th>MOVIE</th>
          <th>DATE / TIME</th>
          <th>THEATER</th>
          <th>SEATS</th>
          <th>AMOUNT</th>
          <th>STATUS</th>
          <th>ACTION</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach($all as $b): ?>
        <tr>
          <td><span class="mono small gold"><?= htmlspecialchars($b['booking_ref']) ?></span></td>
          <td>
            <div class="flex gap-12" style="align-items:center">
              <img src="<?= htmlspecialchars($b['poster_url']) ?>" style="width:36px;border-radius:2px">
              <span><?= htmlspecialchars($b['movie_title']) ?></span>
            </div>
          </td>
          <td class="mono small">
            <?= date('D M j', strtotime($b['show_date'])) ?><br>
            <span class="muted"><?= date('h:i A', strtotime($b['show_time'])) ?></span>
          </td>
          <td><?= htmlspecialchars($b['theater']) ?></td>
          <td class="mono small"><?= $b['total_seats'] ?></td>
          <td class="mono small">₹<?= number_format($b['total_amount'],2) ?></td>
          <td>
            <?php
            $s = $b['booking_status'];
            $cls = $s==='confirmed'?'tag-green':($s==='cancelled'?'tag-red':'tag-gray');
            ?>
            <span class="tag <?= $cls ?>"><?= strtoupper($s) ?></span>
          </td>
          <td>
            <a href="ticket.php?ref=<?= $b['booking_ref'] ?>" class="btn btn-outline btn-sm">VIEW</a>
            <button class="btn btn-ghost btn-sm" onclick="printTicket(<?= $b['id'] ?>)">🖨</button>
          </td>
        </tr>
        <!-- Hidden print area -->
        <tr class="hidden" id="print-row-<?= $b['id'] ?>">
          <td colspan="8">
            <div id="print-area-<?= $b['id'] ?>" style="padding:16px">
              <div style="font-family:'Syne',sans-serif;font-size:18px;font-weight:800;border-bottom:2px solid #000;padding-bottom:8px;margin-bottom:12px;display:flex;justify-content:space-between">
                <span>CINEMASTER PRO</span>
                <span style="font-size:13px"><?= htmlspecialchars($b['booking_ref']) ?></span>
              </div>
              <div style="font-size:20px;font-weight:800;margin-bottom:8px"><?= htmlspecialchars($b['movie_title']) ?></div>
              <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:12px;font-size:11px;margin-bottom:12px">
                <div><strong>DATE</strong><br><?= date('D, M j Y', strtotime($b['show_date'])) ?></div>
                <div><strong>TIME</strong><br><?= date('h:i A', strtotime($b['show_time'])) ?></div>
                <div><strong>THEATER</strong><br><?= htmlspecialchars($b['theater']) ?></div>
                <div><strong>SEATS</strong><br><?= $b['total_seats'] ?></div>
                <div><strong>PAID</strong><br>₹<?= number_format($b['total_amount'],2) ?></div>
                <div><strong>STATUS</strong><br><?= strtoupper($b['booking_status']) ?></div>
              </div>
              <div style="text-align:center;border:2px solid #000;padding:10px;font-size:13px;letter-spacing:0.1em;font-weight:700">
                ADMIT <?= $b['total_seats'] ?> PERSON<?= $b['total_seats']>1?'S':'' ?>
              </div>
              <div style="text-align:center;font-size:10px;margin-top:8px;color:#555">
                <?= htmlspecialchars($b['booking_ref']) ?> | Issued <?= date('d M Y', strtotime($b['booked_at'])) ?>
              </div>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>

</div></div>
<script src="/TKT_book/assets/js/main.js"></script>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
