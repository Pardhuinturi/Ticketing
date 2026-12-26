<?php
<<<<<<< Updated upstream
// TICKETING RIDE TO RIDE
// Nationwide city and district search demo

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$dataUrl = "https://raw.githubusercontent.com/KTBsomen/Indian-state-district-json/main/india-states-districts-latest.json";

$cacheFile = sys_get_temp_dir() . "/ticketing_india_districts.json";
$locations = [];

// Cache the district dataset for 24 hours.
if (
    is_file($cacheFile) &&
    (time() - filemtime($cacheFile)) < 86400
) {
    $json = @file_get_contents($cacheFile);
} else {
    $json = false;

    if (function_exists('curl_init')) {
        $ch = curl_init($dataUrl);

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT => 10
        ]);

        $response = curl_exec($ch);
        $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($status === 200 && $response !== false) {
            $json = $response;
        }
    }
}

if (!empty($json)) {
    $decoded = json_decode($json, true);

    if (is_array($decoded)) {
        $valid = true;

        foreach ($decoded as $item) {
            if (
                !isset($item['state'], $item['districts']) ||
                !is_string($item['state']) ||
                !is_array($item['districts'])
            ) {
                $valid = false;
                break;
            }
        }

        if ($valid && count($decoded) > 0) {
            $locations = $decoded;
            @file_put_contents($cacheFile, $json);
        }
    }
}

// Use old cache if the online service is unavailable.
if (empty($locations) && is_file($cacheFile)) {
    $oldData = json_decode(
        @file_get_contents($cacheFile),
        true
    );

    if (is_array($oldData)) {
        $locations = $oldData;
    }
}

$locationMap = [];

foreach ($locations as $item) {
    if (!isset($item['state'], $item['districts'])) {
        continue;
    }

    $districts = array_values(
        array_filter(
            $item['districts'],
            'is_string'
        )
    );

    sort($districts, SORT_NATURAL | SORT_FLAG_CASE);

    $locationMap[$item['state']] = $districts;
}

ksort($locationMap);

$searched = isset($_GET['search']);

$fields = [
    'from_state',
    'from_district',
    'from_city',
    'to_state',
    'to_district',
    'to_city'
];

$values = [];

foreach ($fields as $field) {
    $values[$field] = trim(
        (string)($_GET[$field] ?? '')
    );
}

$date = $_GET['date'] ?? date('Y-m-d');
$passengers = max(
    1,
    min(6, (int)($_GET['passengers'] ?? 1))
);

$error = '';

if ($searched) {

    foreach (['from', 'to'] as $side) {

        $state = $values[$side . '_state'];
        $district = $values[$side . '_district'];
        $city = $values[$side . '_city'];

        if (
            !isset($locationMap[$state]) ||
            !in_array(
                $district,
                $locationMap[$state],
                true
            ) ||
            $city === ''
        ) {
            $error = "Please enter valid pickup and destination details.";
            break;
        }
    }

    if (!$error && (
        $values['from_state'] === $values['to_state'] &&
        $values['from_district'] === $values['to_district'] &&
        strcasecmp(
            $values['from_city'],
            $values['to_city']
        ) === 0
    )) {
        $error = "Pickup and destination cannot be identical.";
    }

    $timestamp = strtotime($date);

    if (
        !$error &&
        (
            !$timestamp ||
            date('Y-m-d', $timestamp) !== $date ||
            $date < date('Y-m-d')
        )
    ) {
        $error = "Please select a valid future travel date.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Ticketing | Ride to Ride</title>

<style>

* {
    box-sizing: border-box;
}

html {
    scroll-behavior: smooth;
}

body {
    margin: 0;
    font-family: Arial, sans-serif;
    background: #f3f6fc;
    color: #172033;
}

header {
    background: #102a43;
    padding: 22px 6%;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 20px;
    flex-wrap: wrap;
}

.logo {
    color: white;
    font-size: 25px;
    font-weight: bold;
}

.logo span {
    color: #ffcc00;
}

nav {
    display: flex;
    gap: 22px;
    flex-wrap: wrap;
}

nav a {
    color: white;
    text-decoration: none;
}

nav a:hover {
    color: #ffcc00;
}

.hero {
    background: linear-gradient(
        120deg,
        #102a43,
        #2563eb
    );
    color: white;
    text-align: center;
    padding: 80px 20px 120px;
}

.hero h1 {
    font-size: clamp(30px, 5vw, 48px);
    margin-bottom: 15px;
}

.hero p {
    font-size: 18px;
    color: #e2e8f0;
}

.container {
    max-width: 1100px;
    margin: -70px auto 55px;
    padding: 0 20px;
    position: relative;
}

.booking-box {
    background: white;
    padding: 35px;
    border-radius: 18px;
    box-shadow: 0 12px 35px rgba(0,0,0,.12);
}

.booking-box h2 {
    color: #102a43;
    margin-top: 0;
}

.booking-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0,1fr));
    gap: 25px;
}

