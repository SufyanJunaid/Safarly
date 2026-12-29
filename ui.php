<?php
require_once 'session.php';
function icon($name) {
    $paths = [
        'Flight'=>'M22 2c-1-1-3 0-4 1l-5 5-10-2-2 2 9 5-4 5-4-1-1 1 5 2 2 3 1-1-1-4 5-4 4 9 2-2-1-11 4-5q1-2 0-3Z',
        'Hotel'=>'M2 5v15m20 0v-8q0-3-3-3h-7v6M2 15h20M9 10a2 2 0 1 1-4 0 2 2 0 1 1 4 0Z',
        'Package'=>'M3 7h18v14H3zM9 7V3h6v4M7 7v14m10-14v14',
        'All'=>'M3 3h7v7H3zM14 3h7v7h-7zM3 14h7v7H3zM14 14h7v7h-7z',
        'pin'=>'M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Zm-5 0a3 3 0 1 1-6 0 3 3 0 1 1 6 0Z',
        'search'=>'M18 10a8 8 0 1 1-16 0 8 8 0 1 1 16 0Zm-2 6 6 6',
        'arrow'=>'M3 12h18m-7-7 7 7-7 7',
        'user'=>'M16 7a4 4 0 1 1-8 0 4 4 0 1 1 8 0ZM4 21v-2a8 6 0 0 1 16 0v2',
        'date'=>'M3 5h18v16H3zM7 3v4m10-4v4M3 11h18',
    ];
    return '<svg class="icon" aria-hidden="true" viewBox="0 0 24 24"><path d="'.($paths[$name] ?? $paths['pin']).'"/></svg>';
}
require_once 'currency.php';
function photo($city) {
    $key = strtolower(str_replace(' ', '', $city));
    return in_array($key, ['paris','dubai','maldives','london','istanbul','rome','newyork','tokyo'],true)
        ? '<img src="assets/'.$key.'.jpg" alt="">' : '';
}
function pageStart($title) { ?>
<!doctype html>
<html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= escape($title) ?> | Safarly</title>
<link rel="icon" type="image/svg+xml" href="assets/safarly.svg">
<link rel="stylesheet" href="style.css?v=safarly1">
<link rel="stylesheet" href="safarly.css?v=2">
<script defer src="safarly.js"></script>
</head><body>
<header><div class="wrap bar">
<a class="logo" href="index.php" aria-label="Safarly home"><img src="assets/safarly.svg" alt="">Safar<span>ly</span></a>
<nav><?php foreach (['Home'=>'index','Destinations'=>'destinations','My bookings'=>'book','About'=>'about'] as $label=>$path): ?>
<a <?= $label === $title ? 'aria-current="page"' : '' ?> href="<?= $path ?>.php"><?= $label ?></a>
<?php endforeach; ?></nav>
<?php require 'account.php'; ?>
</div></header>
<?php }
function pageEnd() { ?>
<footer class="wrap">© <?= date('Y') ?> Safarly <span id="fx-note">Estimated prices in <?= displayCurrency() ?></span> <a href="https://frankfurter.dev/" target="_blank" rel="noopener noreferrer">Exchange rates &#8599;</a></footer>
</body></html>
<?php }
function inputValue($key) {
    return is_string($_GET[$key] ?? null) ? trim($_GET[$key]) : '';
}
function validDate($value) {
    return is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}$/D',$value)
        && ($date = DateTimeImmutable::createFromFormat('!Y-m-d', $value)) && $date->format('Y-m-d') === $value;
}
function tripDates() {
    $start = inputValue('departure');
    $end = inputValue('return');
    return ['departure'=>validDate($start) && $start >= date('Y-m-d') ? $start : '',
            'return'=>validDate($end) && $end >= max($start,date('Y-m-d')) ? $end : ''];
}
