<?php
require 'flights_lib.php';
require 'configure.php';
require 'property-lib.php';

function hotelSummary($stay) {
    $rooms = $stay['rooms'];
    $adults = $stay['adults'];
    $ages = $stay['ages'];
    return $rooms.($rooms===1?' room':' rooms').' · '.$adults.($adults===1?' adult':' adults').
        ($ages ? ' · '.count($ages).(count($ages)===1?' child':' children').' (ages '.implode(', ',$ages).')' : '');
}

function hotelLinks($stay) {
    ['location'=>$city,'departure'=>$in,'return'=>$out,'rooms'=>$rooms,'adults'=>$adults,'ages'=>$ages] = $stay;
    $children = count($ages);
    $booking = http_build_query(['ss'=>$city,'checkin'=>$in,'checkout'=>$out,'group_adults'=>$adults,
        'group_children'=>$children,'no_rooms'=>$rooms]);
    $expedia = ['CityName'=>$city,'NumRooms'=>$rooms];
    $allocation = [];
    for ($i=1;$i<=$rooms;$i++) {
        $allocation[] = $expedia["NumAdult-Room$i"] = intdiv($adults,$rooms)+(int)($i<=$adults%$rooms);
        $expedia["NumChild-Room$i"] = 0;
    }
    $hotels = ['destination'=>$city,'startDate'=>$in,'endDate'=>$out,'adults'=>implode(',',$allocation)];
    foreach ($ages as $i=>$age) {
        $room = $i%$rooms+1;
        $child = ++$expedia["NumChild-Room$room"];
        $expedia["Room$room-Child{$child}Age"] = $age;
        $booking .= '&age='.$age;
        $kids[] = $room.'_'.$age;
    }
    if ($ages) $hotels['children'] = implode(',',$kids);
    $query = "Hotels in $city from $in to $out for ".hotelSummary($stay);
    return [
        'Booking.com'=>'https://www.booking.com/searchresults.html?'.$booking,
        'Expedia'=>"https://www.expedia.com/go/hotel/search/Destination/$in/$out?".http_build_query($expedia),
        'Hotels.com'=>'https://www.hotels.com/Hotel-Search?'.http_build_query($hotels),
        'Google Hotels'=>'https://www.google.com/travel/hotels?q='.rawurlencode($query),
        'Airbnb'=>'https://www.airbnb.com/s/'.rawurlencode($city).'/homes?'.http_build_query([
            'checkin'=>$in,'checkout'=>$out,'adults'=>$adults,'children'=>count(array_filter($ages,fn($a)=>$a>=2)),
            'infants'=>count(array_filter($ages,fn($a)=>$a<2))]),
    ];
}

