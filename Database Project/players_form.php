<?php
include "db.php";

$message = "";

if(isset($_POST['add'])){
    $required = [
        'player_name' => 'Player Name',
        'age' => 'Age',
        'region' => 'Region',
        'rank' => 'Rank',
        'join_date' => 'Join Date',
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
            $stmt = $db->prepare("INSERT INTO players (player_name,age,region,`rank`,wins,losses,join_date,email) VALUES (?,?,?,?,?,?,?,?)");

            $stmt->execute([
                trim($_POST['player_name']),
                (int)$_POST['age'],
                $_POST['region'],
                $_POST['rank'],
                $_POST['wins'] === '' ? 0 : (int)$_POST['wins'],
                $_POST['losses'] === '' ? 0 : (int)$_POST['losses'],
                $_POST['join_date'],
                trim($_POST['email'])
            ]);

            $message = "<div style='color:green;'>Player added successfully.</div>";
        } catch (PDOException $e) {
            $message = "<div style='color:red;'>Could not save player. Please check the values and try again.</div>";
        }
    }
}


if(isset($_GET['delete'])){
    $db->exec("DELETE FROM players WHERE player_id = " . $_GET['delete']);
}
?>

<link rel="stylesheet" href="style.css">
<?php include "navbar.php"; ?>

<h2>Players Form</h2>

<?= $message ?>

<form method="post">

Player Name
<input name="player_name" required>

Age
<input name="age" type="number" min="5" max="120" required>

Region
<select name="region">
    <option value="NA">North America</option>
    <option value="EU">Europe</option>
    <option value="LA">Latin America</option>
    <option value="OC">Oceania</option>
    <option value="AS">Asia</option>
    <option value="JP">Japan</option>
</select>

Rank
<select name="rank">
    <option value="Rookie">Rookie</option>
    <option value="Bronze">Bronze</option>
    <option value="Gold">Gold</option>
    <option value="Platinum">Platinum</option>
    <option value="Diamond">Diamond</option>
    <option value="Master">Master</option>
</select>

Wins
<input name="wins">

Losses
<input name="losses">

Join Date
<input name="join_date" type="date" required>

Email
<input name="email" type="email" required>

<button name="add">Add Player</button>

</form>

<h3>Players list</h3>

<table border="1">
    <tr>
        <th>Name</th>
        <th>Rank</th>
        <th>Delete</th>
    </tr>

<?php
$rows = $db->query("SELECT * FROM players");

foreach($rows as $r){
    echo "<tr>";
    echo "<td>" . $r['player_name'] . "</td>";
    echo "<td>" . $r['rank'] . "</td>";
    echo "<td><a href='?delete=" . $r['player_id'] . "'>Delete</a></td>";
    echo "</tr>";
}
?>

</table>