.location-card {
    padding: 23px;
    background: #f8fbff;
    border: 1px solid #dbeafe;
    border-radius: 12px;
}

.location-card h3 {
    margin-top: 0;
    color: #1d4ed8;
}

.form-group {
    margin-bottom: 18px;
}

label {
    display: block;
    margin-bottom: 8px;
    font-weight: bold;
}

select,
input {
    width: 100%;
    padding: 13px;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    font-size: 15px;
    background: white;
}

select:focus,
input:focus {
    outline: 2px solid #2563eb;
    border-color: #2563eb;
}

.travel-options {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
    margin-top: 25px;
}

button {
    background: #ffcc00;
    border: 0;
    border-radius: 8px;
    color: #102a43;
    padding: 16px;
    width: 100%;
=======
$cities = ["Guntur","Vijayawada","Hyderabad","Visakhapatnam","Nellore","Tirupati","Kurnool","Ongole","Rajahmundry","Kakinada","Eluru","Anantapur","Kadapa","Chittoor","Srikakulam","Warangal","Karimnagar","Khammam","Nizamabad","Secunderabad","Bangalore","Chennai","Mumbai","Delhi","Pune","Goa","Kolkata","Jaipur","Ahmedabad","Mysore","Kochi","Coimbatore","Madurai"];
$stage = $_POST["stage"] ?? "book";
?>
<html><head><title>Ticketing - City to City Ride</title></head>
<body style="text-align:center;font-family:Arial;background:#f0f0f0">
<h1>🚖 Ticketing - City to City Ride</h1>

<?php if($stage=="book"){ ?>
<form method="POST" style="background:white;width:380px;margin:auto;padding:20px;border-radius:10px;text-align:left">
<input type="hidden" name="stage" value="booked">
<b>Name:</b><br><input name="name" placeholder="Name" required style="width:95%;padding:8px;margin:5px"><br>
<b>Email ID:</b><br><input name="email" type="email" placeholder="Email ID" required style="width:95%;padding:8px;margin:5px"><br>
<b>Phone Number:</b><br><input name="phone" placeholder="Phone Number" required style="width:95%;padding:8px;margin:5px"><br>
<b>Pickup City:</b><br><select name="from" style="width:95%;padding:8px;margin:5px"><?php foreach($cities as $c){ echo "<option>$c</option>"; } ?></select><br>
<b>Source Address:</b><br><textarea name="src_addr" placeholder="Source Address - Full Pickup Address" required style="width:95%;padding:8px;margin:5px"></textarea><br>
<b>Drop City:</b><br><select name="to" style="width:95%;padding:8px;margin:5px"><?php foreach($cities as $c){ echo "<option>$c</option>"; } ?></select><br>
<b>Destination Address:</b><br><textarea name="dst_addr" placeholder="Destination Address - Full Drop Address" required style="width:95%;padding:8px;margin:5px"></textarea><br>
<b>Vehicle:</b><br><select name="vehicle" style="width:95%;padding:8px;margin:5px"><option>Auto</option><option>Cab</option><option>SUV</option><option>Tempo</option></select><br><br>
<div style="text-align:center"><button type="submit" style="background:blue;color:white;padding:12px 25px;border:none;border-radius:5px">Book Ride</button></div>
</form>

<?php } elseif($stage=="booked"){
  $name=$_POST["name"]; $email=$_POST["email"]; $phone=$_POST["phone"];
  $from=$_POST["from"]; $to=$_POST["to"]; $src=$_POST["src_addr"]; $dst=$_POST["dst_addr"]; $vehicle=$_POST["vehicle"];
  $fi=array_search($from,$cities); $ti=array_search($to,$cities); $km=abs($fi-$ti)*30+40;
  $rate=["Auto"=>10,"Cab"=>15,"SUV"=>20,"Tempo"=>25][$vehicle]; $price=$km*$rate;
  $otp=rand(1000,9999);
?>
<div style="background:white;width:380px;margin:auto;padding:20px;border-radius:10px;text-align:left">
<h2 style="color:blue;text-align:center">Ride Booked! Enter OTP</h2>
<p><b>Name:</b> <?php echo $name; ?> | <b>Phone:</b> <?php echo $phone; ?></p>
<p><b>From:</b> <?php echo $from." - ".$src; ?></p>
<p><b>To:</b> <?php echo $to." - ".$dst; ?></p>
<p><b>Vehicle:</b> <?php echo $vehicle." | ".$km." KM | Rs.".$price; ?></p>
<p style="background:#ffffcc;padding:10px;text-align:center">Demo OTP: <b><?php echo $otp; ?></b><br>OTP sent to <?php echo $phone; ?></p>
<form method="POST" style="text-align:center">
<input type="hidden" name="stage" value="verify">
<input type="hidden" name="realotp" value="<?php echo $otp; ?>">
<input type="hidden" name="name" value="<?php echo $name; ?>">
<input type="hidden" name="price" value="<?php echo $price; ?>">
<input type="hidden" name="from" value="<?php echo $from; ?>">
<input type="hidden" name="to" value="<?php echo $to; ?>">
<input type="hidden" name="src_addr" value="<?php echo $src; ?>">
<input type="hidden" name="dst_addr" value="<?php echo $dst; ?>">
<input type="hidden" name="vehicle" value="<?php echo $vehicle; ?>">
<input name="userotp" placeholder="Enter 4-Digit Ride OTP" required style="width:90%;padding:10px;margin:5px;text-align:center;font-size:18px"><br><br>
<button type="submit" style="background:green;color:white;padding:12px 25px;border:none;border-radius:5px">Verify OTP & Start Ride</button>
</form>
</div>

<?php } elseif($stage=="verify"){
  if($_POST["userotp"]==$_POST["realotp"]){
    $name=$_POST["name"]; $price=$_POST["price"]; $from=$_POST["from"]; $to=$_POST["to"]; $src=$_POST["src_addr"]; $dst=$_POST["dst_addr"]; $vehicle=$_POST["vehicle"];
?>
<div style="background:white;width:380px;margin:auto;padding:20px;border-radius:10px">
<h2 style="color:green">OTP Verified! Ride Started! 🚖</h2>
<p><?php echo $name." - ".$from." (".$src.") TO ".$to." (".$dst.") - ".$vehicle." - Fare Rs.".$price; ?></p>
<form method="POST">
<input type="hidden" name="stage" value="payment">
<input type="hidden" name="name" value="<?php echo $name; ?>">
<input type="hidden" name="price" value="<?php echo $price; ?>">
<input type="hidden" name="from" value="<?php echo $from; ?>">
<input type="hidden" name="to" value="<?php echo $to; ?>">
<button type="submit" style="background:orange;color:white;padding:12px 25px;border:none;border-radius:5px">✅ Ride Complete</button>
</form>
</div>
<?php } else { echo "<h2 style='color:red'>Wrong OTP! Try Again</h2><a href='index.php'>Back</a>"; } ?>

<?php } elseif($stage=="payment"){
  $name=$_POST["name"]; $price=$_POST["price"]; $from=$_POST["from"]; $to=$_POST["to"];
?>
<div style="background:white;width:380px;margin:auto;padding:20px;border-radius:10px">
<h2 style="color:green">Ride Completed! 🎉 Now Pay</h2>
<p><?php echo $name." - ".$from." TO ".$to." - Fare: Rs.".$price; ?></p>
<form method="POST">
<input type="hidden" name="stage" value="paid">
<input type="hidden" name="name" value="<?php echo $name; ?>">
<input type="hidden" name="price" value="<?php echo $price; ?>">
<label><input type="radio" name="payment" value="UPI" checked> UPI</label>
<label><input type="radio" name="payment" value="Card"> Card</label>
<label><input type="radio" name="payment" value="Bank Transfer"> Bank Transfer</label>
<label><input type="radio" name="payment" value="COD"> COD</label><br><br>
<input name="payinfo" placeholder="UPI ID / Card No / Bank Acc" style="width:90%;padding:8px;margin:5px"><br><br>
<button type="submit" style="background:green;color:white;padding:12px 25px;border:none;border-radius:5px">Pay Rs.<?php echo $price; ?></button>
</form>
</div>

<?php } elseif($stage=="paid"){ ?>
<div style="background:white;width:380px;margin:auto;padding:20px;border-radius:10px">
<h2 style="color:green">Payment Successful! ✅</h2>
<p><?php echo "Thanks ".$_POST["name"]." - Paid Rs.".$_POST["price"]." via ".$_POST["payment"]; ?></p>
<a href="index.php"><button style="background:blue;color:white;padding:10px 20px;border:none">Book New Ride</button></a>
</div>
<?php } ?>
</body></html>
>>>>>>> Stashed changes