function saveStay($conn,$stay) {
    $today = date('Y-m-d');
    $ages = implode(',',$stay['ages']);
    $conn->begin_transaction();
    try {
        $statement = $conn->prepare("INSERT INTO bookings
            (customer_id,booking_date,status,departure_date,return_date,travel_type)
            VALUES (?,?,'Pending',?,?,'Hotel')");
        $statement->bind_param('isss',$_SESSION['user_id'],$today,$stay['departure'],$stay['return']);
        $statement->execute();
        $id = $statement->insert_id;
        $propertyId=$stay['property'] ?? null;
        $rate=$stay['rate'] ?? null;
        $total=$stay['total'] ?? null;
        $statement = $conn->prepare('INSERT INTO hotel_requests (booking_id,location,rooms,adults,child_ages,property_id,nightly_usd,total_usd) VALUES (?,?,?,?,?,?,?,?)');
        $statement->bind_param('isiisiii',$id,$stay['location'],$stay['rooms'],$stay['adults'],$ages,$propertyId,$rate,$total);
        $statement->execute();
        $conn->commit();
        return $id;
    } catch (Throwable $e) {
        $conn->rollback();
        throw $e;
    }
}

if ($_SERVER['REQUEST_METHOD']==='POST') {
    checkToken();
    $stayKey = inputValue('stay');
    $stay = $_SESSION['stays'][$stayKey] ?? null;
    if (!$stay || $stay['departure']<date('Y-m-d')) {
        header('Location: index.php?type=Hotel&expired=1',true,303);
        exit;
    }
    if (!isset($_SESSION['user_id'])) {
        unset($stay['rate'],$stay['total']);
        $_SESSION['after_login']='hotels.php?'.http_build_query($stay+['type'=>'Hotel','children'=>count($stay['ages'])]);
        header('Location: login.php',true,303);
        exit;
    }
    $id = saveStay($conn,$stay);
    unset($_SESSION['stays'][$stayKey]);
    $_SESSION['booking_notice']="Hotel request #$id saved. The property has not confirmed a reservation.";
    header('Location: book.php',true,303);
    exit;
}

$location = inputValue('location');
$departure = inputValue('departure');
$return = inputValue('return');
$rooms = (int)inputValue('rooms');
$adults = (int)inputValue('adults');
$children = (int)inputValue('children');
$ages = $_GET['ages'] ?? [];
$error = null;
if (!$location || strlen($location)>160 || !preg_match('/[\pL\pN]/u',$location)) {
    $error = 'Enter a city, neighborhood or hotel name.';
} elseif (!validDate($departure) || !validDate($return) || $departure<date('Y-m-d') || $return<=$departure) {
    $error = 'Choose a future stay of at least one night. Check-in can be today.';
} elseif (!preg_match('/^[1-4]$/D',inputValue('rooms')) || !preg_match('/^[1-8]$/D',inputValue('adults')) || $adults<$rooms) {
    $error = 'Choose 1 to 4 rooms and up to 8 adults, with at least one adult per room.';
} elseif (!preg_match('/^[0-4]$/D',inputValue('children')) || !is_array($ages) || count($ages)!==$children ||
    array_filter($ages,fn($a)=>!is_string($a) || !preg_match('/^([0-9]|1[0-7])$/D',$a))) {
    $error = 'Select the age of each child at check-in.';
}
$property=null;
if (!$error && isset($_GET['property'])) {
    $property=findProperty($conn,(int)inputValue('property'));
    if (!$property || $property['city']!==$location) {
        $error='Select a property in your destination.';
    } elseif ($property['capacity']*$rooms<$adults+$children) {
        $error='This property needs more rooms for your group. Return to the property and adjust your stay.';
    }
}
if (!$error) {
    $ages = array_values(array_map('intval',$ages));
    $stay = compact('location','departure','return','rooms','adults','ages');
    $nights = (new DateTimeImmutable($departure))->diff(new DateTimeImmutable($return))->days;
    if ($property) {
        $stay['property']=$property['property_id'];
        $stay['rate']=$property['nightly_usd'];
        $stay['total']=$stay['rate']*$rooms*$nights;
    }
    $stayKey = bin2hex(random_bytes(12));
    $_SESSION['stays'][$stayKey]=$stay;
    $_SESSION['stays']=array_slice($_SESSION['stays'],-10,null,true);
}

$dates = tripDates();
$q = ['origin'=>'','destination'=>'','journey'=>'round','kg'=>'0'];
$types = ['Flight'=>'Flights','Hotel'=>'Hotels','Package'=>'Packages','All'=>'All trips'];
$type = 'Hotel';
$cities = array_column($conn->query('SELECT destination,type FROM travel ORDER BY destination')->fetch_all(MYSQLI_ASSOC),'type','destination');
$selected = '';
pageStart('Hotels');
?>
<main>
<div class="hero compact"><div class="wrap"><?php require 'search.php'; ?></div></div>
<section class="wrap content">
<?php if ($error): ?>
<p role="alert" class="error"><?= escape($error) ?></p>
<?php else:
$details = $nights.($nights===1?' night':' nights').' · '.hotelSummary($stay);
$tripSummary = "$location | Check-in $departure | Check-out $return | $details";
$links = hotelLinks($stay);
$manual = ['Agoda'=>'https://www.agoda.com/','trivago'=>'https://www.trivago.com/','Wego'=>'https://www.wego.com/hotels'];
$comparisonNote = 'Check prices in a new tab. Confirm dates, room allocation, taxes and cancellation terms on each site.';
?>
<div class="panel stay-summary">
<?php if ($image=$property ? propertyPhoto($property) : photo($location)): ?><div class="stay-photo"><?= $image ?></div><?php endif; ?>
<div><h2><?= escape($property ? $property['title'].' · '.$location : 'Stays in '.$location) ?></h2>
<p><?= date('D, j M Y',strtotime($departure)) ?> → <?= date('D, j M Y',strtotime($return)) ?></p>
<strong><?= escape($details) ?></strong>
<?php if ($property): ?>
<p>Sample rate · <?= money($stay['rate']) ?> per unit per night · <strong><?= money($stay['total']) ?> estimated total</strong> before taxes and fees</p>
<a href="property.php?<?= escape(http_build_query(['id'=>$stay['property'],'children'=>$children]+array_intersect_key($stay,array_flip(['rooms','adults','ages','departure','return'])))) ?>">Edit this stay</a>
<?php endif; ?></div>
</div>
<?php if (!$property) { require 'comparison-panel.php'; propertyCatalog($conn,$stay,$nights); } ?>
<div class="panel pad">
<h3><?= $property ? 'Save this sample stay' : 'Save a general hotel request' ?></h3>
<p>Keep these dates and guest details in My bookings. Reservations and payments are handled on the provider’s website.</p>
<form method="post" action="hotels.php?stay=<?= escape($stayKey) ?>">
<input type="hidden" name="token" value="<?= $_SESSION['token'] ?>">
<button class="primary"><?= isset($_SESSION['user_id'])?'Save hotel request':'Log in to continue' ?></button>
</form></div>
<?php if ($property) { $comparisonNote='Search real alternatives in the same city. This demo property is not linked to a provider.'; require 'comparison-panel.php'; } ?>
<?php endif; ?>
</section></main>
<?php pageEnd(); ?>
