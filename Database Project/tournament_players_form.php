<?php
include "db.php";

$message = ""; 


$tournaments = $db->query("SELECT tournament_id, tournament_name FROM tournaments")->fetchAll();
$players     = $db->query("SELECT player_id, player_name FROM players")->fetchAll();
$decks       = $db->query("SELECT deck_id, deck_name FROM decks")->fetchAll();

if(isset($_POST['add'])){
    $required = [
        'tournament_id' => 'Tournament',
        'player_id' => 'Player',
        'deck_id' => 'Deck'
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
    
    $check = $db->prepare("SELECT COUNT(*) FROM tournament_players WHERE tournament_id = ? AND player_id = ?");
    $check->execute([$_POST['tournament_id'], $_POST['player_id']]);
    
    if($check->fetchColumn() > 0) {
        $message = "<div style='color:red;'>Error: This player is already registered for this tournament.</div>";
    } else {
        try {
            $stmt = $db->prepare("INSERT INTO tournament_players 
                (tournament_id, player_id, deck_id, placement, match_wins, match_losses, points) 
                VALUES (?,?,?,?,?,?,?)");

            $placement = isset($_POST['placement']) && $_POST['placement'] !== '' ? (int)$_POST['placement'] : null;

            $stmt->execute([
                (int)$_POST['tournament_id'],
                (int)$_POST['player_id'],
                (int)$_POST['deck_id'],
                $placement,
                (int)($_POST['match_wins'] ?? 0),
                (int)($_POST['match_losses'] ?? 0),
                (int)($_POST['points'] ?? 0)
            ]);

            header("Location: " . $_SERVER['PHP_SELF'] . "?success=1");
            exit;
        } catch (PDOException $e) {
            $message = "<div style='color:red;'>Could not add tournament entry. Make sure the selected deck belongs to an existing player and all values are valid.</div>";
        }
    }
    }
}

if(isset($_GET['success'])) $message = "<div style='color:green;'>Player successfully added!</div>";
?>

<link rel="stylesheet" href="style.css">
<?php include "navbar.php"; ?>

<h2>Tournament Registration</h2>


<?= $message ?>

<form method="post">
    <label>Tournament</label>
    <select name="tournament_id" required>
        <option value="">-- Select --</option>
        <?php foreach($tournaments as $t): ?>
            <option value="<?= $t['tournament_id'] ?>"><?= htmlspecialchars($t['tournament_name']) ?></option>
        <?php endforeach; ?>
    </select>

    <label>Player</label>
    <select name="player_id" required>
        <option value="">-- Select --</option>
        <?php foreach($players as $p): ?>
            <option value="<?= $p['player_id'] ?>"><?= htmlspecialchars($p['player_name']) ?></option>
        <?php endforeach; ?>
    </select>

    <label>Deck</label>
    <select name="deck_id" required>
        <option value="">-- Select --</option>
        <?php foreach($decks as $d): ?>
            <option value="<?= $d['deck_id'] ?>"><?= htmlspecialchars($d['deck_name']) ?></option>
        <?php endforeach; ?>
    </select>

    <label>Placement (optional)</label>
    <input type="number" name="placement" min="1" placeholder="e.g. 1">

    <label>Match Wins</label>
    <input type="number" name="match_wins" min="0" value="0" required>

    <label>Match Losses</label>
    <input type="number" name="match_losses" min="0" value="0" required>

    <label>Points</label>
    <input type="number" name="points" min="0" value="0" required>

  

    <button name="add" type="submit">Add Entry</button>
</form>
