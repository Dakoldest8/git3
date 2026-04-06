<?php include "db.php"; ?>
<link rel="stylesheet" href="style.css">
<?php include "navbar.php"; ?>

<div class="container">
<h2>Decks</h2>

<?php $message = ""; ?>

<form method="post">
<input name="deck_name" placeholder="Deck Name">

<select name="player_id">
<?php
foreach($db->query("SELECT * FROM players") as $p){
    echo "<option value='{$p['player_id']}'>{$p['player_name']}</option>";
}
?>
</select>

<button name="add">Add</button>
</form>

<?php
if(isset($_POST['add'])){
    $required = [
        'deck_name' => 'Deck Name',
        'player_id' => 'Player'
    ];

    $missing = [];
    foreach ($required as $field => $label) {
        if (!isset($_POST[$field]) || trim((string)$_POST[$field]) === '') {
            $missing[] = $label;
        }
    }

    if ($missing) {
        $message = "<div style='color:red;'>Please fill in: " . htmlspecialchars(implode(', ', $missing)) . ".</div>";
    } else {
        try {
            $stmt = $db->prepare(" 
            INSERT INTO decks(deck_name, player_id, theme, wins, losses, creation_date, format)
            VALUES (?,?,?,0,0,CURDATE(),'Standard')
            ");
            $stmt->execute([
                trim($_POST['deck_name']),
                (int)$_POST['player_id'],
                "Custom Theme"
            ]);
            $message = "<div style='color:green;'>Deck added successfully.</div>";
        } catch (PDOException $e) {
            $message = "<div style='color:red;'>Could not save deck. Please verify the selected player and try again.</div>";
        }
    }
}
?>

<?= $message ?>

<table>
<tr><th>Deck</th><th>Player</th></tr>
<?php
$q = $db->query("SELECT decks.*, players.player_name FROM decks JOIN players ON decks.player_id=players.player_id");
foreach($q as $d){
echo "<tr><td>{$d['deck_name']}</td><td>{$d['player_name']}</td></tr>";
}
?>
</table>
</div>