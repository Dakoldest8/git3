<?php
include "db.php";

$message = "";

$decks = $db->query("SELECT deck_id, deck_name FROM decks ORDER BY deck_name")->fetchAll();
$cards = $db->query("SELECT card_id, card_name FROM cards ORDER BY card_name")->fetchAll();

if(isset($_POST['add'])){
    $required = [
        'deck_id' => 'Deck',
        'card_id' => 'Card',
        'quantity' => 'Quantity'
    ];

    $missing = [];
    foreach ($required as $field => $label) {
        if (!isset($_POST[$field]) || trim((string)$_POST[$field]) === '') {
            $missing[] = $label;
        }
    }

    if ($missing) {
        $message = "<div style='color:red;'>Please fill in: " . htmlspecialchars(implode(', ', $missing)) . ".</div>";
    } elseif ((int)$_POST['quantity'] < 1 || (int)$_POST['quantity'] > 60) {
        $message = "<div style='color:red;'>Quantity must be between 1 and 60.</div>";
    } else {
        try {
            $stmt = $db->prepare("INSERT INTO deck_cards (deck_id,card_id,quantity,card_role,note) VALUES (?,?,?,?,?)");
            $stmt->execute([
                (int)$_POST['deck_id'],
                (int)$_POST['card_id'],
                (int)$_POST['quantity'],
                trim((string)($_POST['card_role'] ?? '')),
                trim((string)($_POST['note'] ?? ''))
            ]);
            header("Location: " . $_SERVER['PHP_SELF'] . "?success=1");
            exit;
        } catch (PDOException $e) {
            $message = "<div style='color:red;'>Could not add card to deck. This card may already exist in the selected deck.</div>";
        }
    }
}

if(isset($_GET['success'])) {
    $message = "<div style='color:green;'>Card added to deck successfully.</div>";
}
?>


<link rel="stylesheet" href="style.css">
<?php include "navbar.php"; ?>

<div style="display: flex; gap: 20px;">
    
   
    <div style="flex: 1;">
        <h2>Deck Cards Form</h2>
        <?= $message ?>
        <form method="post">
            <label>Select Deck</label>
            <select name="deck_id" id="deck_select" required onchange="updatePreview()">
                <option value="">-- Choose Deck --</option>
                <?php foreach($decks as $d): ?>
                    <option value="<?= $d['deck_id'] ?>"><?= htmlspecialchars($d['deck_name']) ?></option>
                <?php endforeach; ?>
            </select>

            <label>Select Card</label>
            <select name="card_id" required>
                <option value="">-- Choose Card --</option>
                <?php foreach($cards as $c): ?>
                    <option value="<?= $c['card_id'] ?>"><?= htmlspecialchars($c['card_name']) ?></option>
                <?php endforeach; ?>
            </select>

            <label>Quantity</label>
            <input type="number" name="quantity" min="1" max="60" value="1">

            <label>Card Role</label>
            <input name="card_role" placeholder="e.g. Main Deck">

            <label>Note</label>
            <input name="note">

            <button name="add">Add Card to Deck</button>
        </form>
    </div>

    
    <div id="deck-preview" style="flex: 0 0 35%; padding: 20px; border: 1px solid #ffffff; background: #0c0c0c;">
        <h3>Deck Preview</h3>
        <div id="preview-content">Select a deck to see cards...</div>
    </div>

</div>


<script>
function updatePreview() {
    const deckId = document.getElementById('deck_select').value;
    const content = document.getElementById('preview-content');
    
    if (!deckId) {
        content.innerHTML = "Select a deck to see cards...";
        return;
    }

    fetch('get_decks_content.php?deck_id=' + deckId)
        .then(response => response.text())
        .then(html => {
            content.innerHTML = html;
        });
}
</script>
