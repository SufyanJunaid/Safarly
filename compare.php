<?php
// Use the validated route in the saved search, never unsaved form edits.
function comparisonLinks(array $route): array {
    $from = $route['origin'];
    $to = $route['destination'];
    $out = $route['departure'];
    $back = $route['return'];
    $day = static fn($date,$format) => (new DateTimeImmutable($date))->format($format);
    $query = ($back ? 'Round trip' : 'One way')." flights from $from to $to on $out".
        ($back ? " returning on $back" : '').' for 1 adult economy';
    $expedia = ($back ? "Roundtrip/$out/$back" : "oneway/$out/$out");
    $params = ['load'=>1,'FromAirport'=>$from,'ToAirport'=>$to,'FromTime'=>362,'NumAdult'=>1];
    if ($back) $params['ToTime'] = 362;
    return [
        'KAYAK'=>"https://www.kayak.com/flights/$from-$to/$out".($back ? "/$back" : ''),
        'Google Flights'=>'https://www.google.com/travel/flights?q='.rawurlencode($query),
        'Skyscanner'=>'https://www.skyscanner.com/transport/flights/'.strtolower("$from/$to/").
            $day($out,'ymd').'/'.($back ? $day($back,'ymd').'/' : '').'?adultsv2=1&cabinclass=economy&rtn='.($back?'1':'0'),
        'Expedia'=>"https://www.expedia.com/go/flight/search/$expedia?".http_build_query($params),
        'Aviasales'=>'https://www.aviasales.com/search/'.$from.$day($out,'dm').$to.($back ? $day($back,'dm') : '').'1',
    ];
}
$tripSummary = routeText($q).' | '.($q['return'] ? 'Round trip' : 'One way').' | '.$q['departure'].
    ($q['return'] ? ' to '.$q['return'] : '').' | 1 adult, Economy | '.baggageLabel($q['kg']);
$links = comparisonLinks($q);
$manual = ['Wego'=>'https://www.wego.com/flights','Sastaticket'=>'https://www.sastaticket.pk/'];
$comparisonNote = 'Open a search in a new tab. Check the dates and baggage allowance on each site.';
require 'comparison-panel.php';
