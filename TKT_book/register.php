<?php
$page_title = 'Register';
require_once __DIR__ . '/includes/auth.php';
if (is_logged_in()) { header('Location: index.php'); exit; }

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $r = register_user($_POST['name'], $_POST['email'], $_POST['password'], $_POST['phone'] ?? '');
    if ($r['ok']) {
        login_user($_POST['email'], $_POST['password']);
        header('Location: index.php'); exit;
    }
    $error = $r['msg'];
}

require_once __DIR__ . '/includes/header.php';
?>
<div class="auth-wrap">
  <div class="auth-box">
    <div class="auth-header">
      <div class="auth-logo">CINE<span>MASTER</span> PRO</div>
      <div class="auth-subtitle">CREATE ACCOUNT</div>
    </div>
    <div class="auth-body">
      <?php if($error): ?><div class="alert alert-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
      <form method="POST">
        <div class="form-group">
          <label class="form-label">Full Name</label>
          <input type="text" name="name" class="form-control" required placeholder="Sundar Rajan" value="<?= htmlspecialchars($_POST['name'] ?? '') ?>">
        </div>
        <div class="form-group">
          <label class="form-label">Email</label>
          <input type="email" name="email" class="form-control" required placeholder="you@email.com" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
        </div>
        <div class="form-group">
          <label class="form-label">Phone</label>
          <input type="text" name="phone" class="form-control" placeholder="9876543210" value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>">
        </div>
        <div class="form-group">
          <label class="form-label">Password</label>
          <input type="password" name="password" class="form-control" required placeholder="Create a password">
        </div>
        <button type="submit" class="btn btn-gold btn-full">CREATE ACCOUNT</button>
      </form>
    </div>
    <div class="auth-footer">
      Already registered? <a href="login.php">Login here</a>
    </div>
  </div>
</div>
<script src="/TKT_book/assets/js/main.js"></script>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
