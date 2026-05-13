<?php
$page_title = 'Login';
require_once __DIR__ . '/includes/auth.php';
if (is_logged_in()) { header('Location: index.php'); exit; }

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $r = login_user($_POST['email'] ?? '', $_POST['password'] ?? '');
    if ($r['ok']) {
        $dest = $_GET['redirect'] ?? 'index.php';
        header('Location: /TKT_book/' . ltrim($dest, '/'));
        exit;
    }
    $error = $r['msg'];
}

require_once __DIR__ . '/includes/header.php';
?>
<div class="auth-wrap">
  <div class="auth-box">
    <div class="auth-header">
      <div class="auth-logo">CINE<span>MASTER</span> PRO</div>
      <div class="auth-subtitle">MEMBER LOGIN</div>
    </div>
    <div class="auth-body">
      <?php if($error): ?><div class="alert alert-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
      <?php if(isset($_GET['msg'])): ?><div class="alert alert-info"><?= htmlspecialchars($_GET['msg']) ?></div><?php endif; ?>
      <form method="POST">
        <div class="form-group">
          <label class="form-label">Email</label>
          <input type="email" name="email" class="form-control" required placeholder="you@email.com" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
        </div>
        <div class="form-group">
          <label class="form-label">Password</label>
          <input type="password" name="password" class="form-control" required placeholder="••••••••">
        </div>
        <button type="submit" class="btn btn-gold btn-full">LOGIN</button>
      </form>
      <div class="divider"></div>
      <div class="mono small muted text-center">
        Demo — Admin: admin@tktbook.com / admin123<br>
        User: sundar@tktbook.com / user123
      </div>
    </div>
    <div class="auth-footer">
      No account? <a href="register.php">Register here</a>
    </div>
  </div>
</div>
<script src="/TKT_book/assets/js/main.js"></script>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
