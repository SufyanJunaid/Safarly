<?php
require_once 'ui.php';

const WEIGHTS = [0, 10, 15, 20, 23, 25, 30, 32, 40];
const CITY_CODES = ['Paris'=>'CDG','Dubai'=>'DXB','Rome'=>'FCO','Istanbul'=>'IST','Amsterdam'=>'AMS',
    'Hong Kong'=>'HKG','Seoul'=>'ICN','Beirut'=>'BEY','Doha'=>'DOH','Los Angeles'=>'LAX'];

function airports() {
    static $data;
    return $data ??= json_decode(file_get_contents(__DIR__.'/assets/airports.json'),true,512,JSON_THROW_ON_ERROR);
}
function airportLabel($code) {
    return (airports()[$code][0] ?? $code).' ('.$code.')';
}
function flightParams($input) {
    $get = fn($k)=>is_string($input[$k] ?? null) ? trim($input[$k]) : '';
    $journey = $get('journey');
    $route = ['journey'=>$journey,'departure'=>$get('departure'),
        'return'=>$journey==='round' ? $get('return') : null,'kg'=>$get('kg')];
    foreach (['origin','destination'] as $field) {
        $value = $get($field);
        if (preg_match('/\(([A-Z]{3})\)$/',$value,$m)) $value = $m[1];
        $route[$field] = strtoupper($value);
    }
    return $route;
}
function flightError($q) {
    if (!isset(airports()[$q['origin']],airports()[$q['destination']])) return 'Choose both airports from the suggestions or enter their three-letter codes.';
    if ($q['origin']===$q['destination']) return 'Choose different airports for departure and arrival.';
    if (!in_array($q['journey'],['oneway','round'],true)) return 'Choose one way or round trip.';
    if (!in_array($q['kg'],array_map('strval',WEIGHTS),true)) return 'Choose a listed baggage weight.';
    if (!validDate($q['departure']) || $q['departure']<date('Y-m-d')) return 'Select a departure date from today onwards.';
    if ($q['journey']==='round' && (!validDate($q['return']) || $q['return']<$q['departure'])) return 'Choose a return date on or after departure.';
    return null;
}
function baggageLabel($kg) {
    return $kg ? $kg.' kg checked baggage requested' : 'No checked baggage requested';
}
function routeText($q) {
    return airportLabel($q['origin']).($q['journey']==='round' ? ' ↔ ' : ' → ').airportLabel($q['destination']);
}
function flightToken() {
    $path = getenv('USERPROFILE').'/.safarly/duffel.token';
    return trim(getenv('DUFFEL_ACCESS_TOKEN') ?: (is_file($path) ? file_get_contents($path) : ''));
}
function offerPayload($q) {
    $legs = [['origin'=>$q['origin'],'destination'=>$q['destination'],'departure_date'=>$q['departure']]];
    if ($q['return']) $legs[] = ['origin'=>$q['destination'],'destination'=>$q['origin'],'departure_date'=>$q['return']];
    return ['data'=>['slices'=>$legs,'passengers'=>[['type'=>'adult']],'cabin_class'=>'economy']];
}
function normalizeOffer($offer,$q) {
    if (empty($offer['id']) || !is_numeric($offer['total_amount'] ?? null) ||
        !preg_match('/^[A-Z]{3}$/D',$offer['total_currency'] ?? '') ||
        strtotime($offer['expires_at'] ?? '')<=time()) return null;
    $legs = offerPayload($q)['data']['slices'];
    if (count($offer['slices'] ?? [])!==count($legs)) return null;
    $lines = [];
    foreach ($offer['slices'] as $i=>$slice) {
        $segments = $slice['segments'] ?? [];
        if (!$segments || $segments[0]['origin']['iata_code']!==$legs[$i]['origin'] ||
            end($segments)['destination']['iata_code']!==$legs[$i]['destination'] ||
            substr($segments[0]['departing_at'],0,10)!==$legs[$i]['departure_date']) return null;
        foreach ($segments as $s) {
            $bags = 'Checked bags unspecified';
            foreach ($s['passengers'][0]['baggages'] ?? [] as $bag) {
                if ($bag['type']==='checked') $bags = 'Checked bags included: '.(int)$bag['quantity'];
            }
            $lines[] = sprintf('%s %s%s · %s %s → %s %s · %s',
                $s['marketing_carrier']['name'],$s['marketing_carrier']['iata_code'],$s['marketing_carrier_flight_number'],
                $s['origin']['iata_code'],str_replace('T',' ',substr($s['departing_at'],0,16)),
                $s['destination']['iata_code'],str_replace('T',' ',substr($s['arriving_at'],0,16)),$bags);
        }
    }
    return ['id'=>$offer['id'],'itinerary'=>implode("\n",$lines),'amount'=>$offer['total_amount'],
        'currency'=>$offer['total_currency'],'expires'=>strtotime($offer['expires_at'])];
}
function fetchOffers($q) {
    $token = flightToken();
    if ($token==='') return ['message'=>'In-app fares need a Duffel connection. Compare prices above or save a request without a price.'];
    $ch = curl_init('https://api.duffel.com/air/offer_requests?return_offers=true&supplier_timeout=10000');
    curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_ENCODING=>'',CURLOPT_CONNECTTIMEOUT=>5,
        CURLOPT_TIMEOUT=>18,CURLOPT_POSTFIELDS=>json_encode(offerPayload($q)),
        CURLOPT_HTTPHEADER=>['Authorization: Bearer '.$token,'Duffel-Version: v2','Accept: application/json','Content-Type: application/json']]);
    $body = curl_exec($ch);
    $code = curl_getinfo($ch,CURLINFO_HTTP_CODE);
    $data = json_decode($body ?: '{}',true)['data'] ?? [];
    if ($code<200 || $code>=300 || !isset($data['offers'])) {
        return ['message'=>in_array($code,[401,403]) ? 'Duffel could not authorize the connection. Check the server token.' :
            'Flight search is temporarily unavailable. Check your dates and try again or compare prices above.'];
    }
    $offers = [];
    foreach ($data['offers'] as $raw) {
        $offer = normalizeOffer($raw,$q);
        if ($offer) $offers[]=$offer;
    }
    usort($offers,fn($a,$b)=>[$a['currency'],(float)$a['amount']] <=> [$b['currency'],(float)$b['amount']]);
    return ['live'=>($data['live_mode'] ?? false)===true && str_starts_with($token,'duffel_live_'),
        'offers'=>array_slice($offers,0,20),'message'=>$offers ? '' : 'No matching offers were returned for these dates.'];
}