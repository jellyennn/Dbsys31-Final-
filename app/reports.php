<?php
require_once 'auth.php';
require_login();
require_once 'rotation.php';

$types = [
    'history'         => 'Crop planting history',
    'fertilizer'      => 'Fertilizer usage',
    'fields'          => 'Field records',
    'recommendations' => 'Crop rotation recommendations',
];
$type = $_GET['type'] ?? 'history';
if (!isset($types[$type])) $type = 'history';
$fFieldId = (int)($_GET['field_id'] ?? 0);
$fSeasonId = (int)($_GET['season_id'] ?? 0);
$csv = isset($_GET['csv']);

$fields = rows($conn, "SELECT id, name FROM fields ORDER BY name");
$seasonsList = rows($conn, "SELECT id, name FROM seasons ORDER BY start_date DESC");

// Build the report as [title, headers[], rows[][]]
$headers = []; $data = []; $summary = '';
if ($type === 'history') {
    $w = []; $tp = ''; $pr = [];
    if ($fFieldId)  { $w[] = 'h.field_id = ?';  $tp .= 'i'; $pr[] = $fFieldId; }
    if ($fSeasonId) { $w[] = 'h.season_id = ?'; $tp .= 'i'; $pr[] = $fSeasonId; }
    $res = rows($conn, "SELECT f.name fld, h.season_label, c.name crop, p.name fam, h.planting_date, h.harvest_date, h.yield_notes
        FROM crop_history h JOIN fields f ON f.id=h.field_id JOIN crops c ON c.id=h.crop_id JOIN plant_families p ON p.id=c.family_id"
        . ($w ? ' WHERE ' . implode(' AND ', $w) : '') . " ORDER BY f.name, h.planting_date DESC", $tp, ...$pr);
    $headers = ['Field', 'Season', 'Crop', 'Plant family', 'Planted', 'Harvested', 'Remarks'];
    foreach ($res as $r) $data[] = [$r['fld'], $r['season_label'], $r['crop'], $r['fam'], $r['planting_date'], $r['harvest_date'], $r['yield_notes']];
    $summary = count($data) . ' planting record(s).';
} elseif ($type === 'fertilizer') {
    $w = []; $tp = ''; $pr = [];
    if ($fFieldId)  { $w[] = 'r.field_id = ?';  $tp .= 'i'; $pr[] = $fFieldId; }
    if ($fSeasonId) { $w[] = 'r.season_id = ?'; $tp .= 'i'; $pr[] = $fSeasonId; }
    $res = rows($conn, "SELECT r.*, f.name fld, COALESCE(s.name, h.season_label) season_name
        FROM fertilizer_records r JOIN fields f ON f.id=r.field_id LEFT JOIN seasons s ON s.id=r.season_id LEFT JOIN crop_history h ON h.id=r.crop_history_id"
        . ($w ? ' WHERE ' . implode(' AND ', $w) : '') . " ORDER BY f.name, r.applied_on DESC", $tp, ...$pr);
    $headers = ['Date', 'Field', 'Season', 'Fertilizer', 'Type', 'N-P-K %', 'Quantity (kg)', 'Notes'];
    $total = 0;
    foreach ($res as $r) {
        $total += (float)$r['amount_kg'];
        $data[] = [$r['applied_on'], $r['fld'], $r['season_name'], $r['product'], $r['fert_type'],
                   ($r['n_percent'] ?? '-') . '-' . ($r['p_percent'] ?? '-') . '-' . ($r['k_percent'] ?? '-'), $r['amount_kg'], $r['notes']];
    }
    $summary = count($data) . ' application(s), total ' . number_format($total, 2) . ' kg.';
} elseif ($type === 'fields') {
    $res = rows($conn, "SELECT f.name, f.location, f.area_ha, f.soil_type, f.notes,
        (SELECT COUNT(*) FROM crop_history h WHERE h.field_id=f.id) AS plantings,
        (SELECT COUNT(*) FROM fertilizer_records r WHERE r.field_id=f.id) AS ferts
        FROM fields f" . ($fFieldId ? " WHERE f.id = " . $fFieldId : '') . " ORDER BY f.name");
    $headers = ['Field', 'Location', 'Area (ha)', 'Soil type', 'Planting records', 'Fertilizer records', 'Notes'];
    $area = 0;
    foreach ($res as $r) { $area += (float)$r['area_ha']; $data[] = [$r['name'], $r['location'], $r['area_ha'], $r['soil_type'], $r['plantings'], $r['ferts'], $r['notes']]; }
    $summary = count($data) . ' field(s), total area ' . number_format($area, 2) . ' ha.';
} else {
    $headers = ['Field', 'Last season', 'Crop', 'Family', 'Result', 'Explanation'];
    $targets = $fFieldId ? array_filter($fields, fn($f) => (int)$f['id'] === $fFieldId) : $fields;
    foreach ($targets as $f) {
        $res = compute_recommendations($conn, (int)$f['id']);
        $last = $res['hist'][0]['season_label'] ?? 'No history';
        foreach ($res['allowed'] as $a)
            $data[] = [$f['name'], $last, $a['crop']['name'], $a['crop']['family_name'], $a['score'] > 0 ? 'Recommended' : 'Suitable', implode(' ', $a['reasons'])];
        foreach ($res['blocked'] as $b)
            $data[] = [$f['name'], $last, $b['crop']['name'], $b['crop']['family_name'], 'Not recommended', implode(' ', $b['reasons'])];
    }
    $summary = 'Generated ' . date('Y-m-d') . ' from stored history and rotation rules.';
}

if ($csv) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $type . '_report_' . date('Ymd') . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");   // UTF-8 BOM so Excel reads accents correctly
    fputcsv($out, $headers);
    foreach ($data as $row) {
        // stop spreadsheet formula injection from user-entered text
        $row = array_map(fn($v) => preg_match('/^[=+\-@\t\r]/', (string)$v) && !is_numeric($v) ? "'" . $v : $v, $row);
        fputcsv($out, $row);
    }
    fclose($out);
    exit();
}

