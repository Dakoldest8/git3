<?php include "db.php"; ?>
<link rel="stylesheet" href="style.css">
<?php include "navbar.php"; ?>

<div class="container">
<h2>Dashboard</h2>

<?php
$p = $db->query("SELECT COUNT(*) FROM players")->fetchColumn();
$d = $db->query("SELECT COUNT(*) FROM decks")->fetchColumn();
$t = $db->query("SELECT COUNT(*) FROM tournaments")->fetchColumn();
?>

<p>Players: <?= $p ?></p>
<p>Decks: <?= $d ?></p>
<p>Tournaments: <?= $t ?></p>

<!-- Analytics Section -->
<hr style="margin: 30px 0; border: none; border-top: 2px solid #667eea;">
<h2>📊 Queries & Reports</h2>
<p style="margin-bottom: 15px;">Professional database analytics and reporting suite</p>
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 15px; margin: 20px 0;">
    <div style="background: linear-gradient(135deg, #1d976c 0%, #0f9baf 100%); color: white; padding: 20px; border-radius: 8px; text-align: center;">
        <h3 style="margin-bottom: 10px;">🧠 View Queries</h3>
        <p style="margin-bottom: 15px; opacity: 0.9;">See all SQL queries and their live results</p>
        <a href="queries.php" style="display: inline-block; background: white; color: #0f9baf; padding: 10px 20px; border-radius: 4px; text-decoration: none; font-weight: 600; transition: transform 0.2s;">Open Queries →</a>
    </div>
    <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 20px; border-radius: 8px; text-align: center;">
        <h3 style="margin-bottom: 10px;">📈 View Reports</h3>
        <p style="margin-bottom: 15px; opacity: 0.9;">Live reports with advanced analytics</p>
        <a href="reports.php" style="display: inline-block; background: white; color: #667eea; padding: 10px 20px; border-radius: 4px; text-decoration: none; font-weight: 600; transition: transform 0.2s;">Open Reports →</a>
    </div>
    <div style="background: linear-gradient(135deg, #28a745 0%, #20c997 100%); color: white; padding: 20px; border-radius: 8px; text-align: center;">
        <h3 style="margin-bottom: 10px;">🏠 Home</h3>
        <p style="margin-bottom: 15px; opacity: 0.9;">Return to the main dashboard at any time</p>
        <a href="index.php" style="display: inline-block; background: white; color: #28a745; padding: 10px 20px; border-radius: 4px; text-decoration: none; font-weight: 600; transition: transform 0.2s;">Refresh Dashboard →</a>
    </div>
</div>
</div>