<?php
require_once 'auth.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (!can_edit()) { http_response_code(403); exit('Access denied'); }
    $fid = (int)($_POST['field_id'] ?? 0);
    $backQs = '';
    if (($_POST['action'] ?? '') === 'delete') {
        q($conn, "DELETE FROM crop_history WHERE id = ?", 'i', (int)$_POST['id']);
        flash('Season record deleted.');
        $fid = (int)($_POST['back_field'] ?? 0);
        $backQs = $fid ? "?field_id=$fid" : '';
    } else {
        $id = (int)($_POST['id'] ?? 0);
        $crop = (int)($_POST['crop_id'] ?? 0);
        $sid = (int)($_POST['season_id'] ?? 0);
        $plant = $_POST['planting_date'] ?? '';
        $harv = trim($_POST['harvest_date'] ?? '') !== '' ? $_POST['harvest_date'] : null;
        $yield = trim($_POST['yield_notes'] ?? '');
        $season = $sid ? (rows($conn, "SELECT * FROM seasons WHERE id = ?", 'i', $sid)[0] ?? null) : null;
        if (!$fid || !$crop || !$season || $plant === '') {
            flash('Field, crop, season and planting date are required.', 'err');
        } elseif (!exists_row($conn, "SELECT id FROM fields WHERE id = ?", 'i', $fid) || !exists_row($conn, "SELECT id FROM crops WHERE id = ?", 'i', $crop)) {
            flash('The selected field or crop does not exist.', 'err');
        } elseif (!valid_date($plant) || ($harv !== null && !valid_date($harv))) {
            flash('Please enter valid dates.', 'err');
        } elseif ($harv !== null && $harv < $plant) {
            flash('Harvest date cannot be before the planting date.', 'err');
        } elseif (mb_strlen($yield) > 255) {
            flash('Yield / remarks is too long (255 max).', 'err');
        } elseif (exists_row($conn, "SELECT id FROM crop_history WHERE field_id=? AND crop_id=? AND season_id=? AND id <> ?", 'iiii', $fid, $crop, $sid, $id)) {
            flash('This crop is already recorded for this field in that season.', 'err');
        } elseif ($id) {
            q($conn, "UPDATE crop_history SET field_id=?, crop_id=?, season_id=?, season_label=?, planting_date=?, harvest_date=?, yield_notes=? WHERE id=?",
              'iiissssi', $fid, $crop, $sid, $season['name'], $plant, $harv, $yield, $id);
            flash('Season record updated.');
        } else {
            q($conn, "INSERT INTO crop_history (field_id, crop_id, season_id, season_label, planting_date, harvest_date, yield_notes, created_by) VALUES (?,?,?,?,?,?,?,?)",
              'iiissssi', $fid, $crop, $sid, $season['name'], $plant, $harv, $yield, $_SESSION['user_id']);
            flash('Season record added.');
        }
        $backQs = $fid ? "?field_id=$fid" : '';
    }
    header("Location: history.php" . $backQs);
    exit();
}

$fields = rows($conn, "SELECT id, name FROM fields ORDER BY name");
$crops = rows($conn, "SELECT c.id, c.name, p.name AS family FROM crops c JOIN plant_families p ON p.id=c.family_id ORDER BY c.name");
$seasons = rows($conn, "SELECT id, name FROM seasons ORDER BY start_date DESC");
$sel = (int)($_GET['field_id'] ?? 0);
$fCrop = (int)($_GET['crop_id'] ?? 0);
$fSeason = (int)($_GET['season_id'] ?? 0);
$search = trim($_GET['q'] ?? '');

$edit = null;
if (can_edit() && isset($_GET['edit'])) $edit = rows($conn, "SELECT * FROM crop_history WHERE id = ?", 'i', (int)$_GET['edit'])[0] ?? null;

$where = []; $tp = ''; $pr = [];
if ($sel)     { $where[] = "h.field_id = ?";  $tp .= 'i'; $pr[] = $sel; }
if ($fCrop)   { $where[] = "h.crop_id = ?";   $tp .= 'i'; $pr[] = $fCrop; }
if ($fSeason) { $where[] = "h.season_id = ?"; $tp .= 'i'; $pr[] = $fSeason; }
if ($search !== '') { $where[] = "(f.name LIKE ? OR c.name LIKE ? OR h.season_label LIKE ? OR h.yield_notes LIKE ?)"; $tp .= 'ssss'; array_push($pr, "%$search%", "%$search%", "%$search%", "%$search%"); }
$hist = rows($conn, "SELECT h.*, f.name AS field_name, c.name AS crop_name, p.name AS family
        FROM crop_history h JOIN fields f ON f.id=h.field_id JOIN crops c ON c.id=h.crop_id JOIN plant_families p ON p.id=c.family_id"
        . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . " ORDER BY h.planting_date DESC LIMIT 300", $tp, ...$pr);

