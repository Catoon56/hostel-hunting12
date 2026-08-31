<?php
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $result = login_user(trim($_POST['email']), $_POST['password']);
    if ($result['success']) {
        $role = $result['user']['role'];
        if ($role === 'vendor' && $result['user']['status'] !== 'active') {
            flash('success', 'Your vendor registration is awaiting administrator approval. We will notify you once approved.');
            redirect('home');
        }
        redirect($role === 'vendor' ? 'vendor_dashboard' : ($role === 'admin' ? 'admin_dashboard' : 'student_dashboard'));
    } else {
        $error = $result['error'];
    }
}
require __DIR__ . '/../includes/header.php';
?>

<div class="form-card">
  <h2>Sign in</h2>
  <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
  <form method="post">
    <div class="form-group">
      <label>Email</label>
      <input type="email" name="email" required>
    </div>
    <div class="form-group">
      <label>Password</label>
      <input type="password" name="password" required>
    </div>
    <button class="btn btn-block" type="submit">Sign in</button>
  </form>
  <p style="margin-top:14px;font-size:13px;">No account? <a href="index.php?page=register" style="color:var(--orange);font-weight:600;">Register here</a></p>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
