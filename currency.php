<?php
// USD is the catalog base. Provider offers keep their own currency.
function exchangeRates() {
    static $rates;
    if ($rates !== null) return $rates;
    $rates=json_decode(file_get_contents(__DIR__.'/assets/exchange-rates.json'),true,512,JSON_THROW_ON_ERROR);
    $cache=sys_get_temp_dir().'/safarly-fx-'.md5(__DIR__).'.json';
    $saved=is_file($cache) ? json_decode(file_get_contents($cache),true) : null;
    if (is_array($saved)) {
        foreach ($rates as $code=>$entry) {
            $row=$saved[$code] ?? null;
            if (is_array($row) && is_numeric($row[0] ?? null) && $row[0]>0 && validDate($row[1] ?? '') &&
                $row[1]>=$entry[1] && $code!=='USD') $rates[$code]=[$row[0],$row[1]];
        }
    }
    if (!function_exists('curl_init') || (is_file($cache) && time()-filemtime($cache)<43200)) return $rates;
    $ch=curl_init('https://api.frankfurter.dev/v2/rates?base=USD');
    curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>2,CURLOPT_TIMEOUT=>4,CURLOPT_ENCODING=>'']);
    $response=curl_exec($ch);
    $rows=curl_getinfo($ch,CURLINFO_HTTP_CODE)===200 ? json_decode($response,true) : null;
    if (is_array($rows)) {
        foreach ($rows as $row) {
            $code=$row['quote'] ?? '';
            if (!isset($rates[$code]) || $code==='USD' || ($row['base'] ?? '')!=='USD') continue;
            if (validDate($row['date'] ?? '') && $row['date']>=$rates[$code][1] &&
                is_numeric($row['rate'] ?? null) && $row['rate']>0) $rates[$code]=[(float)$row['rate'],$row['date']];
        }
    }
    @file_put_contents($cache,json_encode($rates),LOCK_EX);
    return $rates;
}
function displayCurrency() {
    // Keep existing visitors' display preference after the rebrand.
    $code=$_COOKIE['safarly_currency'] ?? $_COOKIE['travelgo_currency'] ?? '';
    return is_string($code) && isset(exchangeRates()[$code]) ? $code : 'USD';
}
function currencyDigits($code) {
    return in_array($code,['JPY','KRW','VND']) ? 0 : (in_array($code,['BHD','JOD','KWD','OMR']) ? 3 : 2);
}
function convertedValue($price,$target,$base='USD') {
    $rates=exchangeRates();
    return round($price*$rates[$target][0]/$rates[$base][0],currencyDigits($target));
}
function money($price,$base='USD') {
    if (!isset(exchangeRates()[$base])) return escape($base.' '.$price);
    $code=displayCurrency();
    $amount=convertedValue($price,$code,$base);
    $digits=$amount==floor($amount) ? 0 : currencyDigits($code);
    return '<span class="money" data-amount="'.escape($price).'" data-base="'.escape($base).'">'.
        ($code==='USD'?'$':$code.' ').number_format($amount,$digits).'</span>';
}
function farePrice($amount,$currency) {
    if (!isset(exchangeRates()[$currency])) return escape($currency.' '.$amount);
    return money($amount,$currency).' <small class="original-fare" data-original="'.escape($currency).'"'.
        ($currency===displayCurrency()?' hidden':'').'>('.escape($currency.' '.$amount).' original)</small>';
}
function currencyPicker() { ?>
<select id="currency" aria-label="Display currency" title="Choose display currency">
<?php foreach(exchangeRates() as $code=>$entry): ?>
<option value="<?= $code ?>" <?= displayCurrency()===$code?'selected':'' ?>><?= $code ?></option>
<?php endforeach; ?>
</select>
<script>
const travelRates=<?= json_encode(exchangeRates(),JSON_HEX_TAG) ?>;
<?php readfile(__DIR__.'/currency.js'); ?>
</script>
<?php }
