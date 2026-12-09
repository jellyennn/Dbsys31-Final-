<?php
require_once 'auth.php';
require_login();

$types = ['Cereal', 'Legume', 'Vegetable', 'Root crop', 'Fruit', 'Fiber', 'Other'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (!can_edit()) { http_response_code(403); exit('Access denied'); }
    $act = $_POST['action'] ?? '';
    $back = 'crops.php';

    if ($act === 'save_family') {
        $id = (int)($_POST['id'] ?? 0);
        $n = trim($_POST['name'] ?? '');
        $d = trim($_POST['description'] ?? '');
        if ($n === '' || mb_strlen($n) > 80) flash('Family name is required (80 characters max).', 'err');
        elseif (mb_strlen($d) > 255) flash('Description is too long (255 max).', 'err');
        elseif (exists_row($conn, "SELECT id FROM plant_families WHERE LOWER(name) = LOWER(?) AND id <> ?", 'si', $n, $id)) flash('A plant family named "' . $n . '" already exists.', 'err');
        elseif ($id) { q($conn, "UPDATE plant_families SET name=?, description=? WHERE id=?", 'ssi', $n, $d, $id); flash('Plant family updated.'); }
        else { q($conn, "INSERT INTO plant_families (name, description) VALUES (?,?)", 'ss', $n, $d); flash('Plant family added.'); }
    } elseif ($act === 'delete_family') {
        $ok = q($conn, "DELETE FROM plant_families WHERE id = ?", 'i', (int)$_POST['id']);
        flash($ok ? 'Plant family deleted.' : 'Cannot delete a family that still has crops.', $ok ? 'ok' : 'err');
    } elseif ($act === 'save_crop') {
        $id = (int)($_POST['id'] ?? 0);
        $n = trim($_POST['name'] ?? '');
        $fam = (int)($_POST['family_id'] ?? 0);
        $type = trim($_POST['crop_type'] ?? '');
        $notes = trim($_POST['notes'] ?? '');
        if ($n === '' || mb_strlen($n) > 100) flash('Crop name is required (100 characters max).', 'err');
        elseif (!$fam || !exists_row($conn, "SELECT id FROM plant_families WHERE id = ?", 'i', $fam)) flash('Please choose a plant family.', 'err');
        elseif (!in_array($type, $types, true)) flash('Please choose a crop type.', 'err');
        elseif (mb_strlen($notes) > 255) flash('Notes are too long (255 max).', 'err');
        elseif (exists_row($conn, "SELECT id FROM crops WHERE LOWER(name) = LOWER(?) AND id <> ?", 'si', $n, $id)) flash('A crop named "' . $n . '" already exists.', 'err');
        elseif ($id) { q($conn, "UPDATE crops SET name=?, crop_type=?, family_id=?, notes=? WHERE id=?", 'ssisi', $n, $type, $fam, $notes, $id); flash('Crop updated.'); }
        else { q($conn, "INSERT INTO crops (name, crop_type, family_id, notes) VALUES (?,?,?,?)", 'ssis', $n, $type, $fam, $notes); flash('Crop added.'); }
    } elseif ($act === 'delete_crop') {
        $ok = q($conn, "DELETE FROM crops WHERE id = ?", 'i', (int)$_POST['id']);
        flash($ok ? 'Crop deleted.' : 'Cannot delete a crop that is used in history records.', $ok ? 'ok' : 'err');
    }
    header("Location: $back");
    exit();
}

$families = rows($conn, "SELECT * FROM plant_families ORDER BY name");
$editCrop = $editFam = null;
if (can_edit() && isset($_GET['edit_crop'])) $editCrop = rows($conn, "SELECT * FROM crops WHERE id = ?", 'i', (int)$_GET['edit_crop'])[0] ?? null;
if (can_edit() && isset($_GET['edit_family'])) $editFam = rows($conn, "SELECT * FROM plant_families WHERE id = ?", 'i', (int)$_GET['edit_family'])[0] ?? null;

// search + filters
$search = trim($_GET['q'] ?? '');
$fFam = (int)($_GET['family_id'] ?? 0);
$fType = trim($_GET['crop_type'] ?? '');
$where = []; $tp = ''; $pr = [];
if ($search !== '') { $where[] = "(c.name LIKE ? OR c.notes LIKE ?)"; $tp .= 'ss'; $pr[] = "%$search%"; $pr[] = "%$search%"; }
if ($fFam) { $where[] = "c.family_id = ?"; $tp .= 'i'; $pr[] = $fFam; }
if ($fType !== '') { $where[] = "c.crop_type = ?"; $tp .= 's'; $pr[] = $fType; }
$crops = rows($conn, "SELECT c.*, p.name AS family FROM crops c JOIN plant_families p ON p.id = c.family_id"
    . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . " ORDER BY p.name, c.name", $tp, ...$pr);

$page_title = 'Crops & Plant Families';
include 'header.php';
?>
<h1>Crops &amp; Plant Families</h1>
<p class="muted">Each crop has a type and belongs to a plant family. Rotation rules work on families, so keep these accurate.</p>

