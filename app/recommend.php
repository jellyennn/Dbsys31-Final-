<?php
require_once 'auth.php';
require_login();
require_once 'rotation.php';

$fields = rows($conn, "SELECT id, name FROM fields ORDER BY name");
$sel = (int)($_GET['field_id'] ?? 0);
$field = null;
$allowed = [];
$blocked = [];
$seasons = [];
$ferts = [];

if ($sel) {
    $r = rows($conn, "SELECT * FROM fields WHERE id = ?", 'i', $sel);
    $field = $r[0] ?? null;
}

if ($field) {
    $res = compute_recommendations($conn, $sel);
    $seasons = $res['hist']; $allowed = $res['allowed']; $blocked = $res['blocked'];

    $ferts = rows($conn, "SELECT * FROM fertilizer_records WHERE field_id = ? ORDER BY applied_on DESC LIMIT 5", 'i', $sel);
}

$page_title = 'Rotation Planner';
include 'header.php';
?>
<h1>Rotation Planner</h1>
<p class="muted">Suggestions come only from the crop history and rules stored in this system. Check them against your own knowledge of the field.</p>

<form method="get" class="stack" style="max-width:360px">
    <label>Select a field</label>
    <select name="field_id" onchange="this.form.submit()"><option value="0">-- choose --</option>
    <?php foreach ($fields as $f) echo "<option value='" . (int)$f['id'] . "'" . ($sel === (int)$f['id'] ? ' selected' : '') . ">" . e($f['name']) . "</option>"; ?></select>
</form>

<?php if ($sel && !$field): ?><p class="bad">Field not found.</p><?php endif; ?>

<?php if ($field): ?>
<h2>Recent history &mdash; <?= e($field['name']) ?></h2>
<div class="tablewrap"><table>
    <tr><th>Season</th><th>Crop</th><th>Family</th><th>Planted</th></tr>
    <?php foreach (array_slice($seasons, 0, 8) as $h): ?>
    <tr><td><?= e($h['season_label']) ?></td><td><?= e($h['crop_name']) ?></td><td><?= e($h['family_name']) ?></td><td><?= e($h['planting_date']) ?></td></tr>
    <?php endforeach; if (!$seasons) echo "<tr><td colspan='4' class='muted'>No history yet. <a href='history.php?field_id=$sel'>Add a season</a>.</td></tr>"; ?>
</table></div>

<?php if ($ferts): ?>
<h2>Latest fertilizer applications</h2>
<div class="tablewrap"><table>
    <tr><th>Date</th><th>Product</th><th>N-P-K %</th><th>Amount (kg)</th></tr>
    <?php foreach ($ferts as $r): ?>
    <tr><td><?= e($r['applied_on']) ?></td><td><?= e($r['product']) ?></td><td><?= e(($r['n_percent'] ?? '-') . '-' . ($r['p_percent'] ?? '-') . '-' . ($r['k_percent'] ?? '-')) ?></td><td><?= e($r['amount_kg']) ?></td></tr>
    <?php endforeach; ?>
</table></div>
<?php endif; ?>

<h2 class="good">Suggested next crops (<?= count($allowed) ?>)</h2>
<?php foreach ($allowed as $a): ?>
<div class="sugg">
    <b><?= e($a['crop']['name']) ?></b> <span class="tag"><?= e($a['crop']['family_name']) ?></span>
    <?= $a['score'] > 0 ? '<span class="tag">recommended</span>' : '' ?>
    <ul><?php foreach ($a['reasons'] as $r) echo '<li>' . e($r) . '</li>'; ?></ul>
</div>
<?php endforeach; if (!$allowed) echo "<p class='muted'>Every crop is blocked by a rule right now.</p>"; ?>

<h2 class="bad">Not recommended (<?= count($blocked) ?>)</h2>
<?php foreach ($blocked as $b): ?>
<div class="sugg blocked">
    <b><?= e($b['crop']['name']) ?></b> <span class="tag"><?= e($b['crop']['family_name']) ?></span>
    <ul><?php foreach ($b['reasons'] as $r) echo '<li>' . e($r) . '</li>'; ?></ul>
</div>
<?php endforeach; if (!$blocked) echo "<p class='muted'>No crops are blocked.</p>"; ?>
<?php endif; ?>
<?php include 'footer.php'; ?>
