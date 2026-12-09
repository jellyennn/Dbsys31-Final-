<?php
require_once 'auth.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (!can_edit()) { http_response_code(403); exit('Access denied'); }
    $act = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);
    if ($act === 'toggle') {
        q($conn, "UPDATE rotation_rules SET active = 1 - active WHERE id = ?", 'i', $id);
    } elseif ($act === 'delete') {
        q($conn, "DELETE FROM rotation_rules WHERE id = ?", 'i', $id);
        flash('Rule deleted.');
    } else {
        $type = $_POST['rule_type'] ?? '';
        $fam = (int)($_POST['family_id'] ?? 0) ?: null;
        $oth = (int)($_POST['other_family_id'] ?? 0) ?: null;
        $gap = (int)($_POST['gap_seasons'] ?? 0) ?: null;
        $reason = trim($_POST['reason'] ?? '');
        $err = '';
        if (!in_array($type, ['same_family_gap', 'avoid_after', 'prefer_after'], true)) $err = 'Choose a rule type.';
        elseif ($reason === '') $err = 'Please give a reason; it is shown with every suggestion.';
        elseif (mb_strlen($reason) > 255) $err = 'Reason is too long (255 characters max).';
        elseif ($type === 'same_family_gap' && (!$gap || $gap < 1 || $gap > 20)) $err = 'Enter the number of seasons to wait (1 to 20).';
        elseif ($type !== 'same_family_gap' && (!$fam || !$oth)) $err = 'Both plant families are required for this rule type.';
        if (!$err) {
            if ($type !== 'same_family_gap') $gap = null; else $oth = null;
            // duplicate check: same type + same families
            $dup = rows($conn, "SELECT id FROM rotation_rules WHERE rule_type = ? AND family_id <=> ? AND other_family_id <=> ? AND id <> ?", 'siii', $type, $fam, $oth, $id);
            if ($dup) $err = 'A rule of this type for the same plant families already exists. Edit it instead.';
        }
        if ($err) flash($err, 'err');
        elseif ($id) {
            q($conn, "UPDATE rotation_rules SET rule_type=?, family_id=?, other_family_id=?, gap_seasons=?, reason=? WHERE id=?", 'siiisi', $type, $fam, $oth, $gap, $reason, $id);
            flash('Rule updated.');
        } else {
            q($conn, "INSERT INTO rotation_rules (rule_type, family_id, other_family_id, gap_seasons, reason) VALUES (?,?,?,?,?)", 'siiis', $type, $fam, $oth, $gap, $reason);
            flash('Rule added.');
        }
    }
        header("Location: rules.php");
    exit();
}

$families = rows($conn, "SELECT * FROM plant_families ORDER BY name");
$edit = null;
if (can_edit() && isset($_GET['edit'])) $edit = rows($conn, "SELECT * FROM rotation_rules WHERE id = ?", 'i', (int)$_GET['edit'])[0] ?? null;
$rules = rows($conn, "SELECT r.*, a.name AS fam, b.name AS oth FROM rotation_rules r LEFT JOIN plant_families a ON a.id=r.family_id LEFT JOIN plant_families b ON b.id=r.other_family_id ORDER BY r.rule_type, r.id");
$labels = ['same_family_gap' => 'Same-family gap', 'avoid_after' => 'Avoid after', 'prefer_after' => 'Prefer after'];

$page_title = 'Rotation Rules';
include 'header.php';
?>
<h1>Rotation Rules</h1>

<?php if (can_edit()): ?>
<div class="card">
    <h2><?= $edit ? 'Edit rule' : 'Add a rule' ?></h2>
    <form method="post" class="stack"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
        <div class="row2">
            <div><label>Rule type *</label>
                <select name="rule_type" id="rt" required>
                    <option value="same_family_gap"<?= ($edit['rule_type'] ?? '') === 'same_family_gap' ? ' selected' : '' ?>>Same-family gap (don't repeat a family within N seasons)</option>
                    <option value="avoid_after"<?= ($edit['rule_type'] ?? '') === 'avoid_after' ? ' selected' : '' ?>>Avoid after (family A should not follow family B)</option>
                    <option value="prefer_after"<?= ($edit['rule_type'] ?? '') === 'prefer_after' ? ' selected' : '' ?>>Prefer after (family A is good after family B)</option>
                </select></div>
            <div><label>Family A (the crop being planted)</label>
                <select name="family_id"><option value="0">All families (gap rules only)</option>
                <?php foreach ($families as $f) echo "<option value='" . (int)$f['id'] . "'" . ((int)($edit['family_id'] ?? 0) === (int)$f['id'] ? ' selected' : '') . ">" . e($f['name']) . "</option>"; ?></select></div>
            <div id="othBox"><label>Family B (previous crop)</label>
                <select name="other_family_id"><option value="0">--</option>
                <?php foreach ($families as $f) echo "<option value='" . (int)$f['id'] . "'" . ((int)($edit['other_family_id'] ?? 0) === (int)$f['id'] ? ' selected' : '') . ">" . e($f['name']) . "</option>"; ?></select></div>
            <div id="gapBox"><label>Seasons to wait</label><input type="number" min="1" name="gap_seasons" max="20" value="<?= (int)($edit['gap_seasons'] ?? 1) ?>"></div>
        </div>
        <label>Reason (shown to the user) *</label><input name="reason" maxlength="255" required value="<?= e($edit['reason'] ?? '') ?>">
        <p><button class="btn"><?= $edit ? 'Save changes' : 'Add rule' ?></button>
        <?php if ($edit): ?><a class="btn grey" href="rules.php">Cancel</a><?php endif; ?></p>
    </form>
</div>
<script>
const rt = document.getElementById('rt');
function sync() { const g = rt.value === 'same_family_gap'; document.getElementById('gapBox').style.display = g ? '' : 'none'; document.getElementById('othBox').style.display = g ? 'none' : ''; }
rt.addEventListener('change', sync); sync();
</script>
<?php endif; ?>

<div class="tablewrap"><table>
    <tr><th>Type</th><th>Applies to</th><th>Detail</th><th>Reason</th><th>Status</th><?php if (can_edit()) echo '<th></th>'; ?></tr>
    <?php foreach ($rules as $r): ?>
    <tr>
        <td><?= e($labels[$r['rule_type']]) ?></td>
        <td><?= e($r['fam'] ?? 'All families') ?></td>
        <td><?= $r['rule_type'] === 'same_family_gap' ? 'Wait ' . (int)$r['gap_seasons'] . ' season(s)' : 'After ' . e($r['oth']) ?></td>
        <td><?= e($r['reason']) ?></td>
        <td><?= $r['active'] ? '<span class="good">Active</span>' : '<span class="muted">Off</span>' ?></td>
        <?php if (can_edit()): ?><td>
            <a class="btn sm grey" href="rules.php?edit=<?= (int)$r['id'] ?>">Edit</a>
            <form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn sm grey"><?= $r['active'] ? 'Turn off' : 'Turn on' ?></button></form>
            <form method="post" class="inline" onsubmit="return confirm('Delete this rule?')"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn sm danger">Delete</button></form>
        </td><?php endif; ?>
    </tr>
    <?php endforeach; ?>
</table></div>
<?php include 'footer.php'; ?>