$page_title = 'Reports';
include 'header.php';
?>
<h1>Reports</h1>
<form method="get" class="searchbar no-print">
    <select name="type"><?php foreach ($types as $k => $l) echo "<option value='$k'" . ($type === $k ? ' selected' : '') . ">" . e($l) . "</option>"; ?></select>
    <select name="field_id"><option value="0">All fields</option>
        <?php foreach ($fields as $f) echo "<option value='" . (int)$f['id'] . "'" . ($fFieldId === (int)$f['id'] ? ' selected' : '') . ">" . e($f['name']) . "</option>"; ?></select>
    <?php if (in_array($type, ['history', 'fertilizer'], true)): ?>
    <select name="season_id"><option value="0">All seasons</option>
        <?php foreach ($seasonsList as $s) echo "<option value='" . (int)$s['id'] . "'" . ($fSeasonId === (int)$s['id'] ? ' selected' : '') . ">" . e($s['name']) . "</option>"; ?></select>
    <?php endif; ?>
    <button class="btn sm">Generate</button>
    <a class="btn sm grey" href="reports.php?<?= e(http_build_query(['type' => $type, 'field_id' => $fFieldId, 'season_id' => $fSeasonId, 'csv' => 1])) ?>">Download CSV</a>
    <button type="button" class="btn sm grey" onclick="window.print()">Print</button>
</form>

<div class="card">
    <h2><?= e($types[$type]) ?></h2>
    <p class="muted"><?= e($summary) ?> Prepared by <?= e($_SESSION['name']) ?> on <?= e(date('Y-m-d H:i')) ?>.</p>
</div>
<div class="tablewrap"><table>
    <tr><?php foreach ($headers as $h) echo '<th>' . e($h) . '</th>'; ?></tr>
    <?php foreach ($data as $row): ?>
    <tr><?php foreach ($row as $cell) echo '<td>' . e($cell) . '</td>'; ?></tr>
    <?php endforeach; if (!$data) echo "<tr><td colspan='" . count($headers) . "' class='muted'>Nothing to report for these filters.</td></tr>"; ?>
</table></div>
<?php include 'footer.php'; ?>
