<?php
function findProperty($conn,$id) {
    $stmt=$conn->prepare('SELECT * FROM stay_properties WHERE property_id=?');
    $stmt->bind_param('i',$id);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}
function propertyPhoto($item) {
    return '<img loading="lazy" src="assets/stay'.(int)$item['property_id'].'.jpg" alt="'.escape($item['title']).'">';
}
function providerShortcuts() { ?>
<div class="stay-access">
<span>Browse other sites</span>
<a href="https://www.airbnb.com/" target="_blank" rel="noopener noreferrer">Airbnb ↗</a>
<a href="https://www.booking.com/" target="_blank" rel="noopener noreferrer">Booking.com ↗</a>
<a href="https://www.agoda.com/" target="_blank" rel="noopener noreferrer">Agoda ↗</a>
</div>
<?php }
function propertyCatalog($conn,$stay=null,$nights=null) {
    $items=$conn->query('SELECT * FROM stay_properties ORDER BY property_id')->fetch_all(MYSQLI_ASSOC);
    $args=[];
    if ($stay) {
        $args=$stay+['children'=>count($stay['ages'])];
        $items=array_filter($items,function($item) use($stay) {
            $place=$item['city'].' '.$item['area'].' '.$item['title'];
            return stripos($place,$stay['location'])!==false &&
                $item['capacity']*$stay['rooms'] >= $stay['adults']+count($stay['ages']);
        });
    }
    if (!$items) {
        echo '<p>No sample properties match this stay. Try the provider links or save a general request.</p>';
        return;
    }
    $cities=array_unique(array_column($items,'city'));
    sort($cities);
?>
<section class="catalog">
<div class="heading"><h2><?= $stay?'Matching stays':'Explore places to stay' ?></h2>
<button type="button" aria-pressed="false" class="saved-only">♡ Saved stays</button></div>
<div class="filters stay-filters">
<select aria-label="Filter by city"><option value="">All cities</option>
<?php foreach($cities as $city): ?><option><?= escape($city) ?></option><?php endforeach; ?></select>
<select aria-label="Property type"><option value="">All types</option>
<?php foreach(array_unique(array_column($items,'category')) as $kind): ?><option><?= escape($kind) ?></option><?php endforeach; ?></select>
<select aria-label="Amenity"><option value="">Any amenity</option>
<?php foreach(['Wi-Fi','Breakfast','Pool','Kitchen','Parking','Heating','Laundry','Air conditioning'] as $feature): ?><option><?= $feature ?></option><?php endforeach; ?></select>
<input type="number" min="0" step="any" data-price-limit="night" placeholder="Max <?= displayCurrency() ?> / night" aria-label="Maximum nightly price">
<select aria-label="Sort by price"><option value="0">Featured</option><option value="1">Lowest price</option><option value="-1">Highest price</option></select>
<button type="button">Reset</button>
</div>
<p class="demo-note"><b aria-live="polite"></b>Sample properties and prices. Check provider sites for live availability.</p>
<div class="cards stay-grid">
<?php foreach($items as $item): $id=(int)$item['property_id']; ?>
<article class="card stay-item" data-id="<?= $id ?>" data-city="<?= escape($item['city']) ?>" data-rate="<?= $item['nightly_usd'] ?>" data-kind="<?= escape($item['category']) ?>" data-features="<?= escape($item['amenities']) ?>">
<a href="property.php?<?= escape(http_build_query(['id'=>$id]+$args)) ?>">
<div class="picture"><?= propertyPhoto($item) ?><span class="tag"><?= escape($item['category']) ?></span></div>
<div class="stay-body">
<h3><?= escape($item['title']) ?></h3>
<span><?= escape($item['area'].', '.$item['city']) ?></span>
<small><?= escape($item['amenities']) ?></small>
<div><strong><?= money($item['nightly_usd']) ?></strong> / night</div>
<?php if ($stay): ?><b><?= money($item['nightly_usd']*$stay['rooms']*$nights) ?> estimated total</b><?php endif; ?>
</div></a>
<button type="button" class="heart" aria-label="Save <?= escape($item['title']) ?>" aria-pressed="false">♡</button>
</article>
<?php endforeach; ?>
</div>
</section>
<script src="stays.js"></script>
<?php }
