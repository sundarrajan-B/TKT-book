<?php
// includes/header.php
require_once __DIR__ . '/auth.php';
$page_title = $page_title ?? 'CineMaster Pro';
$is_admin_page = $is_admin_page ?? false;
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($page_title) ?> — CineMaster Pro</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Space+Mono:ital,wght@0,400;0,700;1,400&family=Syne:wght@400;600;700;800&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/TKT_book/assets/css/style.css">
<?php if(isset($extra_css)) echo $extra_css; ?>
</head>
<body class="<?= $is_admin_page ? 'admin-body' : '' ?>">

<!-- ── NAV ─────────────────────────────────────────────── -->
<nav class="topnav">
  <a class="nav-brand" href="/TKT_book/index.php">
    <span class="brand-icon">◈</span>
    <span class="brand-text">CINE<strong>MASTER</strong></span>
    <span class="brand-version">PRO</span>
  </a>

  <ul class="nav-links">
    <li><a href="/TKT_book/index.php" <?= basename($_SERVER['PHP_SELF'])=='index.php'?'class="active"':'' ?>>NOW SHOWING</a></li>
    <li><a href="/TKT_book/movies.php" <?= basename($_SERVER['PHP_SELF'])=='movies.php'?'class="active"':'' ?>>MOVIES</a></li>
    <?php if(is_logged_in()): ?>
    <li><a href="/TKT_book/bookings.php" <?= basename($_SERVER['PHP_SELF'])=='bookings.php'?'class="active"':'' ?>>MY TICKETS</a></li>
    <?php endif; ?>
    <?php if(is_admin()): ?>
    <li><a href="/TKT_book/admin/index.php" class="nav-admin <?= $is_admin_page?'active':'' ?>">⬡ ADMIN</a></li>
    <?php endif; ?>
  </ul>

  <div class="nav-auth">
    <?php if(is_logged_in()): ?>
      <span class="nav-user">◈ <?= htmlspecialchars($_SESSION['user_name']) ?></span>
      <a href="/TKT_book/logout.php" class="btn-nav-ghost">LOGOUT</a>
    <?php else: ?>
      <a href="/TKT_book/login.php" class="btn-nav-ghost">LOGIN</a>
      <a href="/TKT_book/register.php" class="btn-nav-solid">REGISTER</a>
    <?php endif; ?>
  </div>
</nav>
<!-- ── END NAV ──────────────────────────────────────────── -->