<?php if (can_edit()): ?>
<div class="grid">
<div class="card">
    <h2><?= $editCrop ? 'Edit crop' : 'Add crop' ?></h2>
    <form method="post" class="stack"><?= csrf_field() ?><input type="hidden" name="action" value="save_crop"><input type="hidden" name="id" value="<?= (int)($editCrop['id'] ?? 0) ?>">
        <label>Crop name *</label><input name="name" maxlength="100" required value="<?= e($editCrop['name'] ?? '') ?>">
        <label>Crop type *</label>
        <select name="crop_type" required><option value="">-- select --</option>
            <?php foreach ($types as $t) echo "<option" . (($editCrop['crop_type'] ?? '') === $t ? ' selected' : '') . ">" . e($t) . "</option>"; ?></select>
        <label>Plant family *</label>
        <select name="family_id" required><option value="">-- select --</option>
            <?php foreach ($families as $f) echo "<option value='" . (int)$f['id'] . "'" . ((int)($editCrop['family_id'] ?? 0) === (int)$f['id'] ? ' selected' : '') . ">" . e($f['name']) . "</option>"; ?></select>
        <label>Notes</label><input name="notes" maxlength="255" value="<?= e($editCrop['notes'] ?? '') ?>">
        <p><button class="btn"><?= $editCrop ? 'Save changes' : 'Add crop' ?></button>
        <?php if ($editCrop): ?><a class="btn grey" href="crops.php">Cancel</a><?php endif; ?></p>
    </form>
</div>
<div class="card">
    <h2><?= $editFam ? 'Edit plant family' : 'Add plant family' ?></h2>
    <form method="post" class="stack"><?= csrf_field() ?><input type="hidden" name="action" value="save_family"><input type="hidden" name="id" value="<?= (int)($editFam['id'] ?? 0) ?>">
        <label>Family name *</label><input name="name" maxlength="80" required value="<?= e($editFam['name'] ?? '') ?>">
        <label>Description</label><input name="description" maxlength="255" value="<?= e($editFam['description'] ?? '') ?>">
        <p><button class="btn"><?= $editFam ? 'Save changes' : 'Add family' ?></button>
        <?php if ($editFam): ?><a class="btn grey" href="crops.php">Cancel</a><?php endif; ?></p>
    </form>
</div>
</div>
<?php endif; ?>

<form method="get" class="searchbar">
    <input name="q" placeholder="Search crop name or notes..." value="<?= e($search) ?>">
    <select name="family_id"><option value="0">All families</option>
        <?php foreach ($families as $f) echo "<option value='" . (int)$f['id'] . "'" . ($fFam === (int)$f['id'] ? ' selected' : '') . ">" . e($f['name']) . "</option>"; ?></select>
    <select name="crop_type"><option value="">All types</option>
        <?php foreach ($types as $t) echo "<option" . ($fType === $t ? ' selected' : '') . ">" . e($t) . "</option>"; ?></select>
    <button class="btn sm">Filter</button>
    <?php if ($search !== '' || $fFam || $fType !== ''): ?><a class="btn sm grey" href="crops.php">Clear</a><?php endif; ?>
</form>

<div class="tablewrap"><table>
    <tr><th>Crop</th><th>Type</th><th>Family</th><th>Notes</th><?php if (can_edit()) echo '<th></th>'; ?></tr>
    <?php foreach ($crops as $c): ?>
    <tr><td><?= e($c['name']) ?></td><td><?= e($c['crop_type']) ?></td><td><?= e($c['family']) ?></td><td><?= e($c['notes']) ?></td>
    <?php if (can_edit()): ?><td>
        <a class="btn sm grey" href="crops.php?edit_crop=<?= (int)$c['id'] ?>">Edit</a>
        <form method="post" class="inline" onsubmit="return confirm('Delete this crop?')"><?= csrf_field() ?>
        <input type="hidden" name="action" value="delete_crop"><input type="hidden" name="id" value="<?= (int)$c['id'] ?>"><button class="btn sm danger">Delete</button></form>
    </td><?php endif; ?></tr>
    <?php endforeach; if (!$crops) echo "<tr><td colspan='5' class='muted'>No crops found.</td></tr>"; ?>
</table></div>

<h2>Plant families</h2>
<div class="tablewrap"><table>
    <tr><th>Family</th><th>Description</th><?php if (can_edit()) echo '<th></th>'; ?></tr>
    <?php foreach ($families as $f): ?>
    <tr><td><?= e($f['name']) ?></td><td><?= e($f['description']) ?></td>
    <?php if (can_edit()): ?><td>
        <a class="btn sm grey" href="crops.php?edit_family=<?= (int)$f['id'] ?>">Edit</a>
        <form method="post" class="inline" onsubmit="return confirm('Delete this plant family and its rules?')"><?= csrf_field() ?>
        <input type="hidden" name="action" value="delete_family"><input type="hidden" name="id" value="<?= (int)$f['id'] ?>"><button class="btn sm danger">Delete</button></form>
    </td><?php endif; ?></tr>
    <?php endforeach; ?>
</table></div>
<?php include 'footer.php'; ?>
