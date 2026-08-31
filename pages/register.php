<?php
$error = '';
$defaultRole = ($_GET['as'] ?? '') === 'vendor' ? 'vendor' : 'student';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $password = $_POST['password'];
    $role = $_POST['role'] === 'vendor' ? 'vendor' : 'student';

    if (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } else {
        $result = register_user($name, $email, $phone, $password, $role);
        if ($result['success']) {
            if ($role === 'vendor') {
                login_user($email, $password);
                flash('success', 'Vendor account created! Please upload your verification documents (House Card, NIDA ID, TIN Certificate) below for admin approval.');
                redirect('vendor_profile');
            } else {
                flash('success', 'Student account created — please sign in.');
                redirect('login');
            }
        } else {
            $error = $result['error'];
        }
    }
}
require __DIR__ . '/../includes/header.php';
?>

<div class="form-card">
  <h2>Create your account</h2>
  <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
  <form method="post">
    <div class="role-toggle">
      <label><input type="radio" name="role" value="student" <?= $defaultRole==='student'?'checked':'' ?>><span>I'm a Student</span></label>
      <label><input type="radio" name="role" value="vendor" <?= $defaultRole==='vendor'?'checked':'' ?>><span>I'm a Vendor</span></label>
    </div>
    <div class="form-group">
      <label>Full name</label>
      <input type="text" name="name" required>
    </div>
    <div class="form-group">
      <label>Email</label>
      <input type="email" name="email" required>
    </div>
    <div class="form-group">
      <label>Phone (mobile money number)</label>
      <input type="text" name="phone" placeholder="07XXXXXXXX" required>
    </div>
    <div class="form-group">
      <label>Password</label>
      <input type="password" name="password" minlength="6" required>
    </div>
    <button class="btn btn-block" type="submit">Create Account</button>
  </form>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
