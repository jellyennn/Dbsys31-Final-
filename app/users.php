<?php
require_once 'auth.php';
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = (int)($_POST['id'] ?? 0);
    if (($_POST['action'] ?? '') === 'delete') {
        if ($id === (int)$_SESSION['user_id']) flash('You cannot delete your own account.', 'err');
        else { q($conn, "DELETE FROM users WHERE id = ?", 'i', $id); flash('User deleted.'); }
    } else {
        $role = $_POST['role'] ?? '';
        if (!in_array($role, ['admin', 'manager', 'farmer', 'other'], true)) flash('Invalid role.', 'err');
        elseif ($id === (int)$_SESSION['user_id'] && $role !== 'admin') flash('You cannot remove your own admin role.', 'err');
        else { q($conn, "UPDATE users SET role = ? WHERE id = ?", 'si', $role, $id); flash('Role updated.'); }
    }
    header("Location: users.php");
    exit();
}

$users = rows($conn, "SELECT id, name, email, contact_number, role, created_at FROM users ORDER BY created_at");
$page_title = 'Users';
include 'header.php';
?>
<h1>Users</h1>
<p class="muted">Admin and manager can add or edit records. Farmer and other roles can view fields, history, fertilizer records and suggestions.</p>
<div class="tablewrap"><table>
    <tr><th>Name</th><th>Email</th><th>Contact</th><th>Role</th><th>Registered</th><th></th></tr>
    <?php foreach ($users as $u): ?>
    <tr><td><?= e($u['name']) ?></td><td><?= e($u['email']) ?></td><td><?= e($u['contact_number']) ?></td>
        <td><form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
            <select name="role"><?php foreach (['admin', 'manager', 'farmer', 'other'] as $r) echo "<option" . ($u['role'] === $r ? ' selected' : '') . ">$r</option>"; ?></select>
            <button class="btn sm">Save</button></form></td>
        <td><?= e($u['created_at']) ?></td>
        <td><?php if ((int)$u['id'] !== (int)$_SESSION['user_id']): ?>
            <form method="post" class="inline" onsubmit="return confirm('Delete this user?')"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$u['id'] ?>"><button class="btn sm danger">Delete</button></form>
        <?php endif; ?></td></tr>
    <?php endforeach; ?>
</table></div>
<?php include 'footer.php'; ?>
