<div class="account">
<?php currencyPicker(); ?>
<?php if (isset($_SESSION['user_id'])): ?>
<a href="book.php"><?= icon('user') ?><span><?= escape($_SESSION['name']) ?></span></a>
<form method="post" action="logout.php">
<input type="hidden" name="token" value="<?= $_SESSION['token'] ?>">
<button class="outline">Log out</button></form>
<?php else: ?>
<a href="login.php"><?= icon('user') ?> Login</a>
<a class="outline" href="register.php">Register</a>
<?php endif; ?>
</div>
