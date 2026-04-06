<?php
include "db.php";

$players = $db->query("SELECT player_id, player_name FROM players")->fetchAll(PDO::FETCH_ASSOC);
$formats = ["Advanced", "Traditional", "Speed Duel","Common Charity"];
$message = "";

if(isset($_POST['add'])){
    $required = [
        'deck_name' => 'Deck Name',
        'player_id' => 'Player',
        'theme' => 'Theme',
        'creation_date' => 'Creation Date',
        'format' => 'Format'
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
            $stmt = $db->prepare("INSERT INTO decks
            (deck_name,player_id,theme,wins,losses,creation_date,format)
            VALUES (?,?,?,?,?,?,?)");

            $stmt->execute([
                trim($_POST['deck_name']),
                (int)$_POST['player_id'],
                trim($_POST['theme']),
                $_POST['wins'] === '' ? 0 : (int)$_POST['wins'],
                $_POST['losses'] === '' ? 0 : (int)$_POST['losses'],
                $_POST['creation_date'],
                $_POST['format']
            ]);

            $message = "<div style='color:green;'>Deck added successfully.</div>";
        } catch (PDOException $e) {
            $message = "<div style='color:red;'>Could not save deck. Please verify player, date, and other values.</div>";
        }
    }
}
?>

<link rel="stylesheet" href="style.css">
<?php include "navbar.php"; ?>

<h2>Decks Form</h2>

<?= $message ?>

<form method="post">

Deck Name
<input name="deck_name" required>

Player ID
<select name="player_id" required>
    <option value="">-- Select Player --</option>
    <?php foreach($players as $p): ?>
        <option value="<?= $p['player_id'] ?>">
            <?= $p['player_name'] ?>
        </option>
    <?php endforeach; ?>
</select>

Theme
<input name="theme" required>

Wins
<input name="wins" type="number" min="0" value="0">

Losses
<input name="losses" type="number" min="0" value="0">

Creation Date
<input type="date" name="creation_date" required>

Format
<label>Format</label>
    <select name="format" required>
        <option value="">-- Select Format --</option>
        <?php foreach($formats as $f): ?>
            <option value="<?= $f ?>"><?= $f ?></option>
        <?php endforeach; ?>
    </select>

<button name="add">Add Deck</button>

</form>
