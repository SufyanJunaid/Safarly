<section class="panel compare" aria-labelledby="compare-title">
<div class="heading">
<h3 id="compare-title">Compare prices</h3>
<button type="button" id="copy-trip" aria-live="polite">Copy trip details</button>
</div>
<textarea id="trip-summary" aria-label="Trip details" rows="3" readonly hidden><?= escape($tripSummary) ?></textarea>
<p><?= escape($comparisonNote) ?></p>
<div class="partners">
<?php foreach ($links as $provider=>$url): ?>
<a href="<?= escape($url) ?>" target="_blank" rel="noopener noreferrer"><?= escape($provider) ?><span aria-hidden="true">↗</span></a>
<?php endforeach; ?>
</div>
<div class="manual">
<span>Enter trip details manually</span>
<?php foreach ($manual as $provider=>$url): ?>
<a href="<?= escape($url) ?>" target="_blank" rel="noopener noreferrer"><?= escape($provider) ?> &#8599;</a>
<?php endforeach; ?>
</div>
</section>
<script>
document.getElementById('copy-trip').addEventListener('click', async function () {
  const summary = document.getElementById('trip-summary');
  try {
    await navigator.clipboard.writeText(summary.value);
    this.textContent = 'Copied!';
    setTimeout(() => this.textContent = 'Copy trip details', 2200);
  } catch {
    summary.hidden = false;
    summary.focus();
    summary.select();
    this.textContent = 'Select and copy below';
  }
});
</script>