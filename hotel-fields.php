<?php
$roomFields = ['rooms'=>['Rooms',1,4,1],'adults'=>['Adults',1,8,2],'children'=>['Children',0,4,0]];
$ages = is_array($_GET['ages'] ?? null) ? $_GET['ages'] : [];
?>
<div class="hotel-options">
<?php foreach ($roomFields as $name=>[$label,$min,$max,$default]): ?>
<label><?= $label ?>
<select name="<?= $name ?>" disabled>
<?php for ($i=$min;$i<=$max;$i++): ?>
<option <?= (inputValue($name) ?: $default)==$i?'selected':'' ?>><?= $i ?></option>
<?php endfor; ?>
</select></label>
<?php endforeach; ?>
<output id="night-count"></output>
</div>
<div class="child-ages">
<?php for ($i=0;$i<4;$i++): ?>
<label hidden>Child <?= $i+1 ?> age
<select name="ages[]" required disabled>
<option value="">Age</option>
<?php for ($j=0;$j<=17;$j++): ?>
<option <?= ($ages[$i] ?? '')===(string)$j?'selected':'' ?>><?= $j ?></option>
<?php endfor; ?>
</select></label>
<?php endfor; ?>
</div>