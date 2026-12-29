<form class="panel finder" action="destinations.php">
<div class="tabs">
<?php foreach ($types as $key=>$label): ?>
<label><input type="radio" name="type" value="<?= $key ?>" <?= $type === $key ? 'checked' : '' ?>><span><?= icon($key) ?><?= $label ?></span></label>
<?php endforeach; ?>
</div>
<input type="hidden" name="token" value="<?= $_SESSION['token'] ?>" disabled>
<?php require 'flight-fields.php'; ?>
<?php require 'hotel-fields.php'; ?>
<div class="fields">
<label class="field stay-city"><?= icon('pin') ?><span>Where are you going?</span>
<input name="location" list="hotel-cities" maxlength="160" placeholder="City, area or hotel" value="<?= escape(inputValue('location')) ?>" disabled>
<datalist id="hotel-cities">
<?php foreach (array_unique(array_merge(['Karachi','Lahore','Islamabad','Murree','Skardu','Hunza','Dubai','Makkah','London'],array_keys($cities))) as $place): ?>
<option value="<?= escape($place) ?>"></option>
<?php endforeach; ?>
</datalist></label>
<label class="field catalog-city"><?= icon('pin') ?><span>Destination</span>
<select name="city"><option value="">Anywhere</option>
<?php foreach ($cities as $city=>$kind): ?>
<option data-type="<?= escape($kind) ?>" <?= $city === $selected ? 'selected' : '' ?>><?= escape($city) ?></option>
<?php endforeach; ?>
</select></label>
<?php require 'dates.php'; ?>
<button class="primary"><?= icon('search') ?> Search</button>
</div>
</form>
<script src="flight-search.js"></script>