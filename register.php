<?php
require 'ui.php';
require 'configure.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkToken();
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $contact = trim($_POST['contact_info'] ?? '');
    $password = $_POST['password'] ?? '';
    if ($name === '' || $contact === '' || $password === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)
        || strlen($name) > 100 || strlen($email) > 100 || strlen($contact) > 255) {
        $error = 'Please check your registration details.';
    } else {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare('INSERT INTO users (name,email,password,contact_info) VALUES (?,?,?,?)');
        $stmt->bind_param('ssss', $name, $email, $hash, $contact);
        try {
            $stmt->execute();
            header('Location: login.php?registered=1', true, 303);
            exit;
        } catch (mysqli_sql_exception $e) {
            if ($e->getCode() !== 1062) throw $e;
            $error = 'This email is already registered.';
        }
    }
}
pageStart('Register');
?>
<main class="wrap auth"><div class="panel pad">
<h1>Register</h1>
<?php if (isset($error)): ?><p class="error" role="alert"><?= escape($error) ?></p><?php endif; ?>
<form method="post" action="register.php">
<input type="hidden" name="token" value="<?= $_SESSION['token'] ?>">
<label>Full name<input type="text" name="name" required></label>
<label>Email address<input type="email" name="email" required></label>
<label>Password<input type="password" name="password" required></label>
<label>Phone or address<input type="text" name="contact_info" required></label>
<button class="primary">Register</button></form>
<p>Already registered? <a href="login.php">Login</a></p></div></main>
<?php pageEnd(); ?>
