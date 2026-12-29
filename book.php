<?php
require 'flights_lib.php';
require 'configure.php';

if (!isset($_SESSION['user_id'])) {
    $_SESSION['after_login'] = 'book.php';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        checkToken();
        $_SESSION['after_login'] = 'trip.php?'.http_build_query([
            'id'=>(int)($_POST['travel_id'] ?? 0),
            'departure'=>$_POST['departure'] ?? '',
            'return'=>$_POST['return'] ?? ''
        ]);
    }
    header('Location: login.php', true, 303);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkToken();
    $departure = $_POST['departure'] ?? '';
    $return = $_POST['return'] ?? '';
    $id = filter_var($_POST['travel_id'] ?? '', FILTER_VALIDATE_INT);
    if (!is_string($departure) || !is_string($return) || !validDate($departure) || !validDate($return)
        || $departure < date('Y-m-d') || $return < $departure) {
        $error = 'Choose a departure date from today onward and a return date on or after departure.';
    } elseif (!$id) {
        $error = 'Please select a valid trip.';
    } else {
        $today = date('Y-m-d');
        $stmt = $conn->prepare("INSERT INTO bookings
            (customer_id, travel_id, booking_date, status, departure_date, return_date, travel_type)
            SELECT ?, travel_id, ?, 'Pending', ?, ?, type FROM travel WHERE travel_id = ? AND type = 'Package'");
        $stmt->bind_param('isssi', $_SESSION['user_id'], $today, $departure, $return, $id);
        $stmt->execute();
        if ($stmt->affected_rows === 1) {
            $_SESSION['booking_notice'] = "Booking #{$stmt->insert_id} is pending for $departure to $return.";
            header('Location: book.php', true, 303);
            exit;
        }
        $error = 'This trip is unavailable.';
    }
    http_response_code(422);
}
$notice = $_SESSION['booking_notice'] ?? null;
unset($_SESSION['booking_notice']);

$stmt = $conn->prepare('SELECT b.booking_id,b.status,b.departure_date,b.return_date,
    COALESCE(b.travel_type,t.type) AS kind,COALESCE(h.location,t.destination) AS destination,h.rooms,h.adults,h.child_ages,f.origin,f.destination AS arrival,f.journey,f.baggage_kg,
    f.itinerary,f.currency,f.quote_amount,p.title,p.property_id,h.total_usd,h.nightly_usd,t.price AS catalog_price
    FROM bookings b LEFT JOIN travel t ON t.travel_id=b.travel_id
    LEFT JOIN hotel_requests h ON h.booking_id=b.booking_id
    LEFT JOIN stay_properties p ON p.property_id=h.property_id
    LEFT JOIN flight_requests f ON f.booking_id=b.booking_id
    WHERE b.customer_id=? ORDER BY b.booking_id DESC');
$stmt->bind_param('i',$_SESSION['user_id']);
$stmt->execute();
$history = $stmt->get_result();
pageStart('My bookings');
?>
<main class="wrap content">
<div class="heading"><h1>My bookings</h1><a href="destinations.php">Browse trips <?= icon('arrow') ?></a></div>
<?php if ($notice): ?><p role="status" class="notice"><?= escape($notice) ?></p><?php endif; ?>
<?php if (isset($error)): ?><p role="alert" class="error"><?= escape($error) ?></p><?php endif; ?>
<?php if (!$history->num_rows): ?><p>You have no bookings yet.</p><?php endif; ?>
<?php foreach ($history as $item): ?>
<div class="panel row">
<div class="thumb"><?php if ($item['property_id']): ?><img src="assets/stay<?= (int)$item['property_id'] ?>.jpg" alt=""><?php else: ?><?= photo($item['destination']) ?: icon($item['kind']) ?><?php endif; ?></div>
<div><h3><?= escape($item['origin'] ? routeText(['origin'=>$item['origin'],'destination'=>$item['arrival'],'journey'=>$item['journey']]) : $item['destination']) ?></h3>
#<?= (int)$item['booking_id'] ?> &middot; <?= escape($item['kind']) ?><br>
<?= $item['departure_date'] ? escape($item['departure_date'].($item['return_date'] ? ' to '.$item['return_date'] : '')) : 'Dates unavailable' ?>
<?php if ($item['catalog_price']!==null && $item['kind']==='Package'): ?><br>Current catalog estimate <?= money($item['catalog_price']) ?><?php endif; ?>
<?php if ($item['rooms']): ?><br>
<?php if ($item['property_id']): ?>
<a href="property.php?id=<?= (int)$item['property_id'] ?>"><?= escape($item['title']) ?></a> · <?= money($item['total_usd']) ?> estimated total (demo)<br>
<?php endif; ?>
<?= (int)$item['rooms'] ?> room<?= $item['rooms']==1?'':'s' ?> &middot; <?= (int)$item['adults'] ?> adult<?= $item['adults']==1?'':'s' ?>
<?php if ($item['child_ages']!==''): ?> &middot; Child ages <?= escape($item['child_ages']) ?><?php endif; ?>
<?php endif; ?>
<?php if ($item['origin']): ?><br>
<?= $item['journey']==='round'?'Round trip':'One way' ?> &middot; <?= escape(baggageLabel($item['baggage_kg'])) ?>
<?php if ($item['itinerary']): ?><details><summary>Flight quote <?= farePrice($item['quote_amount'],$item['currency']) ?></summary>
<?= nl2br(escape($item['itinerary'])) ?></details><?php endif; endif; ?></div>
<strong><?= escape($item['status']) ?></strong>
</div>
<?php endforeach; ?>
</main>
<?php pageEnd(); ?>
