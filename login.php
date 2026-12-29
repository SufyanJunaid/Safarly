<?php
require 'ui.php';
require 'configure.php';

if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkToken();
    $email = trim($_POST['email'] ?? '');
    $stmt = $conn->prepare('SELECT user_id, name, password FROM users WHERE email = ?');
    $stmt->bind_param('s', $email);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    if ($user && password_verify($_POST['password'] ?? '', $user['password'])) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = $user['user_id'];
        $_SESSION['name'] = $user['name'];
        $_SESSION['email'] = $email;
        $next = $_SESSION['after_login'] ?? 'index.php';
        unset($_SESSION['after_login']);
        header('Location: '.$next, true, 303);
        exit;
    }
    $error = 'Invalid email or password.';
}
pageStart('Login');
?>
<main class="wrap auth"><div class="panel pad">
<h1>Login</h1>
<?php if (isset($error)): ?><p class="error" role="alert"><?= escape($error) ?></p><?php endif; ?>
<?php if (isset($_GET['registered'])): ?><p class="notice">Registration successful! Please log in.</p><?php endif; ?>
<?php if (isset($_SESSION['after_login'])): ?><p>Log in to continue with your booking.</p><?php endif; ?>
<form method="post" action="login.php">
<input type="hidden" name="token" value="<?= $_SESSION['token'] ?>">
<label>Email address<input type="email" name="email" required></label>
<label>Password<input type="password" name="password" required></label>
<button class="primary">Login</button></form>
<p>New to Safarly? <a href="register.php">Register</a></p></div></main>
<?php pageEnd(); ?>