$formField = (int)($edit['field_id'] ?? $sel);
$page_title = 'Crop History';
include 'header.php';
?>
<h1>Crop History</h1>

<?php if (can_edit()): ?>
<div class="card">
    <h2><?= $edit ? 'Edit season record' : 'Record a season' ?></h2>
    <?php if (!$seasons): ?><p class="bad">No seasons yet. <a href="seasons.php">Add a season first</a>.</p><?php endif; ?>
    <form method="post" class="stack"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
        <div class="row2">
            <div><label>Field *</label>
                <select name="field_id" required><option value="">-- select --</option>
                <?php foreach ($fields as $f) echo "<option value='" . (int)$f['id'] . "'" . ($formField === (int)$f['id'] ? ' selected' : '') . ">" . e($f['name']) . "</option>"; ?></select></div>
            <div><label>Crop planted *</label>
                <select name="crop_id" required><option value="">-- select --</option>
                <?php foreach ($crops as $c) echo "<option value='" . (int)$c['id'] . "'" . ((int)($edit['crop_id'] ?? 0) === (int)$c['id'] ? ' selected' : '') . ">" . e($c['name']) . " (" . e($c['family']) . ")</option>"; ?></select></div>
            <div><label>Season *</label>
                <select name="season_id" required><option value="">-- select --</option>
                <?php foreach ($seasons as $s) echo "<option value='" . (int)$s['id'] . "'" . ((int)($edit['season_id'] ?? 0) === (int)$s['id'] ? ' selected' : '') . ">" . e($s['name']) . "</option>"; ?></select></div>
            <div><label>Planting date *</label><input type="date" name="planting_date" required value="<?= e($edit['planting_date'] ?? '') ?>"></div>
            <div><label>Harvest date</label><input type="date" name="harvest_date" value="<?= e($edit['harvest_date'] ?? '') ?>"></div>
            <div><label>Yield / remarks</label><input name="yield_notes" maxlength="255" value="<?= e($edit['yield_notes'] ?? '') ?>"></div>
        </div>
        <p><button class="btn"><?= $edit ? 'Save changes' : 'Save season' ?></button>
        <?php if ($edit): ?><a class="btn grey" href="history.php<?= $sel ? "?field_id=$sel" : '' ?>">Cancel</a><?php endif; ?></p>
    </form>
</div>
<?php endif; ?>

<form method="get" class="searchbar">
    <input name="q" placeholder="Search field, crop, season, remarks..." value="<?= e($search) ?>">
    <select name="field_id"><option value="0">All fields</option>
        <?php foreach ($fields as $f) echo "<option value='" . (int)$f['id'] . "'" . ($sel === (int)$f['id'] ? ' selected' : '') . ">" . e($f['name']) . "</option>"; ?></select>
    <select name="crop_id"><option value="0">All crops</option>
        <?php foreach ($crops as $c) echo "<option value='" . (int)$c['id'] . "'" . ($fCrop === (int)$c['id'] ? ' selected' : '') . ">" . e($c['name']) . "</option>"; ?></select>
    <select name="season_id"><option value="0">All seasons</option>
        <?php foreach ($seasons as $s) echo "<option value='" . (int)$s['id'] . "'" . ($fSeason === (int)$s['id'] ? ' selected' : '') . ">" . e($s['name']) . "</option>"; ?></select>
    <button class="btn sm">Filter</button>
    <?php if ($sel || $fCrop || $fSeason || $search !== ''): ?><a class="btn sm grey" href="history.php">Clear</a><?php endif; ?>
</form>

<div class="tablewrap"><table>
    <tr><th>Field</th><th>Season</th><th>Crop</th><th>Family</th><th>Planted</th><th>Harvested</th><th>Remarks</th><?php if (can_edit()) echo '<th></th>'; ?></tr>
    <?php foreach ($hist as $h): ?>
    <tr><td><?= e($h['field_name']) ?></td><td><?= e($h['season_label']) ?></td><td><?= e($h['crop_name']) ?></td>
        <td><span class="tag"><?= e($h['family']) ?></span></td><td><?= e($h['planting_date']) ?></td><td><?= e($h['harvest_date']) ?></td><td><?= e($h['yield_notes']) ?></td>
        <?php if (can_edit()): ?><td>
            <a class="btn sm grey" href="history.php?edit=<?= (int)$h['id'] ?><?= $sel ? "&field_id=$sel" : '' ?>">Edit</a>
            <form method="post" class="inline" onsubmit="return confirm('Delete this season record?')"><?= csrf_field() ?>
            <input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$h['id'] ?>"><input type="hidden" name="back_field" value="<?= $sel ?>">
            <button class="btn sm danger">Delete</button></form></td><?php endif; ?></tr>
    <?php endforeach; if (!$hist) echo "<tr><td colspan='8' class='muted'>No records found.</td></tr>"; ?>
</table></div>
<?php include 'footer.php'; ?>
