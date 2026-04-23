<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

$db = getDB();

$action = $_GET['action'] ?? '';
$id     = (int)($_GET['id'] ?? 0);

if ($action === 'delete' && $id && $id !== (int)$_SESSION['user_id']) {
    $db->prepare("DELETE FROM users WHERE id=?")->execute([$id]);
    setFlash('success', 'User deleted.');
    redirect('users.php');
}

if ($action === 'toggle_role' && $id && $id !== (int)$_SESSION['user_id']) {
    $user = $db->prepare("SELECT role FROM users WHERE id=?");
    $user->execute([$id]);
    $u = $user->fetch();
    $newRole = $u['role'] === 'admin' ? 'client' : 'admin';
    $db->prepare("UPDATE users SET role=? WHERE id=?")->execute([$newRole, $id]);
    setFlash('success', 'User role updated.');
    redirect('users.php');
}

require_once 'header.php';

$search = sanitize($_GET['search'] ?? '');
$params = [];
$where  = '';
if ($search) {
    $where  = "WHERE username LIKE ? OR email LIKE ? OR first_name LIKE ? OR last_name LIKE ?";
    $params = array_fill(0, 4, "%$search%");
}

$stmt = $db->prepare("SELECT u.*, (SELECT COUNT(*) FROM orders WHERE user_id=u.id) AS order_count FROM users u $where ORDER BY u.created_at DESC");
$stmt->execute($params);
$users = $stmt->fetchAll();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4><i class="fa fa-users text-warning"></i> Users (<?= count($users) ?>)</h4>
    <form method="GET" action="users.php" class="d-flex">
        <input type="text" name="search" class="form-control form-control-sm mr-2" placeholder="Search..." value="<?= sanitize($search) ?>">
        <button type="submit" class="btn btn-sm btn-warning">Search</button>
    </form>
</div>

<div class="table-card p-3">
    <div class="table-responsive">
        <table class="table table-hover table-sm">
            <thead class="thead-dark">
                <tr><th>Name</th><th>Username</th><th>Email</th><th>Role</th><th>Orders</th><th>Joined</th><th>Actions</th></tr>
            </thead>
            <tbody>
                <?php foreach ($users as $u): ?>
                <tr>
                    <td><?= sanitize($u['first_name'].' '.$u['last_name']) ?></td>
                    <td><code><?= sanitize($u['username']) ?></code></td>
                    <td><?= sanitize($u['email']) ?></td>
                    <td>
                        <?php if ($u['role'] === 'admin'): ?>
                            <span class="badge badge-warning"><i class="fa fa-shield-alt"></i> Admin</span>
                        <?php else: ?>
                            <span class="badge badge-secondary">Client</span>
                        <?php endif; ?>
                    </td>
                    <td><span class="badge badge-info"><?= $u['order_count'] ?></span></td>
                    <td><?= date('d/m/Y', strtotime($u['created_at'])) ?></td>
                    <td>
                        <?php if ($u['id'] != $_SESSION['user_id']): ?>
                        <a href="users.php?action=toggle_role&id=<?=$u['id']?>" class="btn btn-sm btn-outline-warning"
                           onclick="return confirm('Toggle admin role for this user?')"
                           title="Toggle Role"><i class="fa fa-user-shield"></i></a>
                        <a href="users.php?action=delete&id=<?=$u['id']?>" class="btn btn-sm btn-danger"
                           onclick="return confirm('Delete this user and all their data?')"
                           title="Delete"><i class="fa fa-trash"></i></a>
                        <?php else: ?>
                        <span class="text-muted">(you)</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once 'footer.php'; ?>
