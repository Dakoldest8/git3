    <?php
/**
 * Shared SQL query definitions for the analytics pages.
 */

include 'db.php';

/**
 * Checks if a column exists in the active database schema.
 */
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

$playerWinsExpr = columnExists($db, 'players', 'wins') ? 'p.wins' : '0';
$playerLossesExpr = columnExists($db, 'players', 'losses') ? 'p.losses' : '0';
$deckWinsExpr = columnExists($db, 'decks', 'wins') ? 'd.wins' : '0';
$deckLossesExpr = columnExists($db, 'decks', 'losses') ? 'd.losses' : '0';

$query1GroupByWinLoss = (strpos($playerWinsExpr, 'p.') === 0 && strpos($playerLossesExpr, 'p.') === 0)
    ? ', p.wins, p.losses'
    : '';

$query2GroupByWinLoss = '';

$query2WinLossFilter = '';

$query5GroupByWinLoss = '';

// ============================================
// SQL QUERIES
// ============================================

/**
 * QUERY 1: Player Performance Overview (SELECT with JOIN and AGGREGATE)
 * Displays players with their win rates and total tournament placements
 */
$query1 = "
SELECT 
    p.player_id,
    p.player_name,
    p.rank,
    p.region,
    DATEDIFF(CURDATE(), p.join_date) AS days_active,
    ({$playerWinsExpr} + {$playerLossesExpr}) AS total_matches,
    CASE 
        WHEN ({$playerWinsExpr} + {$playerLossesExpr}) = 0 THEN 0
        ELSE ROUND(({$playerWinsExpr} / ({$playerWinsExpr} + {$playerLossesExpr}) * 100), 2)
    END AS win_rate_percent,
    COUNT(DISTINCT tp.tournament_id) AS tournaments_entered,
    AVG(tp.points) AS avg_tournament_points
FROM players p
LEFT JOIN tournament_players tp ON p.player_id = tp.player_id
GROUP BY p.player_id, p.player_name, p.rank, p.region, p.join_date{$query1GroupByWinLoss}
ORDER BY win_rate_percent DESC, total_matches DESC
";

/**
 * QUERY 2: Deck Performance Analysis (COMPOUND SELECT - UNION)
 * Shows top performing decks and their statistics
 */
$query2 = "
SELECT 
    d.deck_name,
    p.player_name,
    'Active Deck' AS deck_status,
    d.theme,
    COALESCE(tp_stats.total_wins, {$deckWinsExpr}) AS wins,
    COALESCE(tp_stats.total_losses, {$deckLossesExpr}) AS losses,
    CASE 
        WHEN (COALESCE(tp_stats.total_wins, {$deckWinsExpr}) + COALESCE(tp_stats.total_losses, {$deckLossesExpr})) = 0 THEN 0
        ELSE ROUND((COALESCE(tp_stats.total_wins, {$deckWinsExpr}) / (COALESCE(tp_stats.total_wins, {$deckWinsExpr}) + COALESCE(tp_stats.total_losses, {$deckLossesExpr})) * 100), 2)
    END AS win_rate,
    COUNT(DISTINCT dc.card_id) AS total_unique_cards,
    SUM(dc.quantity) AS total_cards_in_deck
FROM decks d
JOIN players p ON d.player_id = p.player_id
LEFT JOIN deck_cards dc ON d.deck_id = dc.deck_id
LEFT JOIN (
    SELECT deck_id,
           SUM(match_wins) AS total_wins,
           SUM(match_losses) AS total_losses
    FROM tournament_players
    GROUP BY deck_id
) tp_stats ON d.deck_id = tp_stats.deck_id
{$query2WinLossFilter}
GROUP BY d.deck_id, d.deck_name, p.player_name, d.theme{$query2GroupByWinLoss}
ORDER BY win_rate DESC, wins DESC
";

/**
 * QUERY 3: Tournament Results Summary (MULTIPLE JOINs with AGGREGATE)
 * Shows tournament details with player statistics
 */
$query3 = "
SELECT 
    t.tournament_id,
    t.tournament_name,
    t.location,
    t.start_date,
    t.end_date,
    t.format,
    t.prize_pool,
    COUNT(DISTINCT tp.player_id) AS participants,
    AVG(tp.match_wins) AS avg_match_wins,
    MAX(tp.points) AS highest_points,
    MIN(tp.points) AS lowest_points,
    ROUND(AVG(tp.points), 2) AS avg_tournament_points
