<?php
session_start();
$mongo = new MongoDB\Driver\Manager("mongodb://mongo:27017");

if(isset($_POST['login'])){
    if($_POST['user']=='admin' && $_POST['pass']=='pardhu123'){ 
        $_SESSION['role']='admin'; 
    } else { 
        echo "<script>alert('Wrong Password bro!')</script>"; 
    }
}

// Only Admin can access - Loop Hole Close!
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}
?>
if(isset($_GET['done'])){
  $bulk=new MongoDB\Driver\BulkWrite;
  $bulk->update(['_id'=>new MongoDB\BSON\ObjectId($_GET['done'])], ['$set'=>['status'=>'Done']]);
  $mongo->executeBulkWrite('ticketing.tickets',$bulk);
}
if(isset($_GET['delete'])){
  $bulk=new MongoDB\Driver\BulkWrite;
  $bulk->delete(['_id'=>new MongoDB\BSON\ObjectId($_GET['delete'])]);
  $mongo->executeBulkWrite('ticketing.tickets',$bulk);
}
if(isset($_GET['logout'])){ session_destroy(); header("Location: admin.php"); exit; }
$query=new MongoDB\Driver\Query([],['sort'=>['_id'=>-1]]);
$tickets=$mongo->executeQuery('ticketing.tickets',$query);
?>
<!DOCTYPE html><html><body style="font-family:Arial;max-width:850px;margin:auto;padding:20px;background:#0f172a;color:white">
<?php if(!isset($_SESSION['admin'])){ ?>
<h1>🔐 Admin Login</h1>
<form method="POST"><input name="user" placeholder="admin" style="width:100%;padding:12px;margin:5px 0"><input name="pass" type="password" placeholder="pardhu123" style="width:100%;padding:12px;margin:5px 0"><button name="login" style="background:#2563eb;color:white;padding:12px;width:100%;border:none;border-radius:8px">LOGIN</button></form>
<?php } else { ?>
<h1>👨‍💼 Admin Dashboard - MongoDB</h1><a href="?logout=1" style="color:red">Logout</a><br><br>
<?php foreach($tickets as $t){ ?>
<div style="background:white;color:black;padding:12px;margin:10px 0;border-radius:8px">
<b><?=$t->title?></b> - <?=$t->status?><br>By: <?=$t->name?> | <?=$t->priority?> | <?=$t->date?><br><?=$t->desc?><br>
<a href="?done=<?=$t->_id?>">✅ Done</a> | <a href="?delete=<?=$t->_id?>" style="color:red">🗑️ Delete</a>
</div>
<?php } } ?>
</body></html>
