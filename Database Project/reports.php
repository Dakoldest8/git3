<?php
/**
 * Professional analytics reports for the trading card game database.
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

$report1GroupByWinLoss = (strpos($playerWinsExpr, 'p.') === 0 && strpos($playerLossesExpr, 'p.') === 0)
    ? ', p.wins, p.losses'
    : '';

$report6GroupByWinLoss = (strpos($playerWinsExpr, 'p.') === 0 && strpos($playerLossesExpr, 'p.') === 0)
    ? ', p.wins, p.losses'
    : '';

$report6WhereClause = (strpos($playerWinsExpr, 'p.') === 0)
    ? 'WHERE p.wins > 0'
    : '';

// Prevent SQL errors from displaying
ini_set('display_errors', 0);
error_reporting(0);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Trading Card Game - Professional Reports</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }
        
        .container {
            max-width: 1400px;
            margin: 0 auto;
        }
        
        .page-header {
            text-align: center;
            color: white;
            margin-bottom: 30px;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
        }
        
        .page-header h1 {
            font-size: 2.5em;
            margin-bottom: 10px;
        }
        
        .page-header p {
            font-size: 1.1em;
            opacity: 0.9;
        }
        
        .report {
            background: white;
            border-radius: 12px;
            box-shadow: 0 8px 32px rgba(0,0,0,0.1);
            margin-bottom: 40px;
            overflow: hidden;
            page-break-after: always;
        }
        
        .report-header {
            background: linear-gradient(135deg, #2d3142 0%, #1a1f2e 100%);
            color: white;
            padding: 25px;
            border-bottom: 4px solid #667eea;
        }
        
        .report-header h2 {
            font-size: 1.8em;
            margin-bottom: 5px;
            display: flex;
            align-items: center;
        }
        
        .report-header .icon {
            font-size: 2em;
            margin-right: 15px;
        }
        
        .report-header p {
            font-size: 0.95em;
            opacity: 0.9;
            margin-top: 10px;
        }
        
        .report-content {
            padding: 30px;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        
        th {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 15px;
            text-align: left;
            font-weight: 600;
            font-size: 0.95em;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        td {
            padding: 12px 15px;
            border-bottom: 1px solid #e0e0e0;
        }
        
        tbody tr:nth-child(even) {
            background-color: #f8f9fa;
        }
        
        tbody tr:hover {
            background-color: #f0f1ff;
            transition: background-color 0.2s ease;
        }
        
        .summary-row {
            background: linear-gradient(135deg, #e8ecff 0%, #f3f0ff 100%);
            font-weight: 600;
            border-top: 2px solid #667eea;
            border-bottom: 2px solid #667eea;
        }
        
        .total-row {
            background: linear-gradient(135deg, #2d3142 0%, #1a1f2e 100%);
            color: white;
            font-weight: 700;
            font-size: 1.05em;
            border-top: 3px solid #667eea;
        }
        
        .status-excellent {
            background-color: #d4edda;
            color: #155724;
            padding: 5px 10px;
            border-radius: 4px;
            font-weight: 600;
        }
        
        .status-good {
            background-color: #cfe2ff;
            color: #084298;
            padding: 5px 10px;
            border-radius: 4px;
            font-weight: 600;
        }
        
        .status-average {
            background-color: #fff3cd;
            color: #664d03;
            padding: 5px 10px;
            border-radius: 4px;
            font-weight: 600;
        }
        
        .status-poor {
            background-color: #f8d7da;
            color: #842029;
            padding: 5px 10px;
            border-radius: 4px;
            font-weight: 600;
        }
        
        .section-title {
            background-color: #f0f1ff;
            padding: 15px;
            margin: 20px 0 15px 0;
            border-left: 4px solid #667eea;
            font-weight: 600;
            font-size: 1.05em;
            color: #2d3142;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 25px;
        }
        
        .stat-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
            border-radius: 8px;
            text-align: center;
        }
        
        .stat-card .value {
            font-size: 2em;
            font-weight: 700;
            display: block;
        }
        
        .stat-card .label {
            font-size: 0.9em;
            opacity: 0.9;
            margin-top: 5px;
        }
        
        .icon-indicator {
            font-size: 2em;
            margin-right: 10px;
        }
        
        .report-footer {
            background-color: #f8f9fa;
            padding: 15px 30px;
            border-top: 1px solid #e0e0e0;
            font-size: 0.9em;
            color: #666;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .generated-date {
            font-style: italic;
        }
        
        .no-data {
            text-align: center;
            padding: 40px 20px;
            color: #999;
            font-style: italic;
        }
        
        .alert {
            padding: 15px 20px;
            margin-bottom: 20px;
            border-radius: 4px;
            border-left: 4px solid;
        }
        
        .alert-info {
            background-color: #cfe2ff;
            color: #084298;
            border-color: #084298;
        }
        
        @media print {
            body {
                background: white;
            }
            .report {
                box-shadow: none;
                page-break-after: always;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="page-header">
            <h1>📊 Trading Card Game Analytics</h1>
            <p>Professional Business Reports & Analysis</p>
        </div>

        <!-- ============================================
             REPORT 1: Player Performance Summary Report
             ============================================ -->
        <div class="report">
            <div class="report-header">
                <h2><span class="icon">👥</span> Player Performance Summary Report</h2>
                <p>Comprehensive overview of player rankings, achievements, and performance metrics</p>
            </div>
            <div class="report-content">
                <?php
                try {
                    $query = "
                    SELECT 
                        p.player_name,
                        p.rank,
                        p.region,
                        p.age,
                        COALESCE(tp_stats.total_wins, {$playerWinsExpr}) AS wins,
                        COALESCE(tp_stats.total_losses, {$playerLossesExpr}) AS losses,
                        (COALESCE(tp_stats.total_wins, {$playerWinsExpr}) + COALESCE(tp_stats.total_losses, {$playerLossesExpr})) AS total_matches,
                        CASE 
                            WHEN (COALESCE(tp_stats.total_wins, {$playerWinsExpr}) + COALESCE(tp_stats.total_losses, {$playerLossesExpr})) = 0 THEN 0
                            ELSE ROUND((COALESCE(tp_stats.total_wins, {$playerWinsExpr}) / (COALESCE(tp_stats.total_wins, {$playerWinsExpr}) + COALESCE(tp_stats.total_losses, {$playerLossesExpr})) * 100), 2)
                        END AS win_rate,
                        COALESCE(deck_stats.deck_count, 0) AS deck_count,
                        COALESCE(tp_stats.tournament_count, 0) AS tournament_count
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
                    ORDER BY wins DESC, total_matches DESC
                    ";
                    
                    $result = $db->query($query);
                    $rows = $result->fetchAll(PDO::FETCH_ASSOC);
                    
                    if ($rows) {
                        $total_wins = 0;
                        $total_losses = 0;
                        $total_players = count($rows);
                        
                        foreach ($rows as $row) {
                            $total_wins += $row['wins'];
                            $total_losses += $row['losses'];
                        }
                        
                        echo '<div class="stats-grid">';
                        echo '<div class="stat-card"><span class="value">' . $total_players . '</span><span class="label">Total Players</span></div>';
                        echo '<div class="stat-card"><span class="value">' . ($total_wins + $total_losses) . '</span><span class="label">Total Matches</span></div>';
                        $overall_matches = $total_wins + $total_losses;
                        $overall_win_rate = $overall_matches > 0 ? round(($total_wins / $overall_matches * 100), 1) : 0;
                        echo '<div class="stat-card"><span class="value">' . $overall_win_rate . '%</span><span class="label">Overall Win Rate</span></div>';
                        echo '</div>';
                        
                        echo '<table>';
                        echo '<thead><tr>';
                        echo '<th>Rank</th>';
                        echo '<th>Player Name</th>';
                        echo '<th>Region</th>';
                        echo '<th>Age</th>';
                        echo '<th>Wins</th>';
                        echo '<th>Losses</th>';
                        echo '<th>Win Rate</th>';
                        echo '<th>Decks</th>';
                        echo '<th>Tournaments</th>';
                        echo '</tr></thead>';
                        echo '<tbody>';
                        
                        $rank = 1;
                        foreach ($rows as $row) {
                            $win_rate = $row['win_rate'];
                            $status_class = $win_rate >= 60 ? 'status-excellent' : ($win_rate >= 50 ? 'status-good' : ($win_rate >= 40 ? 'status-average' : 'status-poor'));
                            
                            echo '<tr>';
                            echo '<td><strong>#' . $rank++ . '</strong></td>';
                            echo '<td>' . htmlspecialchars($row['player_name']) . '</td>';
                            echo '<td>' . htmlspecialchars($row['region']) . '</td>';
                            echo '<td>' . $row['age'] . '</td>';
                            echo '<td><strong>' . $row['wins'] . '</strong></td>';
                            echo '<td>' . $row['losses'] . '</td>';
                            echo '<td><span class="' . $status_class . '">' . $win_rate . '%</span></td>';
                            echo '<td>' . $row['deck_count'] . '</td>';
                            echo '<td>' . $row['tournament_count'] . '</td>';
                            echo '</tr>';
                        }
                        
                        echo '<tr class="total-row">';
                        echo '<td colspan="4">TOTAL</td>';
                        echo '<td>' . $total_wins . '</td>';
                        echo '<td>' . $total_losses . '</td>';
                        echo '<td>' . $overall_win_rate . '%</td>';
                        echo '<td colspan="2">-</td>';
                        echo '</tr>';
                        
                        echo '</tbody></table>';
                    } else {
                        echo '<div class="no-data">No player data available</div>';
                    }
                } catch (Exception $e) {
                    echo '<div class="alert alert-info">Report: ' . htmlspecialchars($e->getMessage()) . '</div>';
                }
                ?>
            </div>
            <div class="report-footer">
                <span>Grouped by Player Performance | Aggregated Statistics</span>
                <span class="generated-date">Generated: <?php echo date('Y-m-d H:i:s'); ?></span>
            </div>
        </div>

        <!-- ============================================
             REPORT 2: Deck Meta Analysis Report
             ============================================ -->
        <div class="report">
            <div class="report-header">
                <h2><span class="icon">🎴</span> Deck Meta Analysis Report</h2>
                <p>Overview of popular deck themes, win rates, and composition analysis</p>
            </div>
            <div class="report-content">
                <?php
                try {
                    $query = "
                    SELECT 
                        d.theme,
                        COUNT(DISTINCT d.deck_id) AS deck_count,
                        COUNT(DISTINCT d.player_id) AS player_count,
                        COALESCE(SUM(tp.match_wins), 0) AS total_wins,
                        COALESCE(SUM(tp.match_losses), 0) AS total_losses,
                        CASE
                            WHEN (COALESCE(SUM(tp.match_wins), 0) + COALESCE(SUM(tp.match_losses), 0)) = 0 THEN 0
                            ELSE ROUND(COALESCE(SUM(tp.match_wins), 0) / (COALESCE(SUM(tp.match_wins), 0) + COALESCE(SUM(tp.match_losses), 0)) * 100, 2)
                        END AS avg_win_rate
                    FROM decks d
                    LEFT JOIN tournament_players tp ON d.deck_id = tp.deck_id
                    GROUP BY d.theme
                    ORDER BY total_wins DESC
                    ";
                    
                    $result = $db->query($query);
                    $rows = $result->fetchAll(PDO::FETCH_ASSOC);
                    
                    if ($rows) {
                        echo '<div class="section-title">📈 Meta Breakdown by Theme</div>';
                        echo '<table>';
                        echo '<thead><tr>';
                        echo '<th>Deck Theme</th>';
                        echo '<th>Total Decks</th>';
                        echo '<th>Unique Players</th>';
                        echo '<th>Total Wins</th>';
                        echo '<th>Total Losses</th>';
                        echo '<th>Win Rate</th>';
                        echo '<th>Status</th>';
                        echo '</tr></thead>';
                        echo '<tbody>';
                        
                        $grand_wins = 0;
                        $grand_losses = 0;
                        
                        foreach ($rows as $row) {
                            $grand_wins += $row['total_wins'];
                            $grand_losses += $row['total_losses'];
                            
                            $win_rate = $row['avg_win_rate'];
                            $status_class = $win_rate >= 55 ? 'status-excellent' : ($win_rate >= 50 ? 'status-good' : 'status-average');
                            
                            echo '<tr>';
                            echo '<td><strong>🏷️ ' . htmlspecialchars($row['theme']) . '</strong></td>';
                            echo '<td>' . $row['deck_count'] . '</td>';
                            echo '<td>' . $row['player_count'] . '</td>';
                            echo '<td><span style="color: #28a745;">' . $row['total_wins'] . '</span></td>';
                            echo '<td><span style="color: #dc3545;">' . $row['total_losses'] . '</span></td>';
                            echo '<td><span class="' . $status_class . '">' . number_format((float)$win_rate, 2) . '%</span></td>';
                            echo '<td>';
                            if ($row['deck_count'] >= 5) {
                                echo '<span class="status-good">Tier 1 Meta</span>';
                            } elseif ($row['deck_count'] >= 2) {
                                echo '<span class="status-average">Tier 2 Meta</span>';
                            } else {
                                echo '<span class="status-average">Niche</span>';
                            }
                            echo '</td>';
                            echo '</tr>';
                        }
                        
                        echo '<tr class="total-row">';
                        echo '<td><strong>META TOTALS</strong></td>';
                        echo '<td colspan="2">-</td>';
                        echo '<td>' . $grand_wins . '</td>';
                        echo '<td>' . $grand_losses . '</td>';
                        $grand_total_matches = $grand_wins + $grand_losses;
                        $grand_win_rate = $grand_total_matches > 0 ? round(($grand_wins / $grand_total_matches * 100), 1) : 0;
                        echo '<td><strong>' . $grand_win_rate . '%</strong></td>';
                        echo '<td>-</td>';
                        echo '</tr>';
                        
                        echo '</tbody></table>';
                    } else {
                        echo '<div class="no-data">No deck data available</div>';
                    }
                } catch (Exception $e) {
                    echo '<div class="alert alert-info">Report: ' . htmlspecialchars($e->getMessage()) . '</div>';
                }
                ?>
            </div>
            <div class="report-footer">
                <span>Grouped by Deck Theme | Win Rate Analysis | Meta Tier Classification</span>
                <span class="generated-date">Generated: <?php echo date('Y-m-d H:i:s'); ?></span>
            </div>
        </div>

        <!-- ============================================
             REPORT 3: Tournament Excellence Report
             ============================================ -->
        <div class="report">
            <div class="report-header">
                <h2><span class="icon">🏆</span> Tournament Excellence Report</h2>
                <p>Detailed tournament statistics with participant and prize analysis</p>
            </div>
            <div class="report-content">
                <?php
                try {
                    $query = "
                    SELECT 
                        t.tournament_id,
                        t.tournament_name,
                        t.location,
                        t.format,
                        t.start_date,
                        t.end_date,
                        t.prize_pool,
                        COUNT(DISTINCT tp.player_id) AS participants,
                        COUNT(DISTINCT tp.deck_id) AS unique_decks_used,
                        SUM(COALESCE(tp.match_wins, 0) + COALESCE(tp.match_losses, 0)) AS total_matches,
                        ROUND(SUM(COALESCE(tp.match_wins, 0)) / NULLIF(SUM(COALESCE(tp.match_wins, 0) + COALESCE(tp.match_losses, 0)), 0) * 100, 2) AS overall_win_rate,
                        AVG(tp.points) AS avg_points,
                        MAX(tp.points) AS highest_points,
                        MIN(tp.points) AS lowest_points,
                        DATEDIFF(t.end_date, t.start_date) AS duration_days
                    FROM tournaments t
                    LEFT JOIN tournament_players tp ON t.tournament_id = tp.tournament_id
                    GROUP BY t.tournament_id, t.tournament_name, t.location, t.format, 
                             t.start_date, t.end_date, t.prize_pool
                    ORDER BY t.start_date DESC
                    ";
                    
                    $result = $db->query($query);
                    $rows = $result->fetchAll(PDO::FETCH_ASSOC);
                    
                    if ($rows) {
                        echo '<div class="section-title">📊 Tournament Performance Metrics</div>';
                        echo '<table>';
                        echo '<thead><tr>';
                        echo '<th>Tournament Name</th>';
                        echo '<th>Location</th>';
                        echo '<th>Format</th>';
                        echo '<th>Participants</th>';
                        echo '<th>Duration</th>';
                        echo '<th>Total Matches</th>';
                        echo '<th>Overall Win Rate</th>';
                        echo '<th>Prize Pool</th>';
                        echo '<th>Avg Points</th>';
                        echo '<th>Scale</th>';
                        echo '</tr></thead>';
                        echo '<tbody>';
                        
                        $total_prize = 0;
                        $total_participants = 0;
                        $total_matches_all = 0;
                        
                        foreach ($rows as $row) {
                            $total_prize += $row['prize_pool'];
                            $total_participants += $row['participants'];
                            $total_matches_all += (int)($row['total_matches'] ?? 0);
                            
                            $scale = $row['participants'] >= 50 ? 'status-excellent' : 
                                    ($row['participants'] >= 20 ? 'status-good' : 'status-average');
                            
                            echo '<tr>';
                            echo '<td><strong>' . htmlspecialchars($row['tournament_name']) . '</strong></td>';
                            echo '<td>' . htmlspecialchars($row['location']) . '</td>';
                            echo '<td>' . htmlspecialchars($row['format']) . '</td>';
                            echo '<td>' . $row['participants'] . '</td>';
                            echo '<td>' . ($row['duration_days'] ?? 0) . ' days</td>';
                            echo '<td>' . (int)($row['total_matches'] ?? 0) . '</td>';
                            echo '<td>' . (is_null($row['overall_win_rate']) ? '0.00' : number_format((float)$row['overall_win_rate'], 2)) . '%</td>';
                            echo '<td>$' . number_format($row['prize_pool'], 2) . '</td>';
                            echo '<td>' . round($row['avg_points'] ?? 0, 1) . '</td>';
                            echo '<td><span class="' . $scale . '">';
                            echo $row['participants'] >= 50 ? 'Large' : ($row['participants'] >= 20 ? 'Medium' : 'Small');
                            echo '</span></td>';
                            echo '</tr>';
                        }
                        
                        echo '<tr class="total-row">';
                        echo '<td colspan="4"><strong>TOURNAMENT SUMMARY</strong></td>';
                        echo '<td><strong>' . $total_matches_all . '</strong></td>';
                        echo '<td><strong>-</strong></td>';
                        echo '<td><strong>$' . number_format($total_prize, 2) . '</strong></td>';
                        echo '<td colspan="2"><strong>' . $total_participants . ' Total Participants</strong></td>';
                        echo '</tr>';
                        
                        echo '</tbody></table>';
                    } else {
                        echo '<div class="no-data">No tournament data available</div>';
                    }
                } catch (Exception $e) {
                    echo '<div class="alert alert-info">Report: ' . htmlspecialchars($e->getMessage()) . '</div>';
                }
                ?>
            </div>
            <div class="report-footer">
                <span>Grouped by Tournament | Financial & Participation Analysis</span>
                <span class="generated-date">Generated: <?php echo date('Y-m-d H:i:s'); ?></span>
            </div>
        </div>

        <!-- ============================================
             REPORT 4: Card Rarity & Collection Report
             ============================================ -->
        <div class="report">
            <div class="report-header">
                <h2><span class="icon">💎</span> Card Rarity & Collection Report</h2>
                <p>Comprehensive analysis of card usage, rarity distribution, and collection value</p>
            </div>
            <div class="report-content">
                <?php
                try {
                    $query = "
                    SELECT 
                        c.rarity,
                        COUNT(DISTINCT c.card_id) AS total_cards,
                        COUNT(DISTINCT dc.deck_id) AS decks_using,
                        SUM(dc.quantity) AS total_quantity,
                        ROUND(AVG(dc.quantity), 2) AS avg_quantity_per_deck,
                        COUNT(DISTINCT c.card_type) AS card_types,
                        COUNT(DISTINCT c.attribute) AS attributes
                    FROM cards c
                    LEFT JOIN deck_cards dc ON c.card_id = dc.card_id
                    GROUP BY c.rarity
                    ORDER BY 
                        CASE c.rarity
                            WHEN 'Ultra Rare' THEN 1
                            WHEN 'Super Rare' THEN 2
                            WHEN 'Rare' THEN 3
                            WHEN 'Uncommon' THEN 4
                            WHEN 'Common' THEN 5
                            ELSE 6
                        END
                    ";
                    
                    $result = $db->query($query);
                    $rows = $result->fetchAll(PDO::FETCH_ASSOC);
                    
                    if ($rows) {
                        $rarity_colors = [
                            'Ultra Rare' => 'status-excellent',
                            'Super Rare' => 'status-good',
                            'Rare' => 'status-average',
                            'Uncommon' => 'status-average',
                            'Common' => 'status-poor'
                        ];
                        
                        echo '<div class="section-title">📊 Rarity Distribution Overview</div>';
                        echo '<div class="stats-grid">';
                        
                        $total_cards_all = 0;
                        $total_decks_all = 0;
                        
                        foreach ($rows as $row) {
                            $total_cards_all += $row['total_cards'];
                            $total_decks_all += $row['decks_using'];
                        }
                        
                        echo '<div class="stat-card"><span class="value">' . $total_cards_all . '</span><span class="label">Total Unique Cards</span></div>';
                        echo '<div class="stat-card"><span class="value">' . $total_decks_all . '</span><span class="label">Active Card Decks</span></div>';
                        echo '</div>';
                        
                        echo '<table>';
                        echo '<thead><tr>';
                        echo '<th>Rarity Level</th>';
                        echo '<th>Card Count</th>';
                        echo '<th>Decks Using</th>';
                        echo '<th>Total Quantity</th>';
                        echo '<th>Avg Per Deck</th>';
                        echo '<th>Types</th>';
                        echo '<th>Attributes</th>';
                        echo '</tr></thead>';
                        echo '<tbody>';
                        
                        $total_quantity_all = 0;
                        
                        foreach ($rows as $row) {
                            $total_quantity_all += ($row['total_quantity'] ?? 0);
                            $class = $rarity_colors[$row['rarity']] ?? 'status-average';
                            
                            echo '<tr>';
                            echo '<td><span class="' . $class . '">' . $row['rarity'] . '</span></td>';
                            echo '<td>' . $row['total_cards'] . '</td>';
                            echo '<td><strong>' . $row['decks_using'] . '</strong></td>';
                            echo '<td>' . ($row['total_quantity'] ?? 0) . '</td>';
                            echo '<td>' . $row['avg_quantity_per_deck'] . '</td>';
                            echo '<td>' . $row['card_types'] . '</td>';
                            echo '<td>' . $row['attributes'] . '</td>';
                            echo '</tr>';
                        }
                        
                        echo '<tr class="total-row">';
                        echo '<td><strong>COLLECTION TOTALS</strong></td>';
                        echo '<td>' . $total_cards_all . '</td>';
                        echo '<td>' . $total_decks_all . '</td>';
                        echo '<td>' . $total_quantity_all . '</td>';
                        echo '<td colspan="3">-</td>';
                        echo '</tr>';
                        
                        echo '</tbody></table>';
                    } else {
                        echo '<div class="no-data">No card data available</div>';
                    }
                } catch (Exception $e) {
                    echo '<div class="alert alert-info">Report: ' . htmlspecialchars($e->getMessage()) . '</div>';
                }
                ?>
            </div>
            <div class="report-footer">
                <span>Grouped by Rarity | Collection Value Analysis | Diversity Metrics</span>
                <span class="generated-date">Generated: <?php echo date('Y-m-d H:i:s'); ?></span>
            </div>
        </div>

        <!-- ============================================
             REPORT 5: Regional Performance & Demographics
             ============================================ -->
        <div class="report">
            <div class="report-header">
                <h2><span class="icon">🌍</span> Regional Performance & Demographics Report</h2>
                <p>Player distribution, performance metrics, and engagement by geographic region</p>
            </div>
            <div class="report-content">
                <?php
                try {
                    $query = "
                    SELECT 
                        p.region,
                        COUNT(DISTINCT p.player_id) AS player_count,
                        ROUND(AVG(p.age), 1) AS avg_age,
                        MIN(p.age) AS youngest,
                        MAX(p.age) AS oldest,
                        SUM(COALESCE(tp_stats.total_wins, {$playerWinsExpr})) AS region_wins,
                        SUM(COALESCE(tp_stats.total_losses, {$playerLossesExpr})) AS region_losses,
                        CASE
                            WHEN (SUM(COALESCE(tp_stats.total_wins, {$playerWinsExpr})) + SUM(COALESCE(tp_stats.total_losses, {$playerLossesExpr}))) = 0 THEN 0
                            ELSE ROUND(SUM(COALESCE(tp_stats.total_wins, {$playerWinsExpr})) / (SUM(COALESCE(tp_stats.total_wins, {$playerWinsExpr})) + SUM(COALESCE(tp_stats.total_losses, {$playerLossesExpr}))) * 100, 2)
                        END AS region_win_rate,
                        SUM(COALESCE(deck_stats.deck_count, 0)) AS total_decks,
                        SUM(COALESCE(tp_stats.tournament_count, 0)) AS tournament_participation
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
                    GROUP BY p.region
                    ORDER BY region_wins DESC
                    ";
                    
                    $result = $db->query($query);
                    $rows = $result->fetchAll(PDO::FETCH_ASSOC);
                    
                    if ($rows) {
                        echo '<div class="section-title">📍 Regional Breakdown & Statistics</div>';
                        echo '<table>';
                        echo '<thead><tr>';
                        echo '<th>Region</th>';
                        echo '<th>Players</th>';
                        echo '<th>Avg Age</th>';
                        echo '<th>Age Range</th>';
                        echo '<th>Wins</th>';
                        echo '<th>Losses</th>';
                        echo '<th>Win Rate</th>';
                        echo '<th>Decks</th>';
                        echo '<th>Tournaments</th>';
                        echo '<th>Performance</th>';
                        echo '</tr></thead>';
                        echo '<tbody>';
                        
                        $total_players = 0;
                        $total_wins = 0;
                        $total_losses = 0;
                        
                        foreach ($rows as $row) {
                            $total_players += $row['player_count'];
                            $total_wins += $row['region_wins'];
                            $total_losses += $row['region_losses'];
                            
                            $win_rate = $row['region_win_rate'];
                            $perf_class = $win_rate >= 55 ? 'status-excellent' : 
                                         ($win_rate >= 50 ? 'status-good' : 
                                         ($win_rate >= 45 ? 'status-average' : 'status-poor'));
                            
                            echo '<tr>';
                            echo '<td><strong>🏙 ' . htmlspecialchars($row['region']) . '</strong></td>';
                            echo '<td>' . $row['player_count'] . '</td>';
                            echo '<td>' . $row['avg_age'] . ' y/o</td>';
                            echo '<td>' . $row['youngest'] . '-' . $row['oldest'] . '</td>';
                            echo '<td><span style="color: #28a745;">+' . $row['region_wins'] . '</span></td>';
                            echo '<td><span style="color: #dc3545;">-' . $row['region_losses'] . '</span></td>';
                            echo '<td><span class="' . $perf_class . '">' . number_format((float)$win_rate, 2) . '%</span></td>';
                            echo '<td>' . $row['total_decks'] . '</td>';
                            echo '<td>' . $row['tournament_participation'] . '</td>';
                            echo '<td>';
                            if ($win_rate >= 55) echo '🔥 Leading';
                            elseif ($win_rate >= 50) echo '⭐ Strong';
                            elseif ($win_rate >= 45) echo '📈 Emerging';
                            else echo '📊 Developing';
                            echo '</td>';
                            echo '</tr>';
                        }
                        
                        echo '<tr class="total-row">';
                        echo '<td><strong>GLOBAL TOTALS</strong></td>';
                        echo '<td>' . $total_players . '</td>';
                        echo '<td colspan="2">-</td>';
                        echo '<td>' . $total_wins . '</td>';
                        echo '<td>' . $total_losses . '</td>';
                        $global_matches = $total_wins + $total_losses;
                        $global_win_rate = $global_matches > 0 ? round(($total_wins / $global_matches * 100), 1) : 0;
                        echo '<td><strong>' . $global_win_rate . '%</strong></td>';
                        echo '<td colspan="3">-</td>';
                        echo '</tr>';
                        
                        echo '</tbody></table>';
                    } else {
                        echo '<div class="no-data">No regional data available</div>';
                    }
                } catch (Exception $e) {
                    echo '<div class="alert alert-info">Report: ' . htmlspecialchars($e->getMessage()) . '</div>';
                }
                ?>
            </div>
            <div class="report-footer">
                <span>Grouped by Region | Demographic & Performance Analysis</span>
                <span class="generated-date">Generated: <?php echo date('Y-m-d H:i:s'); ?></span>
            </div>
        </div>

           <!-- ============================================
               REPORT 6: Top Performing Players Details
               ============================================ -->
        <div class="report">
            <div class="report-header">
                <h2><span class="icon">⭐</span> Elite Player Detailed Analysis</h2>
                <p>Deep dive into top-performing players with comprehensive metrics and achievements</p>
            </div>
            <div class="report-content">
                <?php
                try {
                    $query = "
                    SELECT 
                        p.player_id,
                        p.player_name,
                        p.rank,
                        p.region,
                        COALESCE(tp_stats.total_wins, {$playerWinsExpr}) AS wins,
                        COALESCE(tp_stats.total_losses, {$playerLossesExpr}) AS losses,
                        CASE
                            WHEN (COALESCE(tp_stats.total_wins, {$playerWinsExpr}) + COALESCE(tp_stats.total_losses, {$playerLossesExpr})) = 0 THEN 0
                            ELSE ROUND((COALESCE(tp_stats.total_wins, {$playerWinsExpr}) / (COALESCE(tp_stats.total_wins, {$playerWinsExpr}) + COALESCE(tp_stats.total_losses, {$playerLossesExpr})) * 100), 2)
                        END AS win_percentage,
                        DATEDIFF(CURDATE(), p.join_date) AS days_active,
                        COALESCE(deck_stats.deck_count, 0) AS deck_count,
                        COALESCE(card_stats.unique_cards, 0) AS unique_cards,
                        COALESCE(tp_stats.tournament_count, 0) AS tournaments,
                        (COALESCE(tp_stats.tournament_count, 0) > 0) AS is_tournament_competitor
                    FROM players p
                    LEFT JOIN (
                        SELECT player_id, COUNT(DISTINCT deck_id) AS deck_count
                        FROM decks
                        GROUP BY player_id
                    ) deck_stats ON p.player_id = deck_stats.player_id
                    LEFT JOIN (
                        SELECT d.player_id, COUNT(DISTINCT dc.card_id) AS unique_cards
                        FROM decks d
                        LEFT JOIN deck_cards dc ON d.deck_id = dc.deck_id
                        GROUP BY d.player_id
                    ) card_stats ON p.player_id = card_stats.player_id
                    LEFT JOIN (
                        SELECT player_id,
                               SUM(match_wins) AS total_wins,
                               SUM(match_losses) AS total_losses,
                               COUNT(DISTINCT tournament_id) AS tournament_count
                        FROM tournament_players
                        GROUP BY player_id
                    ) tp_stats ON p.player_id = tp_stats.player_id
                    WHERE COALESCE(tp_stats.total_wins, {$playerWinsExpr}) > 0
                    GROUP BY p.player_id, p.player_name, p.rank, p.region, p.join_date
                    ORDER BY wins DESC, win_percentage DESC
                    LIMIT 15
                    ";
                    
                    $result = $db->query($query);
                    $rows = $result->fetchAll(PDO::FETCH_ASSOC);
                    
                    if ($rows) {
                        echo '<div class="section-title">🏅 Top 15 Elite Players - Detailed Metrics</div>';
                        echo '<table>';
                        echo '<thead><tr>';
                        echo '<th>Rank</th>';
                        echo '<th>Player</th>';
                        echo '<th>Current Tier</th>';
                        echo '<th>Record</th>';
                        echo '<th>Win %</th>';
                        echo '<th>Activity</th>';
                        echo '<th>Decks</th>';
                        echo '<th>Cards</th>';
                        echo '<th>Tournaments</th>';
                        echo '<th>Elite Status</th>';
                        echo '</tr></thead>';
                        echo '<tbody>';
                        
                        $rank = 1;
                        foreach ($rows as $row) {
                            $win_pct = $row['win_percentage'];
                            $elite_class = $row['is_tournament_competitor'] && $win_pct >= 60 ? 'status-excellent' : 
                                          ($win_pct >= 60 ? 'status-good' : 'status-average');
                            
                            $activity_years = $row['days_active'] / 365;
                            
                            echo '<tr>';
                            echo '<td><strong>#' . $rank++ . '</strong></td>';
                            echo '<td><strong>' . htmlspecialchars($row['player_name']) . '</strong></td>';
                            echo '<td>' . htmlspecialchars($row['rank']) . '</td>';
                            echo '<td><span style="color: #28a745;">+' . $row['wins'] . '</span> / <span style="color: #dc3545;">-' . $row['losses'] . '</span></td>';
                            echo '<td><span class="' . $elite_class . '">' . number_format((float)$win_pct, 2) . '%</span></td>';
                            echo '<td>' . round($activity_years, 1) . ' yrs</td>';
                            echo '<td>' . $row['deck_count'] . '</td>';
                            echo '<td>' . $row['unique_cards'] . '</td>';
                            echo '<td>' . ($row['tournaments'] > 0 ? $row['tournaments'] : '-') . '</td>';
                            echo '<td>';
                            if ($win_pct >= 60 && $row['is_tournament_competitor']) {
                                echo '<span class="status-excellent">🌟 Legendary</span>';
                            } elseif ($win_pct >= 60) {
                                echo '<span class="status-good">⭐ Elite</span>';
                            } elseif ($win_pct >= 50) {
                                echo '<span class="status-average">📈 Pro</span>';
                            } else {
                                echo '<span class="status-average">🎮 Active</span>';
                            }
                            echo '</td>';
                            echo '</tr>';
                        }
                        
                        echo '</tbody></table>';
                    } else {
                        echo '<div class="no-data">No player data available</div>';
                    }
                } catch (Exception $e) {
                    echo '<div class="alert alert-info">Report: ' . htmlspecialchars($e->getMessage()) . '</div>';
                }
                ?>
            </div>
            <div class="report-footer">
                <span>Top 15 Players | Comprehensive Achievement Analysis</span>
                <span class="generated-date">Generated: <?php echo date('Y-m-d H:i:s'); ?></span>
            </div>
        </div>

    </div>
</body>
</html>
