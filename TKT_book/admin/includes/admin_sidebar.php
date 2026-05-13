<?php
// admin/includes/admin_sidebar.php
$cur = basename($_SERVER['PHP_SELF']);
function anav($file, $label, $cur) {
    $a = $cur === $file ? 'active' : '';
    echo "<a href='/TKT_book/admin/$file' class='admin-nav-item $a'>$label</a>";
}
?>
<aside class="admin-sidebar">
  <div class="admin-nav-label">OVERVIEW</div>
  <?php anav('index.php','⬡ Dashboard',$cur); ?>

  <div class="admin-nav-label">CONTENT</div>
  <?php anav('movies.php','🎬 Movies',$cur); ?>
  <?php anav('shows.php','🕐 Shows',$cur); ?>
  <?php anav('theaters.php','🏛 Theaters',$cur); ?>

  <div class="admin-nav-label">USERS</div>
  <?php anav('users.php','👤 Users',$cur); ?>
  <?php anav('bookings.php','🎟 Bookings',$cur); ?>

  <div class="admin-nav-label">SYSTEM</div>
  <?php anav('offers.php','🏷 Offers',$cur); ?>
  <?php anav('audit.php','📋 Audit Log',$cur); ?>

  <div style="padding:20px;margin-top:auto">
    <a href="/TKT_book/index.php" class="btn btn-outline btn-sm btn-full">← SITE</a>
  </div>
</aside>