FROM tournaments t
LEFT JOIN tournament_players tp ON t.tournament_id = tp.tournament_id
GROUP BY t.tournament_id, t.tournament_name, t.location, t.start_date, t.end_date, t.format, t.prize_pool
ORDER BY t.start_date DESC, participants DESC
";

/**
 * QUERY 4: Card Popularity and Meta Analysis (AGGREGATE with HAVING)
 * Shows most used cards across all decks
 */
$query4 = "
SELECT 
    c.card_id,
    c.card_name,
    c.card_type,
    c.attribute,
    c.rarity,
    COUNT(dc.deck_id) AS decks_using_card,
    SUM(dc.quantity) AS total_quantity_used,
    ROUND(AVG(dc.quantity), 2) AS avg_quantity_per_deck,
    ROUND((COUNT(dc.deck_id) / (SELECT COUNT(DISTINCT deck_id) FROM deck_cards)) * 100, 2) AS percentage_of_decks
FROM cards c
LEFT JOIN deck_cards dc ON c.card_id = dc.card_id
GROUP BY c.card_id, c.card_name, c.card_type, c.attribute, c.rarity
HAVING COUNT(dc.deck_id) > 0
ORDER BY decks_using_card DESC, total_quantity_used DESC
LIMIT 20
";

/**
 * QUERY 5: Regional Leaderboard (SORTED RANKINGS)
 * Shows top players by region with their achievements
 */
$query5 = "
SELECT 
    p.region,
    p.player_id,
    p.player_name,
    p.rank,
    COALESCE(tp_stats.total_wins, {$playerWinsExpr}) AS wins,
    COALESCE(tp_stats.total_losses, {$playerLossesExpr}) AS losses,
    p.age,
    CASE
        WHEN (COALESCE(tp_stats.total_wins, {$playerWinsExpr}) + COALESCE(tp_stats.total_losses, {$playerLossesExpr})) = 0 THEN 0
        ELSE ROUND((COALESCE(tp_stats.total_wins, {$playerWinsExpr}) / (COALESCE(tp_stats.total_wins, {$playerWinsExpr}) + COALESCE(tp_stats.total_losses, {$playerLossesExpr})) * 100), 2)
    END AS win_percentage,
    COALESCE(deck_stats.deck_count, 0) AS total_decks,
    COALESCE(tp_stats.tournament_count, 0) AS tournaments_participated
FROM players p
LEFT JOIN (
    SELECT player_id, COUNT(DISTINCT deck_id) AS deck_count
    FROM decks
    GROUP BY player_id
) deck_stats ON p.player_id = deck_stats.player_id
LEFT JOIN (
    SELECT player_id,
           SUM(match_wins) AS total_wins,
           SUM(match_losses) AS total_losses,
           COUNT(DISTINCT tournament_id) AS tournament_count
    FROM tournament_players
    GROUP BY player_id
) tp_stats ON p.player_id = tp_stats.player_id
GROUP BY p.player_id, p.player_name, p.rank, p.region, p.age{$query5GroupByWinLoss}
ORDER BY p.region ASC, wins DESC
";

/**
 * QUERY 6: High-Value Deck Composition (DETAILED ANALYSIS)
 * Shows expensive/rare decks with card breakdowns
 */
$query6 = "
SELECT 
    d.deck_id,
    d.deck_name,
    p.player_name,
    d.theme,
    d.format,
    COUNT(DISTINCT c.card_type) AS card_type_variety,
    COUNT(DISTINCT c.attribute) AS attribute_variety,
    SUM(CASE WHEN c.rarity = 'Ultra Rare' THEN 1 ELSE 0 END) AS ultra_rare_count,
    SUM(CASE WHEN c.rarity = 'Super Rare' THEN 1 ELSE 0 END) AS super_rare_count,
    SUM(CASE WHEN c.rarity = 'Rare' THEN 1 ELSE 0 END) AS rare_count,
    SUM(dc.quantity) AS total_cards
FROM decks d
JOIN players p ON d.player_id = p.player_id
LEFT JOIN deck_cards dc ON d.deck_id = dc.deck_id
LEFT JOIN cards c ON dc.card_id = c.card_id
GROUP BY d.deck_id, d.deck_name, p.player_name, d.theme, d.format
ORDER BY ultra_rare_count DESC, super_rare_count DESC, total_cards DESC
";

?>
