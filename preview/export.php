<?php
// Only export a freshly seeded sample database. Never read users or bookings.
if (PHP_SAPI !== 'cli' || !str_starts_with((string)getenv('DB_NAME'),'safarly_preview_')) exit(1);
chdir(dirname(__DIR__));
require_once 'session.php';
$_SESSION = ['token'=>''];
ob_start();
require 'index.php';
$html=ob_get_clean();
$items=$conn->query('SELECT property_id,title,city,category,nightly_usd,capacity,amenities FROM stay_properties')->fetch_all(MYSQLI_ASSOC);
$catalog=json_encode(['trips'=>$trips,'stays'=>$items,'codes'=>CITY_CODES],JSON_HEX_TAG|JSON_THROW_ON_ERROR);
$html=preg_replace('~<nav>.*?</nav>~s','<nav><a href="index.html">Home</a><a href="#trips">Destinations</a><a href="#saved">My trips</a><a href="https://github.com/SufyanJunaid/Safarly">GitHub</a></nav>',$html);
$html=preg_replace('~</script>\s*<a href="login.php">.*?</a>\s*<a class="outline".*?</a>~s','</script><span>Demo</span>',$html);
$html=str_replace(['index.php','destinations.php','property.php?id=','trip.php?id='],['index.html','#trips','#property-','#trip-'],$html);
$html=str_replace('<section class="wrap content">','<section class="wrap content"><div id="preview-results" tabindex="-1"></div>',$html);
$html=str_replace('</body>','<script>const sampleCatalog='.$catalog.';</script><script src="preview.js"></script></body>',$html);
if (str_contains($html,'login.php') || str_contains($html,'register.php')) throw new RuntimeException('Unexpected account form');
if (!is_dir('dist')) mkdir('dist');
if (!is_dir('dist/assets')) mkdir('dist/assets');
foreach (['safarly.css','safarly.js','style.css','flight-search.js','stays.js','preview/preview.js'] as $file) copy($file,'dist/'.basename($file));
foreach (glob('assets/*.{jpg,svg,json,txt}',GLOB_BRACE) as $file) copy($file,'dist/'.$file);
file_put_contents('dist/index.html',$html);
file_put_contents('dist/.nojekyll','');

