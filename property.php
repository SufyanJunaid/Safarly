<?php
require 'ui.php';
require 'configure.php';
require 'property-lib.php';
$item=findProperty($conn,(int)inputValue('id'));
if (!$item) {
    header('Location: index.php?type=Hotel');
    exit;
}
$dates=tripDates();
$review=true;
pageStart($item['title']);
?>
<main class="wrap content property-page">
<a href="index.php?type=Hotel">← Browse stays</a>
<section class="panel property-layout">
<div>
<div class="property-photo"><?= propertyPhoto($item) ?></div>
<div class="pad">
<h1><?= escape($item['title']) ?></h1>
<p><?= escape($item['category'].' · '.$item['area'].', '.$item['city']) ?> · Up to <?= (int)$item['capacity'] ?> guests per unit</p>
<div class="amenities"><?php foreach(explode(', ',$item['amenities']) as $feature): ?><span>✓ <?= escape($feature) ?></span><?php endforeach; ?></div>
</div></div>
<form class="pad review hotel-mode" action="hotels.php" id="estimate">
<h2><?= money($item['nightly_usd']) ?> per night</h2>
<p>Sample property · Rate per unit, before taxes and fees.</p>
<input type="hidden" name="property" value="<?= $item['property_id'] ?>">
<input type="hidden" name="location" value="<?= escape($item['city']) ?>">
<?php require 'hotel-fields.php'; ?>
<div class="fields"><?php require 'dates.php'; ?></div>
<p id="subtotal" aria-live="polite"></p>
<button class="primary">Review stay <?= icon('arrow') ?></button>
</form></section>
<?php providerShortcuts(); ?>
</main>
<script>
const form=document.querySelector('#estimate'), f=form.elements;
form.querySelector('.departure span').textContent='Check-in';
form.querySelector('.return span').textContent='Check-out';
for(const input of [f.rooms,f.adults,f.children]) input.disabled=false;
function recalculate() {
  form.querySelectorAll('.child-ages select').forEach((select,i)=>{
    select.disabled=select.parentElement.hidden=i>=Number(f.children.value);
  });
  const units=Number(f.rooms.value), adults=Number(f.adults.value);
  const guests=adults+Number(f.children.value);
  f.return.min=new Date((f.departure.valueAsNumber || Date.parse(f.departure.min))+86400000).toISOString().slice(0,10);
  if (f.return.value && f.return.value<f.return.min) f.return.value='';
  const nights=(f.return.valueAsNumber-f.departure.valueAsNumber)/86400000;
  const error=adults<units?'Select at least one adult per room.':guests>units*<?= (int)$item['capacity'] ?>?'Add rooms for this many guests.':'';
  f.rooms.setCustomValidity(error);
  const rate=<?= (int)$item['nightly_usd'] ?>;
  document.querySelector('#subtotal').textContent=error || (nights>0?
    formatPrice(rate)+' × '+units+(units===1?' unit':' units')+' × '+nights+(nights===1?' night':' nights')+' = '+formatPrice(rate*units*nights):'Choose your dates to see the estimated total.');
}
form.addEventListener('change',recalculate);
document.addEventListener('currencychange',recalculate);
recalculate();
</script>
<?php pageEnd(); ?>
