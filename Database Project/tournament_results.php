<?php
include "db.php";

$message = "";

function columnExists(PDO $db, string $table, string $column): bool {
    $stmt = $db->prepare(
        "SELECT COUNT(*)
         FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE()
           AND TABLE_NAME = ?
           AND COLUMN_NAME = ?"
    );
    $stmt->execute([$table, $column]);
    return (int)$stmt->fetchColumn() > 0;
}

$playersHasWinLoss = columnExists($db, 'players', 'wins') && columnExists($db, 'players', 'losses');
$decksHasWinLoss = columnExists($db, 'decks', 'wins') && columnExists($db, 'decks', 'losses');

$tournaments = $db->query("SELECT tournament_id, tournament_name FROM tournaments ORDER BY start_date DESC, tournament_name ASC")->fetchAll(PDO::FETCH_ASSOC);

if (isset($_POST['update'])) {
    $selectedTournamentForUpdate = isset($_POST['tournament_id']) ? (int)$_POST['tournament_id'] : 0;

    if ($selectedTournamentForUpdate <= 0) {
        $message = "<div style='color:red;'>Please select a tournament first.</div>";
    } elseif (empty($_POST['match_wins']) || !is_array($_POST['match_wins'])) {
        $message = "<div style='color:red;'>No player results were submitted to update.</div>";
    } else {
        try {
            $db->beginTransaction();

            foreach ($_POST['match_wins'] as $player_id => $match_wins) {
                $player_id = (int)$player_id;

                if (!isset($_POST['match_losses'][$player_id], $_POST['points'][$player_id], $_POST['placement'][$player_id])) {
                    continue;
                }

                $placementRaw = trim((string)$_POST['placement'][$player_id]);
                $placement = $placementRaw === '' ? null : (int)$placementRaw;

                $stmt = $db->prepare(
                    "UPDATE tournament_players
                     SET match_wins = ?, match_losses = ?, points = ?, placement = ?
                     WHERE tournament_id = ? AND player_id = ?"
                );

                $stmt->execute([
                    max(0, (int)$match_wins),
                    max(0, (int)$_POST['match_losses'][$player_id]),
                    max(0, (int)$_POST['points'][$player_id]),
                    $placement,
                    $selectedTournamentForUpdate,
                    $player_id
                ]);
            }

            if ($playersHasWinLoss) {
                // Sync player totals from all recorded tournament results.
                $db->exec("UPDATE players SET wins = 0, losses = 0");
                $db->exec(
                    "UPDATE players p
                     JOIN (
                        SELECT player_id,
                               SUM(match_wins) AS total_wins,
                               SUM(match_losses) AS total_losses
                        FROM tournament_players
                        GROUP BY player_id
                     ) tp ON p.player_id = tp.player_id
                     SET p.wins = COALESCE(tp.total_wins, 0),
                         p.losses = COALESCE(tp.total_losses, 0)"
                );
            }

            if ($decksHasWinLoss) {
                // Sync deck totals from all recorded tournament results.
                $db->exec("UPDATE decks SET wins = 0, losses = 0");
                $db->exec(
                    "UPDATE decks d
                     JOIN (
                        SELECT deck_id,
                               SUM(match_wins) AS total_wins,
                               SUM(match_losses) AS total_losses
                        FROM tournament_players
                        GROUP BY deck_id
                     ) tp ON d.deck_id = tp.deck_id
                     SET d.wins = COALESCE(tp.total_wins, 0),
                         d.losses = COALESCE(tp.total_losses, 0)"
                );
            }

            $db->commit();
            header("Location: " . $_SERVER['PHP_SELF'] . "?tournament_id=" . $selectedTournamentForUpdate . "&success=1");
            exit;
        } catch (PDOException $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            $message = "<div style='color:red;'>Could not update results. Please check the values and try again.</div>";
        }
    }
}

$selected_tournament = isset($_POST['tournament_id'])
    ? (int)$_POST['tournament_id']
    : (isset($_GET['tournament_id']) ? (int)$_GET['tournament_id'] : 0);

if (isset($_GET['success'])) {
    $message = "<div style='color:green;'>Results updated successfully.</div>";
}

$players = [];
if ($selected_tournament > 0) {
    $stmt = $db->prepare(
        "SELECT tp.*, p.player_name, d.deck_name
         FROM tournament_players tp
         JOIN players p ON tp.player_id = p.player_id
         LEFT JOIN decks d ON tp.deck_id = d.deck_id
         WHERE tp.tournament_id = ?
         ORDER BY COALESCE(tp.placement, 9999) ASC, p.player_name ASC"
    );
    $stmt->execute([$selected_tournament]);
    $players = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>

<link rel="stylesheet" href="style.css">
<?php include "navbar.php"; ?>

<div class="container">
<h2>Enter Tournament Results</h2>
<?= $message ?>

<form method="post">
    <label>Select Tournament</label>
    <select name="tournament_id" onchange="this.form.submit()" required>
        <option value="">-- Select --</option>
        <?php foreach ($tournaments as $t): ?>
            <option value="<?= $t['tournament_id'] ?>" <?= ($selected_tournament === (int)$t['tournament_id']) ? 'selected' : '' ?>>
                <?= htmlspecialchars($t['tournament_name']) ?>
            </option>
        <?php endforeach; ?>
    </select>
</form>

<?php if ($selected_tournament > 0 && !$players): ?>
    <div style="color:#ddd; margin-top: 12px;">No registered players found for this tournament.</div>
<?php endif; ?>

<?php if ($players): ?>
<form method="post">
    <input type="hidden" name="tournament_id" value="<?= $selected_tournament ?>">
    <table border="1" cellpadding="8" cellspacing="0">
        <tr>
            <th>Player</th>
            <th>Deck</th>
            <th>Wins</th>
            <th>Losses</th>
            <th>Points</th>
            <th>Placement</th>
        </tr>
        <?php foreach ($players as $p): ?>
        <tr>
            <td><?= htmlspecialchars($p['player_name']) ?></td>
            <td><?= htmlspecialchars($p['deck_name'] ?? 'None') ?></td>
            <td><input type="number" min="0" name="match_wins[<?= (int)$p['player_id'] ?>]" value="<?= (int)$p['match_wins'] ?>" required></td>
            <td><input type="number" min="0" name="match_losses[<?= (int)$p['player_id'] ?>]" value="<?= (int)$p['match_losses'] ?>" required></td>
            <td><input type="number" min="0" name="points[<?= (int)$p['player_id'] ?>]" value="<?= (int)$p['points'] ?>" required></td>
            <td><input type="number" min="1" name="placement[<?= (int)$p['player_id'] ?>]" value="<?= $p['placement'] === null ? '' : (int)$p['placement'] ?>"></td>
        </tr>
        <?php endforeach; ?>
    </table>
    <button name="update">Update All Results</button>
</form>
<?php endif; ?>
</div>
