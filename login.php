<?php
require_once __DIR__ . '/helpers.php';

if (current_user()) {
    header('Location: index.php');
    exit;
}

$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $st = db()->prepare('SELECT * FROM users WHERE email = ?');
    $st->execute([$email]);
    $user = $st->fetch();

    if ($user && password_verify($password, $user['password'])) {
        session_regenerate_id(true);
        $_SESSION['user'] = [
            'id'        => (int) $user['id'],
            'name'      => $user['name'],
            'email'     => $user['email'],
            'role'      => $user['role'],
            'dokter_id' => $user['dokter_id'] !== null ? (int) $user['dokter_id'] : null,
        ];
        flash('success', 'Selamat datang, ' . $user['name'] . '!');
        header('Location: index.php');
        exit;
    }
    flash('error', 'Email atau password salah.');
}

$title = 'Login';
require __DIR__ . '/partials/header.php';
?>
<h1>Login Admin</h1>
<form method="post" action="login.php" class="stacked-form">
  <label>Email
    <input type="email" name="email" value="<?= h($email) ?>" required>
  </label>
  <label>Password
    <input type="password" name="password" required>
  </label>
  <button type="submit">Login</button>
</form>
<?php require __DIR__ . '/partials/footer.php'; ?>
