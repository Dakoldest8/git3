<?php include "db.php"; ?>
<link rel="stylesheet" href="style.css">
<?php include "navbar.php"; ?>

<div class="container">
<h2>Players</h2>

<?php $message = ""; ?>

<form method="post">
<input name="name" placeholder="Name">
<input name="age" placeholder="Age">
<input name="region" placeholder="Region">

<select name="rank">
<option>Rookie</option><option>Bronze</option><option>Silver</option>
<option>Gold</option><option>Platinum</option><option>Diamond</option><option>Master</option>
</select>

<input name="email" placeholder="Email">
<button name="add">Add</button>
</form>

<?php
if(isset($_POST['add'])){
    $required = [
        'name' => 'Name',
        'age' => 'Age',
        'region' => 'Region',
        'rank' => 'Rank',
        'email' => 'Email'
    ];

    $missing = [];
    foreach ($required as $field => $label) {
        if (!isset($_POST[$field]) || trim((string)$_POST[$field]) === '') {
            $missing[] = $label;
        }
    }

    if ($missing) {
        $message = "<div style='color:red;'>Please fill in: " . htmlspecialchars(implode(', ', $missing)) . ".</div>";
    } elseif (!filter_var($_POST['email'], FILTER_VALIDATE_EMAIL)) {
        $message = "<div style='color:red;'>Please enter a valid email address.</div>";
    } elseif ((int)$_POST['age'] < 5 || (int)$_POST['age'] > 120) {
        $message = "<div style='color:red;'>Age must be between 5 and 120.</div>";
    } else {
        try {
            $stmt = $db->prepare(" 
            INSERT INTO players(player_name, age, region, `rank`, wins, losses, join_date, email)
            VALUES (?,?,?,?,0,0,CURDATE(),?)
            ");
            $stmt->execute([
                trim($_POST['name']),
                (int)$_POST['age'],
                trim($_POST['region']),
                $_POST['rank'],
                trim($_POST['email'])
            ]);
            $message = "<div style='color:green;'>Player added successfully.</div>";
        } catch (PDOException $e) {
            $message = "<div style='color:red;'>Could not save player. Please check your input and try again.</div>";
        }
    }
}
?>

<?= $message ?>

<table>
<tr><th>Name</th><th>Rank</th></tr>
<?php
foreach($db->query("SELECT player_name, `rank` FROM players ORDER BY player_name") as $r){
    echo "<tr><td>" . htmlspecialchars($r['player_name']) . "</td><td>" . htmlspecialchars($r['rank']) . "</td></tr>";
}
?>
</table>
</div>