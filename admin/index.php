<?php require_once __DIR__ . '/../config.php';
require_admin();
$pdo = db();
$counts = ['posts' => (int) $pdo->query('SELECT COUNT(*) FROM posts')->fetchColumn(), 'categories' => (int) $pdo->query('SELECT COUNT(*) FROM categories')->fetchColumn(), 'published' => (int) $pdo->query("SELECT COUNT(*) FROM posts WHERE status='published'")->fetchColumn(), 'comments' => (int) $pdo->query('SELECT COUNT(*) FROM comments')->fetchColumn(), 'pending' => (int) $pdo->query("SELECT COUNT(*) FROM comments WHERE status='pending'")->fetchColumn()];
$recent = $pdo->query('SELECT p.id,p.title,p.status,p.created_at,c.name category_name FROM posts p LEFT JOIN categories c ON c.id=p.category_id ORDER BY p.created_at DESC LIMIT 6')->fetchAll();
$activePage = 'dashboard';
$pageHeading = 'Dashboard Overview';
require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/sidebar.php'; ?>
<div class="row g-3 mb-4">
    <?php foreach ([['All Posts', $counts['posts'], 'bi-file-text'], ['Categories', $counts['categories'], 'bi-tags'], ['Published Posts', $counts['published'], 'bi-check-circle'], ['Comments', $counts['comments'], 'bi-chat-dots']] as $x): ?>
        <div class="col-sm-6 col-xl-3">
            <div class="card h-100">
                <div class="card-body d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted small"><?= e($x[0]) ?></div>
                        <div class="admin-stat"><?= $x[1] ?></div>
                    </div><i class="bi <?= $x[2] ?> admin-stat-icon"></i>
                </div>
            </div>
        </div><?php endforeach; ?>
</div><?php if ($counts['pending']): ?>
    <div class="alert alert-warning">You have <?= $counts['pending'] ?> comment(s) waiting for moderation. <a
            href="comments.php">Review comments</a>.</div><?php endif; ?>
<div class="card">
    <div class="card-header d-flex justify-content-between"><strong>Recent Posts</strong><a
            class="btn btn-primary btn-sm" href="posts.php">Manage Posts</a></div>
    <div class="table-responsive">
        <table class="table table-striped mb-0">
            <thead>
                <tr>
                    <th>Title</th>
                    <th>Category</th>
                    <th>Status</th>
                    <th>Created</th>
                </tr>
            </thead>
            <tbody><?php foreach ($recent as $p): ?>
                    <tr>
                        <td><?= e($p['title']) ?></td>
                        <td><?= e($p['category_name'] ?? '—') ?></td>
                        <td><span
                                class="badge text-bg-<?= $p['status'] === 'published' ? 'success' : 'secondary' ?>"><?= e($p['status']) ?></span>
                        </td>
                        <td><?= e(date('M j, Y', strtotime($p['created_at']))) ?></td>
                    </tr><?php endforeach; ?><?php if (!$recent): ?>
                    <tr>
                        <td colspan="4" class="text-center py-4">No posts yet.</td>
                    </tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div><?php require __DIR__ . '/includes/footer.php'; ?>