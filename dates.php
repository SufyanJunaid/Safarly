<?php foreach (['departure'=>'Departure', 'return'=>'Return'] as $key=>$label): ?>
<label class="field <?= $key ?>"><?= icon('date') ?><span><?= $label ?></span>
<input type="date" name="<?= $key ?>" value="<?= escape($dates[$key]) ?>" min="<?= date('Y-m-d') ?>" <?= isset($review) ? 'required' : '' ?>>
</label>
<?php endforeach; ?>
<script>
{
 const form = document.currentScript.closest('form');
 const start = form.elements.departure, end = form.elements.return, today = start.min;
 function updateDates() {
   end.min = start.value || today;
   if (end.value && end.value < end.min) end.value = '';
 }
 start.addEventListener('change', updateDates);
 updateDates();
}
</script>
