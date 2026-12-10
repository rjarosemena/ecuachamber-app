<?php
/** Admin only. Staff manage members, events, content and the CRM; admins also edit tiers and roles. */
$me = require_admin();
$title = 'Staff & roles';
$search = g('q');
if (is_post()) {
    if (p('action') === 'create') {
        $name = p('name'); $email = strtolower(p('email')); $role = p('role') === 'admin' ? 'admin' : 'staff';
        if (mb_strlen($name) < 2 || !valid_email($email)) { flash_error('Name and a valid email are required.'); redirect('/admin/staff'); }
        if (val('SELECT id FROM users WHERE email = ?', [$email])) { flash_error('That email already has an account. Search for it below and change its role.'); redirect('/admin/staff'); }
        $password = 'Ec' . bin2hex(random_bytes(5));
        create_user($email, $name, $password, $role, true);
        flash("Created $role account for $email. Temporary password: $password (they must change it at first log in).");
        redirect('/admin/staff');
    }
    $uid = p_int('user_id');
    $role = in_array(p('role'), ['member', 'staff', 'admin'], true) ? p('role') : 'member';
    if ($uid && $uid !== (int)$me['id']) {
        q('UPDATE users SET role = ?, session_version = session_version + 1 WHERE id = ?', [$role, $uid]);
        $u = row('SELECT full_name FROM users WHERE id = ?', [$uid]);
        flash("{$u['full_name']} is now $role.");
    }
    redirect('/admin/staff?q=' . urlencode($search));
}
$users = $search === ''
    ? rows("SELECT * FROM users WHERE role <> 'member' ORDER BY full_name")
    : rows("SELECT * FROM users WHERE CONCAT_WS(' ', full_name, email) LIKE ? ORDER BY full_name LIMIT 100", ["%$search%"]);
?>
<h1 class="h2">Staff &amp; roles</h1>
<p class="text-sm text-muted"><strong>Staff</strong> can manage members, events, content and the CRM. <strong>Admins</strong> can also edit tiers and roles. Search to promote any user.</p>
<form class="filters"><input name="q" value="<?= e($search) ?>" placeholder="Search users" class="input"><button class="btn btn-primary">Search</button></form>
<div class="card flush">
    <table class="table">
        <thead><tr><th>Name</th><th>Email</th><th>Last log in</th><th>Role</th></tr></thead>
        <tbody>
        <?php foreach ($users as $u): ?>
            <tr><td><?= e($u['full_name']) ?></td><td><?= e($u['email']) ?></td><td><?= fmt_date($u['last_login_at']) ?></td>
                <td><?php if ((int)$u['id'] === (int)$me['id']): ?><?= e($u['role']) ?> (you)<?php else: ?>
                    <form method="post" class="row"><?= csrf_field() ?><input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                        <select name="role" class="input" style="width:auto"><?php foreach (['member', 'staff', 'admin'] as $r): ?><option value="<?= $r ?>"<?= sel($r === $u['role']) ?>><?= ucfirst($r) ?></option><?php endforeach ?></select>
                        <button class="btn btn-outline btn-sm">Save</button></form><?php endif ?></td></tr>
        <?php endforeach ?>
        </tbody>
    </table>
</div>
<details class="card">
    <summary>+ Add a staff or admin account</summary>
    <form method="post" class="form-grid cols-4">
        <?= csrf_field() ?><input type="hidden" name="action" value="create">
        <input name="name" placeholder="Full name" class="input" required>
        <input name="email" type="email" placeholder="Email" class="input" required>
        <select name="role" class="input"><option value="staff">Staff</option><option value="admin">Admin</option></select>
        <div><button class="btn btn-primary">Create account</button></div>
    </form>
    <p class="text-xs text-muted mt-2">A temporary password is shown once after you create the account. Share it privately; they must change it at first log in.</p>
</details>
