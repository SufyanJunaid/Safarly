<?php
require 'flights_lib.php';
require 'configure.php';
require 'property-lib.php';
$results = $results ?? false;
$types = ['Flight'=>'Flights','Hotel'=>'Hotels','Package'=>'Packages','All'=>'All trips'];
$type = isset($types[inputValue('type')]) ? inputValue('type') : ($results ? 'All' : 'Flight');
$dates = tripDates();
$q = flightParams($_GET + ['journey'=>'round','kg'=>'0']);
$trips = $conn->query('SELECT travel_id,destination,type,price FROM travel ORDER BY destination,price')->fetch_all(MYSQLI_ASSOC);
$cities = array_column($trips,'type','destination');
$selected = inputValue('city');
pageStart($results ? 'Destinations' : 'Home');
?>
<main>
<div class="hero <?= $results ? 'compact' : '' ?>"><div class="wrap">
<?php if (!$results): ?>
<div class="intro">
<div class="intro-copy">
<h1>Find your next <span>adventure.</span></h1>
<p>Explore flights, hotels and packages in one place.</p>
</div>
<div class="sky-scene">
<?php readfile(__DIR__.'/assets/sky.svg'); ?>
<a class="cloud-card dubai" href="index.php?type=Flight&amp;destination=DXB" data-tab="Flight" data-place="Dubai (DXB)" aria-label="Find flights to Dubai">
<span class="floating-city"><?= photo('Dubai') ?>Dubai</span></a>
<a class="cloud-card london" href="index.php?type=Hotel&amp;location=London" data-tab="Hotel" data-place="London" aria-label="Find hotels in London">
<span class="floating-city"><?= photo('London') ?>London</span></a>
<a class="cloud-card tokyo" href="destinations.php?type=Package&amp;city=Tokyo" data-tab="Package" data-place="Tokyo" aria-label="Find Tokyo packages">
<span class="floating-city"><?= photo('Tokyo') ?>Tokyo</span></a>
</div>
<button class="motion-switch" type="button" hidden aria-label="Pause animations" title="Pause animations"></button>
</div>
<?php endif; ?>
<?php require 'search.php'; ?>
<?php if ($type==='Hotel' && inputValue('expired')): ?><p class="error">This stay expired or was already submitted. Please search again.</p><?php endif; ?>
</div></div>
<section class="wrap content">
<?php if (!$results): ?>
<div class="hotel-home"><?php providerShortcuts(); propertyCatalog($conn); ?></div>
<div class="travel-home">
<div class="heading"><h2>Popular destinations</h2><a href="destinations.php">View all <?= icon('arrow') ?></a></div>
<div class="cards">
<?php $featured = ['Paris','Dubai','Maldives','London','Istanbul','Tokyo','New York','Rome'];
foreach ($featured as $city):
    $index = array_search($city,array_column($trips,'destination'),true);
    if ($index === false) continue;
    $trip = $trips[$index]; ?>
<a class="card" href="trip.php?id=<?= (int)$trip['travel_id'] ?>">
<div class="picture"><?= photo($city) ?><span class="tag"><?= icon($trip['type']) ?><?= escape($trip['type']) ?></span></div>
<div class="caption"><h3><?= escape($city) ?></h3><strong><?= $trip['type']==='Flight' ? 'Search flights' : ($trip['type']==='Hotel' ? 'Search hotels' : money($trip['price'])) ?></strong></div>
</a>
<?php endforeach; ?>
</div>
</div>
<?php else:
$budget = inputValue('budget');
$budgetCurrency=inputValue('budget_currency');
if (is_numeric($budget) && isset(exchangeRates()[$budgetCurrency]) && $budgetCurrency!==displayCurrency()) {
    $budget=(string)convertedValue((float)$budget,displayCurrency(),$budgetCurrency);
}
$sort = inputValue('sort');
$matches = array_filter($trips, fn($t) => ($type === 'All' || $t['type'] === $type)
    && (!$selected || $t['destination'] === $selected)
    && (!is_numeric($budget) || convertedValue($t['price'],displayCurrency()) <= $budget));
if (in_array($sort,['low','high'])) usort($matches,fn($a,$b)=>($a['price'] <=> $b['price']) * ($sort === 'low' ? 1 : -1));
?>
<div class="heading"><h2><?= count($matches) ?> <?= count($matches)===1 ? 'trip' : 'trips' ?><?= $selected ? ' in '.escape($selected) : '' ?></h2>
<form class="filters">
<?php foreach (['city'=>$selected,'type'=>$type]+$dates as $key=>$val): ?>
<input type="hidden" name="<?= $key ?>" value="<?= escape($val) ?>">
<?php endforeach; ?>
<input type="hidden" name="budget_currency" value="<?= displayCurrency() ?>">
<input name="budget" type="number" min="0" step="any" data-price-limit="trip" placeholder="Max <?= displayCurrency() ?>" aria-label="Maximum price" value="<?= escape($budget) ?>">
<select name="sort" aria-label="Sort trips"><option>Destination</option>
<option value="low" <?= $sort==='low'?'selected':'' ?>>Lowest price</option>
<option value="high" <?= $sort==='high'?'selected':'' ?>>Highest price</option></select>
<button>Apply</button></form></div>
<p>Catalog prices are estimates. Select a flight to check your route. Dates are requests. Availability is confirmed after you submit a booking.</p>
<?php if (!$matches): ?><p>No trips match these filters. <a href="destinations.php">Show all trips</a></p><?php endif; ?>
<?php foreach ($matches as $trip): ?>
<a class="panel row" href="trip.php?<?= escape(http_build_query(['id'=>$trip['travel_id']]+$dates)) ?>">
<div class="thumb"><?= photo($trip['destination']) ?: icon($trip['type']) ?></div>
<div><h3><?= escape($trip['destination']) ?></h3><?= escape($trip['type']) ?></div>
<strong><?= money($trip['price']) ?></strong><?= icon('arrow') ?></a>
<?php endforeach; endif; ?>
</section></main>
<?php pageEnd(); ?>
