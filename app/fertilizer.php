<?php
require_once 'auth.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (!can_edit()) { http_response_code(403); exit('Access denied'); }
    $fid = (int)($_POST['field_id'] ?? 0);
    if (($_POST['action'] ?? '') === 'delete') {
        q($conn, "DELETE FROM fertilizer_records WHERE id = ?", 'i', (int)$_POST['id']);
        flash('Fertilizer record deleted.');
        $fid = (int)($_POST['back_field'] ?? 0);
    } else {
        $id = (int)($_POST['id'] ?? 0);
        $sid = (int)($_POST['season_id'] ?? 0) ?: null;
        $prod = trim($_POST['product'] ?? '');
        $type = $_POST['fert_type'] ?? '';
        $n = opt_num($_POST['n_percent'] ?? ''); $p = opt_num($_POST['p_percent'] ?? ''); $k = opt_num($_POST['k_percent'] ?? '');
        $amt = is_numeric($_POST['amount_kg'] ?? '') ? (float)$_POST['amount_kg'] : 0;
        $date = $_POST['applied_on'] ?? '';
        $notes = trim($_POST['notes'] ?? '');
        $npkBad = false;
        foreach ([$n, $p, $k] as $v) if ($v === false || ($v !== null && ($v < 0 || $v > 100))) $npkBad = true;
        if (!$fid || $prod === '' || $amt <= 0 || $date === '') {
            flash('Field, product, a positive amount and the date are required.', 'err');
        } elseif (!exists_row($conn, "SELECT id FROM fields WHERE id = ?", 'i', $fid)) {
            flash('The selected field does not exist.', 'err');
        } elseif ($sid && !exists_row($conn, "SELECT id FROM seasons WHERE id = ?", 'i', $sid)) {
            flash('The selected season does not exist.', 'err');
        } elseif (!in_array($type, ['organic', 'synthetic', 'other'], true)) {
            flash('Please choose a fertilizer type.', 'err');
        } elseif (mb_strlen($prod) > 100 || mb_strlen($notes) > 255) {
            flash('Product (100) or notes (255) is too long.', 'err');
        } elseif ($npkBad) {
            flash('N, P and K must be numbers between 0 and 100.', 'err');
        } elseif (($n ?? 0) + ($p ?? 0) + ($k ?? 0) > 100) {
            flash('N + P + K cannot add up to more than 100%.', 'err');
        } elseif ($amt > 99999999) {
            flash('Amount is too large.', 'err');
        } elseif (!valid_date($date)) {
            flash('Please enter a valid application date.', 'err');
        } elseif (exists_row($conn, "SELECT id FROM fertilizer_records WHERE field_id=? AND LOWER(product)=LOWER(?) AND applied_on=? AND amount_kg=? AND id <> ?", 'issdi', $fid, $prod, $date, $amt, $id)) {
            flash('An identical application (same field, product, date and amount) is already recorded.', 'err');
        } elseif ($id) {
            q($conn, "UPDATE fertilizer_records SET field_id=?, season_id=?, product=?, fert_type=?, n_percent=?, p_percent=?, k_percent=?, amount_kg=?, applied_on=?, notes=? WHERE id=?",
              'iissddddssi', $fid, $sid, $prod, $type, $n, $p, $k, $amt, $date, $notes, $id);
            flash('Fertilizer record updated.');
        } else {
            q($conn, "INSERT INTO fertilizer_records (field_id, season_id, product, fert_type, n_percent, p_percent, k_percent, amount_kg, applied_on, notes, created_by) VALUES (?,?,?,?,?,?,?,?,?,?,?)",
              'iissddddssi', $fid, $sid, $prod, $type, $n, $p, $k, $amt, $date, $notes, $_SESSION['user_id']);
            flash('Fertilizer application recorded.');
        }
    }
    header("Location: fertilizer.php" . ($fid ? '?field_id=' . $fid : ''));
    exit();
}

$fields = rows($conn, "SELECT id, name FROM fields ORDER BY name");
$seasons = rows($conn, "SELECT id, name FROM seasons ORDER BY start_date DESC");
$sel = (int)($_GET['field_id'] ?? 0);
$fSeason = (int)($_GET['season_id'] ?? 0);
$fType = $_GET['fert_type'] ?? '';
$search = trim($_GET['q'] ?? '');

$edit = null;
if (can_edit() && isset($_GET['edit'])) $edit = rows($conn, "SELECT * FROM fertilizer_records WHERE id = ?", 'i', (int)$_GET['edit'])[0] ?? null;

$where = []; $tp = ''; $pr = [];
if ($sel)     { $where[] = "r.field_id = ?";  $tp .= 'i'; $pr[] = $sel; }
if ($fSeason) { $where[] = "r.season_id = ?"; $tp .= 'i'; $pr[] = $fSeason; }
if (in_array($fType, ['organic', 'synthetic', 'other'], true)) { $where[] = "r.fert_type = ?"; $tp .= 's'; $pr[] = $fType; } else $fType = '';
if ($search !== '') { $where[] = "(r.product LIKE ? OR r.notes LIKE ? OR f.name LIKE ?)"; $tp .= 'sss'; array_push($pr, "%$search%", "%$search%", "%$search%"); }
$recs = rows($conn, "SELECT r.*, f.name AS field_name, COALESCE(s.name, h.season_label) AS season_name
        FROM fertilizer_records r JOIN fields f ON f.id=r.field_id
        LEFT JOIN seasons s ON s.id=r.season_id LEFT JOIN crop_history h ON h.id=r.crop_history_id"
        . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . " ORDER BY r.applied_on DESC LIMIT 300", $tp, ...$pr);

