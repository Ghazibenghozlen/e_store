<?php require_once 'header.php';
$db = getDB();

$id     = (int)($_GET['id']     ?? 0);
$action = $_GET['action'] ?? '';

if ($action === 'delete' && $id) {
    $db->prepare("DELETE FROM messages WHERE id=?")->execute([$id]);
    setFlash('success', 'Message deleted.');
    redirect('messages.php');
}

// Mark as read when viewing
if ($id) {
    $db->prepare("UPDATE messages SET is_read=1 WHERE id=?")->execute([$id]);
    $stmt = $db->prepare("SELECT * FROM messages WHERE id=?");
    $stmt->execute([$id]);
    $message = $stmt->fetch();
}

$messages = $db->query("SELECT * FROM messages ORDER BY created_at DESC")->fetchAll();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4><i class="fa fa-envelope text-warning"></i> Contact Messages</h4>
    <?php if ($id): ?>
    <a href="messages.php" class="btn btn-outline-secondary"><i class="fa fa-arrow-left"></i> Back</a>
    <?php endif; ?>
</div>

<?php if ($id && isset($message)): ?>
<div class="table-card p-4">
    <h5><?= sanitize($message['subject'] ?: '(No Subject)') ?></h5>
    <hr>
    <div class="row mb-3">
        <div class="col-md-6">
            <strong>From:</strong> <?= sanitize($message['name']) ?> &lt;<?= sanitize($message['email']) ?>&gt;
        </div>
        <div class="col-md-6 text-right">
            <small class="text-muted"><?= date('d/m/Y H:i', strtotime($message['created_at'])) ?></small>
        </div>
    </div>
    <div class="card bg-light p-3">
        <p class="mb-0"><?= nl2br(sanitize($message['message'])) ?></p>
    </div>
    <div class="mt-3">
        <a href="mailto:<?= sanitize($message['email']) ?>?subject=Re: <?= urlencode($message['subject'] ?: 'Your Message') ?>"
           class="btn btn-warning mr-2"><i class="fa fa-reply"></i> Reply via Email</a>
        <a href="messages.php?action=delete&id=<?= $message['id'] ?>" class="btn btn-outline-danger"
           onclick="return confirm('Delete this message?')"><i class="fa fa-trash"></i> Delete</a>
    </div>
</div>

<?php else: ?>
<div class="table-card p-3">
    <div class="table-responsive">
        <table class="table table-hover table-sm">
            <thead class="thead-dark">
                <tr><th>#</th><th>Name</th><th>Email</th><th>Subject</th><th>Date</th><th>Status</th><th>Actions</th></tr>
            </thead>
            <tbody>
                <?php foreach ($messages as $msg): ?>
                <tr class="<?= $msg['is_read'] ? '' : 'table-warning font-weight-bold' ?>">
                    <td><?= $msg['id'] ?></td>
                    <td><?= sanitize($msg['name']) ?></td>
                    <td><?= sanitize($msg['email']) ?></td>
                    <td><?= sanitize($msg['subject'] ?: '—') ?></td>
                    <td><?= date('d/m/Y', strtotime($msg['created_at'])) ?></td>
                    <td>
                        <?php if (!$msg['is_read']): ?>
                            <span class="badge badge-warning">New</span>
                        <?php else: ?>
                            <span class="badge badge-secondary">Read</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <a href="messages.php?id=<?= $msg['id'] ?>" class="btn btn-sm btn-outline-dark"><i class="fa fa-eye"></i></a>
                        <a href="messages.php?action=delete&id=<?= $msg['id'] ?>" class="btn btn-sm btn-danger"
                           onclick="return confirm('Delete this message?')"><i class="fa fa-trash"></i></a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<?php require_once 'footer.php'; ?>
