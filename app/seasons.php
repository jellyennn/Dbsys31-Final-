<?php
require_once 'auth.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (!can_edit()) { http_response_code(403); exit('Access denied'); }
    if (($_POST['action'] ?? '') === 'delete') {
        // history keeps its season label; only the link is cleared (ON DELETE SET NULL)
        q($conn, "DELETE FROM seasons WHERE id = ?", 'i', (int)$_POST['id']);
        flash('Season deleted. Existing crop history keeps its season label.');
    } else {
        $id = (int)($_POST['id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $start = $_POST['start_date'] ?? '';
        $end = $_POST['end_date'] ?? '';
        $notes = trim($_POST['notes'] ?? '');
        if ($name === '' || mb_strlen($name) > 50) flash('Season name is required (50 characters max).', 'err');
        elseif (!valid_date($start) || !valid_date($end)) flash('Please enter valid start and end dates.', 'err');
        elseif ($end < $start) flash('The end date cannot be before the start date.', 'err');
        elseif (exists_row($conn, "SELECT id FROM seasons WHERE name = ? AND id <> ?", 'si', $name, $id)) flash('A season named "' . $name . '" already exists.', 'err');
        elseif ($id) {
            q($conn, "UPDATE seasons SET name=?, start_date=?, end_date=?, notes=? WHERE id=?", 'ssssi', $name, $start, $end, $notes, $id);
            // keep the label copy on history rows in sync so rotation logic still groups them
            q($conn, "UPDATE crop_history SET season_label=? WHERE season_id=?", 'si', $name, $id);
            flash('Season updated.');
        } else {
            q($conn, "INSERT INTO seasons (name, start_date, end_date, notes) VALUES (?,?,?,?)", 'ssss', $name, $start, $end, $notes);
            flash('Season added.');
        }
    }
    header("Location: seasons.php");
    exit();
}

$edit = null;
if (can_edit() && isset($_GET['edit'])) $edit = rows($conn, "SELECT * FROM seasons WHERE id = ?", 'i', (int)$_GET['edit'])[0] ?? null;

$search = trim($_GET['q'] ?? '');
$sql = "SELECT s.*, (SELECT COUNT(*) FROM crop_history h WHERE h.season_id = s.id) AS plantings,
               (SELECT COUNT(*) FROM fertilizer_records r WHERE r.season_id = s.id) AS ferts FROM seasons s";
$list = $search !== '' ? rows($conn, "$sql WHERE s.name LIKE ? OR s.notes LIKE ? ORDER BY s.start_date DESC", 'ss', "%$search%", "%$search%")
                       : rows($conn, "$sql ORDER BY s.start_date DESC");

$page_title = 'Seasons';
include 'header.php';
?>
<h1>Seasons</h1>
<p class="muted">Define your planting seasons once, then pick them when recording crop history and fertilizer use.</p>

<?php if (can_edit()): ?>
<div class="card">
    <h2><?= $edit ? 'Edit season' : 'Add a season' ?></h2>
    <form method="post" class="stack"><?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
        <div class="row2">
            <div><label>Season name *</label><input name="name" maxlength="50" placeholder="e.g. Wet 2026" required value="<?= e($edit['name'] ?? '') ?>"></div>
            <div><label>Planting period starts *</label><input type="date" name="start_date" required value="<?= e($edit['start_date'] ?? '') ?>"></div>
            <div><label>Planting period ends *</label><input type="date" name="end_date" required value="<?= e($edit['end_date'] ?? '') ?>"></div>
            <div><label>Notes</label><input name="notes" maxlength="255" placeholder="e.g. typhoon delayed planting" value="<?= e($edit['notes'] ?? '') ?>"></div>
        </div>
        <p><button class="btn"><?= $edit ? 'Save changes' : 'Add season' ?></button>
        <?php if ($edit): ?><a class="btn grey" href="seasons.php">Cancel</a><?php endif; ?></p>
    </form>
</div>
<?php endif; ?>

<form method="get" class="searchbar"><input name="q" placeholder="Search seasons..." value="<?= e($search) ?>"><button class="btn sm">Search</button>
    <?php if ($search !== ''): ?><a class="btn sm grey" href="seasons.php">Clear</a><?php endif; ?></form>

<div class="tablewrap"><table>
    <tr><th>Season</th><th>Starts</th><th>Ends</th><th>Crop records</th><th>Fertilizer records</th><th>Notes</th><?php if (can_edit()) echo '<th></th>'; ?></tr>
    <?php foreach ($list as $s): ?>
    <tr><td><b><?= e($s['name']) ?></b></td><td><?= e($s['start_date']) ?></td><td><?= e($s['end_date']) ?></td>
        <td><a href="history.php?season_id=<?= (int)$s['id'] ?>"><?= (int)$s['plantings'] ?></a></td>
        <td><a href="fertilizer.php?season_id=<?= (int)$s['id'] ?>"><?= (int)$s['ferts'] ?></a></td><td><?= e($s['notes']) ?></td>
        <?php if (can_edit()): ?><td>
            <a class="btn sm grey" href="seasons.php?edit=<?= (int)$s['id'] ?>">Edit</a>
            <form method="post" class="inline" onsubmit="return confirm('Delete this season? Records keep their season label.')"><?= csrf_field() ?>
            <input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$s['id'] ?>"><button class="btn sm danger">Delete</button></form></td><?php endif; ?></tr>
    <?php endforeach; if (!$list) echo "<tr><td colspan='7' class='muted'>No seasons found.</td></tr>"; ?>
</table></div>
<?php include 'footer.php'; ?>
