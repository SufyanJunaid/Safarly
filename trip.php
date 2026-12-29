<?php
require 'flights_lib.php';
require 'configure.php';
$id = (int)inputValue('id');
$stmt = $conn->prepare('SELECT destination,type,price FROM travel WHERE travel_id=?');
$stmt->bind_param('i',$id);
$stmt->execute();
$trip = $stmt->get_result()->fetch_assoc();
if (!$trip) {
    header('Location: destinations.php');
    exit;
}
$dates = tripDates();
if ($trip['type']==='Flight') {
    header('Location: index.php?'.http_build_query(['type'=>'Flight','destination'=>CITY_CODES[$trip['destination']] ?? '']+$dates));
    exit;
}
if ($trip['type']==='Hotel') {
    header('Location: index.php?'.http_build_query(['type'=>'Hotel','location'=>$trip['destination']]+$dates));
    exit;
}
$review = true;
pageStart('Review trip');
?>
<main class="wrap narrow">
<a href="destinations.php">← All destinations</a>
<h1>Review your trip</h1>
<div class="panel review">
<?php if ($image = photo($trip['destination'])): ?><div class="banner"><?= $image ?></div><?php endif; ?>
<div class="pad">
<div class="heading"><h2><?= escape($trip['destination']) ?></h2><strong><?= money($trip['price']) ?></strong></div>
<p><?= escape($trip['type']) ?> · Estimated catalog price</p>
<form action="book.php" method="post">
<input type="hidden" name="token" value="<?= $_SESSION['token'] ?>">
<input type="hidden" name="travel_id" value="<?= $id ?>">
<div class="fields"><?php require 'dates.php'; ?></div>
<p>Your request will stay pending until availability is confirmed.</p>
<button class="primary"><?= isset($_SESSION['user_id']) ? 'Request booking' : 'Log in to continue' ?> <?= icon('arrow') ?></button>
</form>
</div></div></main>
<?php pageEnd(); ?>
