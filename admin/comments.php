<?php
require_once __DIR__ . '/../config.php';
require_admin();
$pdo = db();
$error = '';
$success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    $id = (int) ($_POST['comment_id'] ?? 0);
    if ($action === 'status' && in_array($_POST['status'] ?? '', ['approved', 'pending', 'rejected'], true)) {
        $q = $pdo->prepare('UPDATE comments SET status=? WHERE id=?');
        $q->execute([$_POST['status'], $id]);
        $success = 'Comment status updated.';
    } elseif ($action === 'delete') {
        $q = $pdo->prepare('DELETE FROM comments WHERE id=?');
        $q->execute([$id]);
        $success = 'Comment deleted.';
    }
}
$filter = $_GET['status'] ?? 'all';
$allowed = ['all', 'pending', 'approved', 'rejected'];
if (!in_array($filter, $allowed, true))
    $filter = 'all';
$sql = 'SELECT cm.*,p.title post_title FROM comments cm JOIN posts p ON p.id=cm.post_id';
$args = [];
if ($filter !== 'all') {
    $sql .= ' WHERE cm.status=?';
    $args[] = $filter;
}
$sql .= ' ORDER BY cm.created_at DESC';
$q = $pdo->prepare($sql);
$q->execute($args);
$comments = $q->fetchAll();
$activePage = 'comments';
$pageHeading = 'Comments Management';
require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/sidebar.php'; ?>
<?php if ($error): ?>
    <div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?><?php if ($success): ?>
    <div class="alert alert-success"><?= e($success) ?></div><?php endif; ?>
<div class="card">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2"><strong>All
            Comments</strong>
        <div class="btn-group btn-group-sm"><?php foreach ($allowed as $s): ?><a
                    class="btn btn-<?= $filter === $s ? 'primary' : 'outline-primary' ?>"
                    href="comments.php?status=<?= $s ?>"><?= ucfirst($s) ?></a><?php endforeach; ?></div>
    </div>
    <div class="card-body table-responsive">
        <table class="table table-striped table-hover mb-0">
            <thead>
                <tr>
                    <th>Author</th>
                    <th>Comment</th>
                    <th>Post</th>
                    <th>Date</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody><?php foreach ($comments as $c): ?>
                    <tr>
                        <td><?= e($c['name']) ?>
                            <div class="small text-muted"><?= e($c['email']) ?></div>
                        </td>
                        <td style="min-width:220px;max-width:360px"><?= nl2br(e($c['content'])) ?></td>
                        <td><?= e($c['post_title']) ?></td>
                        <td><?= e(date('M j, Y', strtotime($c['created_at']))) ?></td>
                        <td><span
                                class="badge text-bg-<?= $c['status'] === 'approved' ? 'success' : ($c['status'] === 'rejected' ? 'danger' : 'warning') ?>"><?= e($c['status']) ?></span>
                        </td>
                        <td class="text-nowrap">
                            <form method="post" class="d-inline-flex gap-1"><input type="hidden" name="csrf"
                                    value="<?= e(csrf_token()) ?>"><input type="hidden" name="comment_id"
                                    value="<?= $c['id'] ?>"><input type="hidden" name="action" value="status"><select
                                    name="status" class="form-select form-select-sm">
                                    <option value="approved" <?= $c['status'] === 'approved' ? 'selected' : '' ?>>Approve</option>
                                    <option value="pending" <?= $c['status'] === 'pending' ? 'selected' : '' ?>>Pending</option>
                                    <option value="rejected" <?= $c['status'] === 'rejected' ? 'selected' : '' ?>>Reject</option>
                                </select><button class="btn btn-sm btn-outline-primary">Save</button></form>
                            <form method="post" class="d-inline" onsubmit="return confirm('Delete this comment?')"><input
                                    type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden"
                                    name="comment_id" value="<?= $c['id'] ?>"><input type="hidden" name="action"
                                    value="delete"><button class="btn btn-sm btn-outline-danger">Delete</button></form>
                        </td>
                    </tr><?php endforeach; ?><?php if (!$comments): ?>
                    <tr>
                        <td colspan="6" class="text-center text-muted py-4">No comments in this filter.</td>
                    </tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div><?php require __DIR__ . '/includes/footer.php'; ?>