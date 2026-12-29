<div class="flight-options">
<label><input type="radio" name="journey" value="round" <?= $q['journey']!=='oneway'?'checked':'' ?>> Round trip</label>
<label><input type="radio" name="journey" value="oneway" <?= $q['journey']==='oneway'?'checked':'' ?>> One way</label>
<span>1 adult · Economy</span>
<label class="weight"><?= icon('Package') ?> Checked baggage
<select name="kg"><?php foreach(WEIGHTS as $kg): ?>
<option value="<?= $kg ?>" <?= (string)$kg===$q['kg']?'selected':'' ?>><?= $kg ? $kg.' kg' : 'None' ?></option>
<?php endforeach; ?></select></label>
</div>
<div class="airports">
<?php foreach (['origin'=>'From','destination'=>'To'] as $name=>$label): ?>
<?php if ($name==='destination'): ?><button type="button" class="swap" aria-label="Swap airports">⇄</button><?php endif; ?>
<label class="field"><?= icon('pin') ?><span><?= $label ?></span>
<input autocomplete="off" maxlength="120" name="<?= $name ?>" list="<?= $name ?>List" placeholder="City or airport code"
value="<?= escape(isset(airports()[$q[$name]]) ? airportLabel($q[$name]) : $q[$name]) ?>">
<datalist id="<?= $name ?>List"></datalist>
</label>
<?php endforeach; ?>
</div>