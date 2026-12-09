<?php
$page_title = 'Dashboard';
include 'header.php';

$stat = fn($sql) => (int)(rows($conn, $sql)[0]['c'] ?? 0);
$nFields = $stat("SELECT COUNT(*) c FROM fields");
$nHist = $stat("SELECT COUNT(*) c FROM crop_history");
$nFert = $stat("SELECT COUNT(*) c FROM fertilizer_records");
$nRules = $stat("SELECT COUNT(*) c FROM rotation_rules WHERE active = 1");
$nCrops = $stat("SELECT COUNT(*) c FROM crops");
$nSeasons = $stat("SELECT COUNT(*) c FROM seasons");

$recentFert = rows($conn, "SELECT r.applied_on, r.product, r.amount_kg, f.name AS field_name
                           FROM fertilizer_records r JOIN fields f ON f.id=r.field_id ORDER BY r.applied_on DESC, r.id DESC LIMIT 5");
// Latest recommendation summary per field (fields that already have history)
require_once 'rotation.php';
$recoRows = [];
foreach (rows($conn, "SELECT DISTINCT f.id, f.name FROM fields f JOIN crop_history h ON h.field_id=f.id ORDER BY f.name LIMIT 6") as $f) {
    $res = compute_recommendations($conn, (int)$f['id']);
    $top = array_filter($res['allowed'], fn($a) => $a['score'] > 0);
    $top = $top ?: $res['allowed'];
    $recoRows[] = ['id' => $f['id'], 'name' => $f['name'], 'last' => $res['hist'][0]['season_label'] ?? '-',
                   'picks' => implode(', ', array_map(fn($a) => $a['crop']['name'], array_slice($top, 0, 3)))];
}
$recent = rows($conn, "SELECT h.planting_date, h.season_label, f.name AS field_name, c.name AS crop_name
                       FROM crop_history h JOIN fields f ON f.id=h.field_id JOIN crops c ON c.id=h.crop_id
                       ORDER BY h.created_at DESC LIMIT 5");
?>
<h1>Welcome, <?= e($_SESSION['name']) ?></h1>
<div class="grid">
    <div class="stat"><b><?= $nFields ?></b>Fields</div>
    <div class="stat"><b><?= $nCrops ?></b>Crops</div>
    <div class="stat"><b><?= $nSeasons ?></b>Seasons</div>
    <div class="stat"><b><?= $nHist ?></b>Planting records</div>
    <div class="stat"><b><?= $nFert ?></b>Fertilizer records</div>
    <div class="stat"><b><?= $nRules ?></b>Active rules</div>
</div>

<h2>Quick start</h2>
<div class="card">
    <ol>
        <li><a href="fields.php">Add your fields</a></li>
        <li><a href="history.php">Enter what was planted each season</a> and <a href="fertilizer.php">the fertilizer used</a></li>
        <li><a href="recommend.php">Open the Rotation Planner</a> to see what to plant next, with reasons</li>
    </ol>
    <?php if (!can_edit()): ?><p class="muted">Your role (<?= e($_SESSION['role']) ?>) is read-only. Ask an admin to make you a manager if you need to enter records.</p><?php endif; ?>
</div>

<h2>Latest season records</h2>
<div class="tablewrap"><table>
    <tr><th>Field</th><th>Season</th><th>Crop</th><th>Planted</th></tr>
    <?php foreach ($recent as $r): ?>
    <tr><td><?= e($r['field_name']) ?></td><td><?= e($r['season_label']) ?></td><td><?= e($r['crop_name']) ?></td><td><?= e($r['planting_date']) ?></td></tr>
    <?php endforeach; if (!$recent) echo "<tr><td colspan='4' class='muted'>Nothing recorded yet.</td></tr>"; ?>
</table></div>

<h2>Latest fertilizer applications</h2>
<div class="tablewrap"><table>
    <tr><th>Date</th><th>Field</th><th>Fertilizer</th><th>Quantity (kg)</th></tr>
    <?php foreach ($recentFert as $r): ?>
    <tr><td><?= e($r['applied_on']) ?></td><td><?= e($r['field_name']) ?></td><td><?= e($r['product']) ?></td><td><?= e($r['amount_kg']) ?></td></tr>
    <?php endforeach; if (!$recentFert) echo "<tr><td colspan='4' class='muted'>Nothing recorded yet.</td></tr>"; ?>
</table></div>

<h2>Crop rotation recommendations</h2>
<div class="tablewrap"><table>
    <tr><th>Field</th><th>Last season</th><th>Top suggestions for next season</th><th></th></tr>
    <?php foreach ($recoRows as $r): ?>
    <tr><td><?= e($r['name']) ?></td><td><?= e($r['last']) ?></td><td><?= e($r['picks'] ?: 'No crop passes the rules') ?></td>
        <td><a class="btn sm" href="recommend.php?field_id=<?= (int)$r['id'] ?>">See why</a></td></tr>
    <?php endforeach; if (!$recoRows) echo "<tr><td colspan='4' class='muted'>Add crop history to a field to get suggestions.</td></tr>"; ?>
</table></div>
<?php include 'footer.php'; ?>
