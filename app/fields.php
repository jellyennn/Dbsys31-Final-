<?php
require_once 'auth.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (!can_edit()) { http_response_code(403); exit('Access denied'); }
    $act = $_POST['action'] ?? '';
    if ($act === 'delete') {
        q($conn, "DELETE FROM fields WHERE id = ?", 'i', (int)$_POST['id']);
        flash('Field deleted (its history and fertilizer records were removed too).');
    } else {
        $id   = (int)($_POST['id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $loc  = trim($_POST['location'] ?? '');
        $area = opt_num($_POST['area_ha'] ?? '');
        $soil = trim($_POST['soil_type'] ?? '');
        $notes = trim($_POST['notes'] ?? '');
        if ($name === '' || mb_strlen($name) > 100) {
            flash('Field name is required (100 characters max).', 'err');
        } elseif ($area === false || ($area !== null && ($area < 0 || $area > 99999999))) {
            flash('Area must be a number of hectares, zero or more.', 'err');
        } elseif (mb_strlen($loc) > 150 || mb_strlen($soil) > 60) {
            flash('Location (150) or soil type (60) is too long.', 'err');
        } elseif (exists_row($conn, "SELECT id FROM fields WHERE LOWER(name) = LOWER(?) AND id <> ?", 'si', $name, $id)) {
            flash('A field named "' . $name . '" already exists.', 'err');
        } elseif ($id) {
            q($conn, "UPDATE fields SET name=?, location=?, area_ha=?, soil_type=?, notes=? WHERE id=?", 'ssdssi', $name, $loc, $area, $soil, $notes, $id);
            flash('Field updated.');
        } else {
            q($conn, "INSERT INTO fields (name, location, area_ha, soil_type, notes, created_by) VALUES (?,?,?,?,?,?)", 'ssdssi', $name, $loc, $area, $soil, $notes, $_SESSION['user_id']);
            flash('Field added.');
        }
    }
    header("Location: fields.php");
    exit();
}

$edit = null;
if (can_edit() && isset($_GET['edit'])) {
    $r = rows($conn, "SELECT * FROM fields WHERE id = ?", 'i', (int)$_GET['edit']);
    $edit = $r[0] ?? null;
}
$search = trim($_GET['q'] ?? '');
$base = "SELECT f.*, (SELECT COUNT(*) FROM crop_history h WHERE h.field_id = f.id) AS seasons FROM fields f";
$fields = $search !== '' ? rows($conn, "$base WHERE f.name LIKE ? OR f.location LIKE ? OR f.soil_type LIKE ? ORDER BY f.name", 'sss', "%$search%", "%$search%", "%$search%")
                         : rows($conn, "$base ORDER BY f.name");

$page_title = 'Fields';
include 'header.php';
?>
<h1>Fields</h1>

<?php if (can_edit()): ?>
<div class="card">
    <h2><?= $edit ? 'Edit field' : 'Add a field' ?></h2>
    <form method="post" class="stack">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
        <div class="row2">
            <div><label>Field name *</label><input name="name" required value="<?= e($edit['name'] ?? '') ?>"></div>
            <div><label>Location</label><input name="location" value="<?= e($edit['location'] ?? '') ?>"></div>
            <div><label>Area (hectares)</label><input type="number" step="0.01" min="0" name="area_ha" value="<?= e($edit['area_ha'] ?? '') ?>"></div>
            <div><label>Soil type</label><input name="soil_type" placeholder="e.g. clay loam" value="<?= e($edit['soil_type'] ?? '') ?>"></div>
        </div>
        <label>Notes</label><textarea name="notes" rows="2"><?= e($edit['notes'] ?? '') ?></textarea>
        <p><button class="btn"><?= $edit ? 'Save changes' : 'Add field' ?></button>
        <?php if ($edit): ?><a class="btn grey" href="fields.php">Cancel</a><?php endif; ?></p>
    </form>
</div>
<?php endif; ?>

<form method="get" class="searchbar"><input name="q" placeholder="Search by field name, location or soil..." value="<?= e($search) ?>"><button class="btn sm">Search</button>
    <?php if ($search !== ''): ?><a class="btn sm grey" href="fields.php">Clear</a><?php endif; ?></form>

<div class="tablewrap"><table>
    <tr><th>Name</th><th>Location</th><th>Area (ha)</th><th>Soil</th><th>Seasons recorded</th><th>Actions</th></tr>
    <?php foreach ($fields as $f): ?>
    <tr>
        <td><?= e($f['name']) ?></td><td><?= e($f['location']) ?></td><td><?= e($f['area_ha']) ?></td>
        <td><?= e($f['soil_type']) ?></td><td><?= (int)$f['seasons'] ?></td>
        <td>
            <a class="btn sm" href="recommend.php?field_id=<?= (int)$f['id'] ?>">Suggest next crop</a>
            <a class="btn sm grey" href="history.php?field_id=<?= (int)$f['id'] ?>">History</a>
            <?php if (can_edit()): ?>
            <a class="btn sm grey" href="fields.php?edit=<?= (int)$f['id'] ?>">Edit</a>
            <form method="post" class="inline" onsubmit="return confirm('Delete this field and ALL its records?')">
                <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$f['id'] ?>">
                <button class="btn sm danger">Delete</button>
            </form>
            <?php endif; ?>
        </td>
    </tr>
    <?php endforeach; if (!$fields) echo "<tr><td colspan='6' class='muted'>No fields found.</td></tr>"; ?>
</table></div>
<?php include 'footer.php'; ?>
