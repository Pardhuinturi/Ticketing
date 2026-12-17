<?php
// TICKETING - City to City Ride App
$routes = [
  "Guntur-Vijayawada" => 65,
  "Guntur-Hyderabad" => 270,
  "Guntur-Ongole" => 110,
  "Vijayawada-Hyderabad" => 275,
];
$rates = ["bike"=>8, "auto"=>12, "car"=>15];
$booking = null;

if($_SERVER['REQUEST_METHOD']=='POST'){
  $from = $_POST['from']; $to = $_POST['to'];
  $vehicle = $_POST['vehicle'];
  $key = "$from-$to";
  $distance = $routes[$key] ?? 50;
  $price = $distance * $rates[$vehicle];
  $ticketId = "TKT".rand(1000,9999);
  $booking = [
    "ticket" => $ticketId,
    "from" => $from, "to" => $to,
    "vehicle" => $vehicle, "distance" => $distance,
    "price" => $price, "date" => $_POST['date'],
    "name" => $_POST['name'], "case_id" => $_POST['case_id'],
    "email" => $_POST['email'],
    "pickup" => $_POST['pickup_address'],
    "destination" => $_POST['destination_address'],
  ];
}
?>
<!DOCTYPE html><html><head><title>Ticketing - Ride App</title>
<style>body{font-family:Arial;background:#f4f4f4;padding:20px} .box{background:#fff;padding:20px;border-radius:10px;max-width:600px;margin:auto} input,select,textarea{width:100%;padding:10px;margin:5px 0} button{background:#ff5722;color:#fff;padding:12px;border:none;width:100%;font-size:18px;border-radius:5px} .success{background:#e8f5e9;padding:15px;border-radius:8px}</style>
</head><body><div class="box">
<h1>🎫 TICKETING</h1><p>City to City Ride App - Bike | Auto | Car</p>

<?php if($booking): ?>
<div class="success">
<h2>✅ Booked Successfully!</h2>
<b>Ticket:</b> <?=$booking['ticket']?><br>
<b>Route:</b> <?=$booking['from']?> -> <?=$booking['to']?> (<?=$booking['distance']?> KM)<br>
<b>Vehicle:</b> <?=ucfirst($booking['vehicle'])?> - <b>Rs. <?=$booking['price']?></b><br>
<b>Name:</b> <?=$booking['name']?> | <b>Case ID:</b> <?=$booking['case_id']?><br>
<b>Email:</b> <?=$booking['email']?><br>
<b>Pickup:</b> <?=$booking['pickup']?><br>
<b>Destination:</b> <?=$booking['destination']?><br>
</div><hr><a href="">Book Another Ride</a>
<?php else: ?>

<form method="POST">
<label>FROM:</label><select name="from"><option>Guntur</option><option>Vijayawada</option></select>
<label>TO:</label><select name="to"><option>Vijayawada</option><option>Hyderabad</option><option>Ongole</option></select>
<label>DATE:</label><input type="date" name="date" required>

<h3>Select Vehicle:</h3>
<input type="radio" name="vehicle" value="bike" checked style="width:auto"> 🏍️ Bike - Rs.8/KM<br>
<input type="radio" name="vehicle" value="auto" style="width:auto"> 🛺 Auto - Rs.12/KM<br>
<input type="radio" name="vehicle" value="car" style="width:auto"> 🚕 Car - Rs.15/KM<br>

<h3>Passenger Details</h3>
<input type="text" name="name" placeholder="Full Name - Ex: Pardhu Inturi" required>
<input type="text" name="case_id" placeholder="Case ID - Ex: CASE-1234" required>
<input type="email" name="email" placeholder="Email - pardhu@gmail.com" required>
<textarea name="pickup_address" placeholder="Pickup Address - Ex: Arundelpet, Guntur, AP" required></textarea>
<textarea name="destination_address" placeholder="Destination Address - Ex: Benz Circle, Vijayawada, AP" required></textarea>
<button type="submit">BOOK RIDE - TICKETING 🎫</button>
</form>
<?php endif; ?>
</div></body></html>
