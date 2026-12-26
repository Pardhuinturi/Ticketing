<?php
session_start();
if(isset($_POST['login'])){
  if($_POST['user']=='admin' && $_POST['pass']=='pardhu123'){
    $_SESSION['admin']=1;
  } else { $err="Wrong Login!"; }
}
if(isset($_GET['logout'])){ session_destroy(); header("Location: admin.php"); exit; }
if(!isset($_SESSION['admin'])){
  echo '<h2>Pardhu Ticketing - Admin Login</h2>';
  if(isset($err)) echo "<p style=color:red>$err</p>";
  echo '<form method="POST"><input name="user" placeholder="Username" required><br><br><input type="password" name="pass" placeholder="Password" required><br><br><button name="login">Login</button></form>';
  exit;
}
echo '<h2>Admin Dashboard - Pardhu Ticketing</h2><a href="?logout=1">Logout</a><hr>';
try{
  $m = new MongoDB\Driver\Manager("mongodb://ticketing-mongo:27017");
  $q = new MongoDB\Driver\Query([]);
  $tickets = $m->executeQuery("ticketdb.tickets", $q);
  echo '<table border=1 cellpadding=10><tr><th>Name</th><th>Email</th><th>Issue</th><th>Status</th></tr>';
  foreach($tickets as $t){
    echo "<tr><td>".($t->name??'')."</td><td>".($t->email??'')."</td><td>".($t->issue??$t->message??'')."</td><td>".($t->status??'New')."</td></tr>";
  }
  echo '</table>';
} catch(Exception $e){ echo "MongoDB Error: ".$e->getMessage(); }
?>
