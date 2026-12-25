<?php
require_once __DIR__ . '/../config.php';
require_admin();
$pdo = db();
$error = '';
$success = '';
$editId = (int) ($_GET['edit_id'] ?? 0);
$editing = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'save') {
        $id = (int) ($_POST['category_id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $desc = trim($_POST['description'] ?? '');
        if ($name === '')
            $error = 'Category name is required.';
        else {
            try {
                if ($id) {
                    $q = $pdo->prepare('UPDATE categories SET name=?,description=? WHERE id=?');
                    $q->execute([$name, $desc ?: null, $id]);
                } else {
                    $q = $pdo->prepare('INSERT INTO categories(name,description) VALUES(?,?)');
                    $q->execute([$name, $desc ?: null]);
                }
                header('Location: categories.php?saved=1');
                exit;
            } catch (PDOException $ex) {
                $error = $ex->getCode() === '23000' ? 'This category already exists.' : 'Could not save category.';
            }
        }
    } elseif ($action === 'delete') {
        try {
            $q = $pdo->prepare('DELETE FROM categories WHERE id=?');
            $q->execute([(int) $_POST['category_id']]);
            header('Location: categories.php?deleted=1');
            exit;
        } catch (PDOException $ex) {
            $error = 'This category is assigned to posts. Move or delete those posts before deleting it.';
        }
    }
}
if (isset($_GET['saved']))
    $success = 'Category saved successfully.';
if (isset($_GET['deleted']))
    $success = 'Category deleted successfully.';
if ($editId) {
    $q = $pdo->prepare('SELECT * FROM categories WHERE id=?');
    $q->execute([$editId]);
    $editing = $q->fetch();
    if (!$editing)
        $error = 'Category not found.';
}
$rows = $pdo->query('SELECT c.*,COUNT(p.id) post_count FROM categories c LEFT JOIN posts p ON p.category_id=c.id GROUP BY c.id ORDER BY c.created_at DESC')->fetchAll();
$activePage = 'categories';
$pageHeading = 'Categories Management';
require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/sidebar.php'; ?>
<?php if ($error): ?>
    <div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?><?php if ($success): ?>
    <div class="alert alert-success"><?= e($success) ?></div><?php endif; ?>
<div class="card mb-4">
    <div class="card-header"><strong><?= $editing ? 'Edit Category' : 'Add New Category' ?></strong></div>
    <div class="card-body">
        <form method="post"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden"
                name="action" value="save"><input type="hidden" name="category_id"
                value="<?= (int) ($editing['id'] ?? 0) ?>">
            <div class="row g-3">
                <div class="col-md-5"><label class="form-label">Category Name *</label><input class="form-control"
                        name="name" maxlength="100" required value="<?= e($editing['name'] ?? '') ?>"></div>
                <div class="col-md-5"><label class="form-label">Description</label><input class="form-control"
                        name="description" maxlength="255" value="<?= e($editing['description'] ?? '') ?>"></div>
                <div class="col-md-2 d-flex align-items-end"><button
                        class="btn btn-primary w-100"><?= $editing ? 'Update' : 'Add Category' ?></button></div>
            </div>
        </form><?php if ($editing): ?><a href="categories.php" class="small d-inline-block mt-3">Cancel
                editing</a><?php endif; ?>
    </div>
</div>
<div class="card">
    <div class="card-header"><strong>All Categories</strong></div>
    <div class="card-body table-responsive">
        <table class="table table-striped table-hover mb-0">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Description</th>
                    <th>Posts</th>
                    <th>Created</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody><?php foreach ($rows as $c): ?>
                    <tr>
                        <td><?= $c['id'] ?></td>
                        <td><?= e($c['name']) ?></td>
                        <td><?= e($c['description']) ?></td>
                        <td><?= $c['post_count'] ?></td>
                        <td><?= e(date('M j, Y', strtotime($c['created_at']))) ?></td>
                        <td class="text-nowrap"><a class="btn btn-sm btn-outline-primary"
                                href="categories.php?edit_id=<?= $c['id'] ?>">Edit</a>
                            <form method="post" class="d-inline" onsubmit="return confirm('Delete this category?')"><input
                                    type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden"
                                    name="action" value="delete"><input type="hidden" name="category_id"
                                    value="<?= $c['id'] ?>"><button class="btn btn-sm btn-outline-danger"
                                    <?= $c['post_count'] ? 'disabled title="Category is in use"' : '' ?>>Delete</button></form>
                        </td>
                    </tr><?php endforeach; ?><?php if (!$rows): ?>
                    <tr>
                        <td colspan="6" class="text-center">No categories found.</td>
                    </tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div><?php require __DIR__ . '/includes/footer.php'; ?>