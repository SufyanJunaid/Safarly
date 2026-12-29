<?php
require 'flights_lib.php';
require 'configure.php';

function saveFlight($conn,$q,$offer) {
    $today = date('Y-m-d');
    $expires = $offer ? gmdate('Y-m-d H:i:s',$offer['expires']) : null;
    $conn->begin_transaction();
    try {
        $stmt = $conn->prepare("INSERT INTO bookings (customer_id,booking_date,status,departure_date,return_date,travel_type)
            VALUES (?,?,'Pending',?,?,'Flight')");
        $stmt->bind_param('isss',$_SESSION['user_id'],$today,$q['departure'],$q['return']);
        $stmt->execute();
        $id = $stmt->insert_id;
        $stmt = $conn->prepare('INSERT INTO flight_requests
            (booking_id,origin,destination,journey,baggage_kg,offer_id,itinerary,quote_amount,currency,expires_at)
            VALUES (?,?,?,?,?,?,?,?,?,?)');
        $stmt->bind_param('isssisssss',$id,$q['origin'],$q['destination'],$q['journey'],$q['kg'],
            $offer['id'],$offer['itinerary'],$offer['amount'],$offer['currency'],$expires);
        $stmt->execute();
        $conn->commit();
        return $id;
    } catch (Throwable $e) {
        $conn->rollback();
        throw $e;
    }
}

$searchKey = inputValue('search');
$search = $_SESSION['flight_searches'][$searchKey] ?? null;
$error = null;
if ($_SERVER['REQUEST_METHOD']==='POST') {
    checkToken();
    if (isset($_POST['request'])) {
        $choice = (string)$_POST['request'];
        if (!$search) {
            $error = 'This search has expired or was already submitted. Search again.';
        } elseif (!isset($_SESSION['user_id'])) {
            $_SESSION['after_login'] = 'flights.php?search='.$searchKey;
            header('Location: login.php',true,303);
            exit;
        } else {
            $offer = $search['offers'][$choice] ?? null;
            $error = flightError($search['route']);
            if ($choice!=='quote' && (!$offer || !$search['live'] || $offer['expires']<=time())) {
                $error = 'This fare is no longer available. Search again for current prices.';
            }
            if (!$error) {
                $id = saveFlight($conn,$search['route'],$offer);
                unset($_SESSION['flight_searches'][$searchKey]);
                $_SESSION['booking_notice'] = "Flight request #$id saved. No ticket has been issued.";
                header('Location: book.php',true,303);
                exit;
            }
        }
    } else {
        $q = flightParams($_POST);
        $error = flightError($q);
        if (!$error) {
            $searchKey = bin2hex(random_bytes(12));
            $response = fetchOffers($q);
            $_SESSION['flight_searches'][$searchKey] = ['route'=>$q]+$response+['live'=>false,'offers'=>[]];
            $_SESSION['flight_searches'] = array_slice($_SESSION['flight_searches'],-5,null,true);
            header('Location: flights.php?search='.$searchKey,true,303);
            exit;
        }
    }
}
if (!$search && !$error) {
    header('Location: index.php');
    exit;
}
$q = $search['route'] ?? $q ?? flightParams([]);
$dates = ['departure'=>$q['departure'],'return'=>$q['return'] ?? ''];
$types = ['Flight'=>'Flights','Hotel'=>'Hotels','Package'=>'Packages','All'=>'All trips'];
$type = 'Flight';
$cities = array_column($conn->query('SELECT destination,type FROM travel ORDER BY destination')->fetch_all(MYSQLI_ASSOC),'type','destination');
$selected = '';
pageStart('Flights');
?>
<main>
<div class="hero compact"><div class="wrap"><?php require 'search.php'; ?></div></div>
<section class="wrap content">
<?php if ($error): ?><p class="error" role="alert"><?= escape($error) ?></p><?php endif; ?>
<?php if ($search): ?>
<div class="heading"><h2><?= escape(routeText($q)) ?></h2></div>
<p><?= $q['return'] ? 'Round trip' : 'One way' ?> · <?= escape($q['departure']) ?><?= $q['return'] ? ' to '.escape($q['return']) : '' ?> · <?= escape(baggageLabel($q['kg'])) ?></p>
<?php require 'compare.php'; ?>
<?php if ($search['message']): ?><p><?= escape($search['message']) ?></p><?php endif; ?>
<?php if ($search['offers']): ?>
<h3><?= $search['live'] ? 'Airline offers' : 'Test offers · simulated prices' ?></h3>
<p>Times are local to each airport. Confirm weight limits and extra baggage fees with the airline.</p>
<?php endif; ?>
<form method="post" action="flights.php?search=<?= escape($searchKey) ?>">
<input type="hidden" name="token" value="<?= $_SESSION['token'] ?>">
<?php foreach ($search['offers'] as $i=>$offer): ?>
<article class="panel pad offer">
<div class="heading"><strong><?= farePrice($offer['amount'],$offer['currency']) ?></strong>
<span><?= $offer['expires']<=time() ? 'Expired' : 'Quote expires '.date('d M H:i',$offer['expires']).' PKT' ?></span></div>
<p><?= nl2br(escape($offer['itinerary'])) ?></p>
<?php if ($search['live'] && $offer['expires']>time()): ?>
<button class="primary" name="request" value="<?= $i ?>"><?= isset($_SESSION['user_id'])?'Request this flight':'Log in to request' ?></button>
<?php endif; ?></article>
<?php endforeach; ?>
<div class="panel pad">
<h3>Request a quote</h3>
<p>Save this route and baggage preference as a pending request. No fare is locked, payment taken or ticket issued.</p>
<button class="primary" name="request" value="quote"><?= isset($_SESSION['user_id'])?'Save flight request':'Log in to continue' ?></button>
</div>
</form>
<?php endif; ?>
</section></main>
<?php pageEnd(); ?>