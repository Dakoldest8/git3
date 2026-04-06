<?php
include 'queries_and_reports.php';

$queryDefinitions = [
    [
        'title' => 'Query 1: Player Performance Overview',
        'description' => 'Shows player activity, total matches, win rate, and tournament participation.',
        'sql' => $query1,
    ],
    [
        'title' => 'Query 2: Deck Performance Analysis',
        'description' => 'Compares deck records, owners, themes, and card counts.',
        'sql' => $query2,
    ],
    [
        'title' => 'Query 3: Tournament Results Summary',
        'description' => 'Summarizes tournament participation and scoring metrics.',
        'sql' => $query3,
    ],
    [
        'title' => 'Query 4: Card Popularity and Meta Analysis',
        'description' => 'Highlights the most-used cards across all decks.',
        'sql' => $query4,
    ],
    [
        'title' => 'Query 5: Regional Leaderboard',
        'description' => 'Lists players by region with win percentage, deck count, and tournament count.',
        'sql' => $query5,
    ],
    [
        'title' => 'Query 6: High-Value Deck Composition',
        'description' => 'Analyzes deck variety and rarity distribution.',
        'sql' => $query6,
    ],
];

function formatColumnLabel($columnName) {
    return ucwords(str_replace('_', ' ', $columnName));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Trading Card Game - Query Viewer</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .query-page {
            padding: 24px;
            color: white;
        }

        .query-hero {
            background: linear-gradient(135deg, #1c2a6b 0%, #2b5876 100%);
            border-radius: 14px;
            padding: 28px;
            margin-bottom: 24px;
            box-shadow: 0 12px 30px rgba(0, 0, 0, 0.25);
        }

        .query-grid {
            display: grid;
            gap: 24px;
        }

        .query-card {
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.12);
            border-radius: 14px;
            overflow: hidden;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.18);
        }

        .query-card-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 18px 22px;
        }

        .query-card-body {
            padding: 22px;
        }

        .query-card h2 {
            margin: 0 0 8px;
            font-size: 1.35rem;
        }

        .query-card p {
            margin: 0;
            opacity: 0.92;
            line-height: 1.5;
        }

        .sql-block {
            margin: 18px 0;
            background: #0a1028;
            border-radius: 10px;
            padding: 18px;
            overflow-x: auto;
            border: 1px solid rgba(255, 255, 255, 0.08);
        }

        .sql-block pre {
            margin: 0;
            color: #d6e4ff;
            font-family: Consolas, Monaco, monospace;
            font-size: 0.92rem;
            line-height: 1.5;
            white-space: pre-wrap;
        }

        .result-table-wrap {
            overflow-x: auto;
            margin-top: 16px;
        }

        .result-table {
            width: 100%;
            border-collapse: collapse;
            background: white;
            color: #1d2538;
            border-radius: 10px;
            overflow: hidden;
        }

        .result-table th,
        .result-table td {
            padding: 12px 14px;
            text-align: left;
            border-bottom: 1px solid #e8ebf3;
        }

        .result-table th {
            background: #ecf1ff;
            color: #283252;
        }

        .status-note,
        .error-note {
            margin-top: 14px;
            padding: 12px 14px;
            border-radius: 10px;
            font-weight: 600;
        }

        .status-note {
            background: rgba(40, 167, 69, 0.2);
            border: 1px solid rgba(40, 167, 69, 0.4);
        }

        .error-note {
            background: rgba(220, 53, 69, 0.18);
            border: 1px solid rgba(220, 53, 69, 0.45);
        }

        .page-links {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            margin-top: 18px;
        }

        .page-links a {
            display: inline-block;
            background: white;
            color: #24315a;
            padding: 10px 16px;
            border-radius: 999px;
            text-decoration: none;
            font-weight: 700;
        }
    </style>
</head>
<body>
<?php include 'navbar.php'; ?>

<div class="query-page">
    <div class="query-hero">
        <h1>Query Viewer</h1>
        <p>Run SQL analytics queries, inspect the SQL text, and view live results from your database.</p>
        <div class="page-links">
            <a href="index.php">Back to Dashboard</a>
            <a href="reports.php">Open Reports</a>
        </div>
    </div>

    <div class="query-grid">
        <?php foreach ($queryDefinitions as $queryDefinition): ?>
            <section class="query-card">
                <div class="query-card-header">
                    <h2><?= htmlspecialchars($queryDefinition['title']) ?></h2>
                    <p><?= htmlspecialchars($queryDefinition['description']) ?></p>
                </div>
                <div class="query-card-body">
                    <div class="sql-block">
                        <pre><?= htmlspecialchars(trim($queryDefinition['sql'])) ?></pre>
                    </div>

                    <?php
                    try {
                        $statement = $db->query($queryDefinition['sql']);
                        $rows = $statement->fetchAll(PDO::FETCH_ASSOC);
                    } catch (PDOException $exception) {
                        $rows = null;
                        $queryError = $exception->getMessage();
                    }
                    ?>

                    <?php if (isset($queryError)): ?>
                        <div class="error-note">Query error: <?= htmlspecialchars($queryError) ?></div>
                    <?php elseif (empty($rows)): ?>
                        <div class="status-note">This query ran successfully, but there is no matching data yet.</div>
                    <?php else: ?>
                        <div class="status-note">Returned <?= count($rows) ?> row<?= count($rows) === 1 ? '' : 's' ?>.</div>
                        <div class="result-table-wrap">
                            <table class="result-table">
                                <thead>
                                    <tr>
                                        <?php foreach (array_keys($rows[0]) as $columnName): ?>
                                            <th><?= htmlspecialchars(formatColumnLabel($columnName)) ?></th>
                                        <?php endforeach; ?>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($rows as $row): ?>
                                        <tr>
                                            <?php foreach ($row as $value): ?>
                                                <td><?= htmlspecialchars((string) ($value ?? '')) ?></td>
                                            <?php endforeach; ?>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                    <?php unset($queryError); ?>
                </div>
            </section>
        <?php endforeach; ?>
    </div>
</div>
</body>
</html>