$formField = (int)($edit['field_id'] ?? $sel);
$page_title = 'Fertilizer Records';
include 'header.php';
?>
<h1>Fertilizer Records</h1>

<?php if (can_edit()): ?>
<div class="card">
    <h2><?= $edit ? 'Edit application' : 'Record an application' ?></h2>
    <form method="post" class="stack"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
        <div class="row2">
            <div><label>Field *</label><select name="field_id" required><option value="">-- select --</option>
                <?php foreach ($fields as $f) echo "<option value='" . (int)$f['id'] . "'" . ($formField === (int)$f['id'] ? ' selected' : '') . ">" . e($f['name']) . "</option>"; ?></select></div>
            <div><label>Season</label><select name="season_id"><option value="">-- none --</option>
                <?php foreach ($seasons as $s) echo "<option value='" . (int)$s['id'] . "'" . ((int)($edit['season_id'] ?? 0) === (int)$s['id'] ? ' selected' : '') . ">" . e($s['name']) . "</option>"; ?></select></div>
            <div><label>Fertilizer name *</label><input name="product" maxlength="100" placeholder="e.g. Urea 46-0-0, compost" required value="<?= e($edit['product'] ?? '') ?>"></div>
            <div><label>Type *</label><select name="fert_type" required>
                <?php foreach (['synthetic' => 'Synthetic', 'organic' => 'Organic', 'other' => 'Other'] as $v => $l) echo "<option value='$v'" . (($edit['fert_type'] ?? 'synthetic') === $v ? ' selected' : '') . ">$l</option>"; ?></select></div>
            <div><label>N %</label><input type="number" step="0.01" min="0" max="100" name="n_percent" value="<?= e($edit['n_percent'] ?? '') ?>"></div>
            <div><label>P %</label><input type="number" step="0.01" min="0" max="100" name="p_percent" value="<?= e($edit['p_percent'] ?? '') ?>"></div>
            <div><label>K %</label><input type="number" step="0.01" min="0" max="100" name="k_percent" value="<?= e($edit['k_percent'] ?? '') ?>"></div>
            <div><label>Quantity applied (kg) *</label><input type="number" step="0.01" min="0.01" name="amount_kg" required value="<?= e($edit['amount_kg'] ?? '') ?>"></div>
            <div><label>Date applied *</label><input type="date" name="applied_on" required value="<?= e($edit['applied_on'] ?? '') ?>"></div>
            <div><label>Notes</label><input name="notes" maxlength="255" value="<?= e($edit['notes'] ?? '') ?>"></div>
        </div>
        <p><button class="btn"><?= $edit ? 'Save changes' : 'Save application' ?></button>
        <?php if ($edit): ?><a class="btn grey" href="fertilizer.php<?= $sel ? "?field_id=$sel" : '' ?>">Cancel</a><?php endif; ?></p>
    </form>
</div>
<?php endif; ?>

<form method="get" class="searchbar">
    <input name="q" placeholder="Search fertilizer, field, notes..." value="<?= e($search) ?>">
    <select name="field_id"><option value="0">All fields</option>
        <?php foreach ($fields as $f) echo "<option value='" . (int)$f['id'] . "'" . ($sel === (int)$f['id'] ? ' selected' : '') . ">" . e($f['name']) . "</option>"; ?></select>
    <select name="season_id"><option value="0">All seasons</option>
        <?php foreach ($seasons as $s) echo "<option value='" . (int)$s['id'] . "'" . ($fSeason === (int)$s['id'] ? ' selected' : '') . ">" . e($s['name']) . "</option>"; ?></select>
    <select name="fert_type"><option value="">All types</option>
        <?php foreach (['synthetic', 'organic', 'other'] as $t) echo "<option" . ($fType === $t ? ' selected' : '') . ">$t</option>"; ?></select>
    <button class="btn sm">Filter</button>
    <?php if ($sel || $fSeason || $fType !== '' || $search !== ''): ?><a class="btn sm grey" href="fertilizer.php">Clear</a><?php endif; ?>
</form>

<div class="tablewrap"><table>
    <tr><th>Date</th><th>Field</th><th>Season</th><th>Fertilizer</th><th>Type</th><th>N-P-K %</th><th>Quantity (kg)</th><th>Notes</th><?php if (can_edit()) echo '<th></th>'; ?></tr>
    <?php foreach ($recs as $r): ?>
    <tr><td><?= e($r['applied_on']) ?></td><td><?= e($r['field_name']) ?></td><td><?= e($r['season_name']) ?></td><td><?= e($r['product']) ?></td>
        <td><?= e($r['fert_type']) ?></td><td><?= e(($r['n_percent'] ?? '-') . '-' . ($r['p_percent'] ?? '-') . '-' . ($r['k_percent'] ?? '-')) ?></td>
        <td><?= e($r['amount_kg']) ?></td><td><?= e($r['notes']) ?></td>
        <?php if (can_edit()): ?><td>
            <a class="btn sm grey" href="fertilizer.php?edit=<?= (int)$r['id'] ?><?= $sel ? "&field_id=$sel" : '' ?>">Edit</a>
            <form method="post" class="inline" onsubmit="return confirm('Delete this record?')"><?= csrf_field() ?>
            <input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="back_field" value="<?= $sel ?>"><button class="btn sm danger">Delete</button></form></td><?php endif; ?></tr>
    <?php endforeach; if (!$recs) echo "<tr><td colspan='9' class='muted'>No records found.</td></tr>"; ?>
</table></div>
<?php include 'footer.php'; ?>
