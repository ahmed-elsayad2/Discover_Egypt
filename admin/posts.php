
<?php
require_once __DIR__ . '/../config.php';
require_admin();

$pdo = db();
$error = '';
$success = '';

$editId = (int) ($_GET['edit_id'] ?? 0);
$editing = null;

/* Upload image from the user's device */
function uploadPostImage($file)
{
    if (!$file || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new Exception('Image upload failed.');
    }

    if ($file['size'] > 5 * 1024 * 1024) {
        throw new Exception('Image size must not exceed 5MB.');
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);

    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/gif'  => 'gif',
        'image/webp' => 'webp'
    ];

    if (!isset($allowed[$mime])) {
        throw new Exception('Only JPG, PNG, GIF and WEBP images are allowed.');
    }

    $uploadDir = __DIR__ . '/../uploads/';

    if (!is_dir($uploadDir) &&
        !mkdir($uploadDir, 0755, true) &&
        !is_dir($uploadDir)) {
        throw new Exception('Could not create uploads folder.');
    }

    $fileName = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];

    if (!move_uploaded_file($file['tmp_name'], $uploadDir . $fileName)) {
        throw new Exception('Could not save the uploaded image.');
    }

    // Store the path relative to the project root
    return 'uploads/' . $fileName;
}

/* Correct image path inside the admin folder */
function adminPostImagePath($path)
{
    if (!$path) {
        return '';
    }

    if (str_starts_with($path, 'uploads/')) {
        return '../' . $path;
    }

    if (str_starts_with($path, '../uploads/')) {
        return $path;
    }

    return $path;
}

/* Delete only images stored inside our uploads folder */
function deletePostImage($path)
{
    if (!$path) {
        return;
    }

    $fileName = basename($path);
    $uploadDir = realpath(__DIR__ . '/../uploads');

    if (!$uploadDir || !$fileName) {
        return;
    }

    $filePath = realpath($uploadDir . DIRECTORY_SEPARATOR . $fileName);

    if ($filePath &&
        dirname($filePath) === $uploadDir &&
        is_file($filePath)) {
        unlink($filePath);
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $action = $_POST['action'] ?? '';

    if ($action === 'save') {
        $id = (int) ($_POST['post_id'] ?? 0);
        $title = trim($_POST['title'] ?? '');
        $content = trim($_POST['content'] ?? '');
        $location = trim($_POST['location'] ?? '');
        $cat = (int) ($_POST['category_id'] ?? 0);
        $status = $_POST['status'] ?? 'draft';

        try {
            if (
                !$title ||
                !$content ||
                !$location ||
                !$cat ||
                !in_array($status, ['published', 'draft'], true)
            ) {
                throw new Exception('Please complete all required fields.');
            }

            $q = $pdo->prepare('SELECT COUNT(*) FROM categories WHERE id=?');
            $q->execute([$cat]);

            if (!$q->fetchColumn()) {
                throw new Exception('Choose a valid category.');
            }

            $oldImage = null;

            if ($id) {
                $q = $pdo->prepare('SELECT image_url FROM posts WHERE id=?');
                $q->execute([$id]);
                $oldImage = $q->fetchColumn();

                if ($oldImage === false) {
                    throw new Exception('Post not found.');
                }
            }

            // Keep the old image if no new image was selected
            $newImage = uploadPostImage($_FILES['image'] ?? null);
            $image = $newImage ?: $oldImage;

            if ($id) {
                $q = $pdo->prepare(
                    'UPDATE posts
                     SET title=?, content=?, location=?, image_url=?,
                         category_id=?, status=?
                     WHERE id=?'
                );

                $q->execute([
                    $title,
                    $content,
                    $location,
                    $image,
                    $cat,
                    $status,
                    $id
                ]);

                if ($newImage && $oldImage) {
                    deletePostImage($oldImage);
                }

                header('Location: posts.php?updated=1');
                exit;
            } else {
                $q = $pdo->prepare(
                    'INSERT INTO posts
                     (title, content, location, image_url, category_id, status)
                     VALUES (?, ?, ?, ?, ?, ?)'
                );

                $q->execute([
                    $title,
                    $content,
                    $location,
                    $image,
                    $cat,
                    $status
                ]);

                header('Location: posts.php?created=1');
                exit;
            }

        } catch (Throwable $e) {
            $error = $e->getMessage();
        }

    } elseif ($action === 'delete') {
        $id = (int) ($_POST['post_id'] ?? 0);

        $q = $pdo->prepare('SELECT image_url FROM posts WHERE id=?');
        $q->execute([$id]);
        $image = $q->fetchColumn();

        $q = $pdo->prepare('DELETE FROM posts WHERE id=?');
        $q->execute([$id]);

        if ($image) {
            deletePostImage($image);
        }

        header('Location: posts.php?deleted=1');
        exit;
    }
}

if (isset($_GET['created'])) {
    $success = 'Post created successfully.';
}

if (isset($_GET['updated'])) {
    $success = 'Post updated successfully.';
}

if (isset($_GET['deleted'])) {
    $success = 'Post deleted successfully.';
}

$cats = $pdo->query(
    'SELECT id, name FROM categories ORDER BY name'
)->fetchAll();

if ($editId) {
    $q = $pdo->prepare('SELECT * FROM posts WHERE id=?');
    $q->execute([$editId]);
    $editing = $q->fetch();

    if (!$editing) {
        $error = 'Post not found.';
    }
}

$posts = $pdo->query(
    'SELECT p.*, c.name AS category_name
     FROM posts p
     LEFT JOIN categories c ON c.id=p.category_id
     ORDER BY p.created_at DESC'
)->fetchAll();

$activePage = 'posts';
$pageHeading = 'Posts Management';

require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/sidebar.php';
?>

<?php if ($error): ?>
    <div class="alert alert-danger"><?= e($error) ?></div>
<?php endif; ?>

<?php if ($success): ?>
    <div class="alert alert-success"><?= e($success) ?></div>
<?php endif; ?>

<div class="card mb-4">
    <div class="card-header">
        <strong><?= $editing ? 'Edit Post' : 'Add New Post' ?></strong>
    </div>

    <div class="card-body">

        <?php if (!$cats): ?>

            <div class="alert alert-warning">
                Add a category first:
                <a href="categories.php">Manage categories</a>
            </div>

        <?php else: ?>

            <form method="post" enctype="multipart/form-data">

                <input type="hidden" name="csrf"
                       value="<?= e(csrf_token()) ?>">

                <input type="hidden" name="action" value="save">

                <input type="hidden" name="post_id"
                       value="<?= (int) ($editing['id'] ?? 0) ?>">

                <div class="row g-3">

                    <div class="col-md-6">
                        <label class="form-label">Post Title *</label>
                        <input class="form-control"
                               name="title"
                               maxlength="180"
                               required
                               value="<?= e($editing['title'] ?? '') ?>">
                    </div>

                    <div class="col-md-3">
                        <label class="form-label">Location *</label>

                        <input class="form-control"
                               id="locationInput"
                               name="location"
                               maxlength="150"
                               required
                               placeholder="Example: Cairo Tower"
                               value="<?= e($editing['location'] ?? '') ?>">

                        <a id="openMapButton"
                           class="btn btn-outline-success btn-sm mt-2"
                           href="https://www.google.com/maps"
                           target="_blank"
                           rel="noopener">
                            <i class="bi bi-geo-alt"></i>
                            Choose on Google Maps
                        </a>

                        <small class="text-muted d-block mt-1">
                            Search for the place on Google Maps, then copy
                            its name or address into this field.
                        </small>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label">Category *</label>

                        <select class="form-select" name="category_id" required>
                            <option value="">Choose...</option>

                            <?php foreach ($cats as $c): ?>
                                <option value="<?= $c['id'] ?>"
                                    <?= ((int) ($editing['category_id'] ?? 0) === (int) $c['id']) ? 'selected' : '' ?>>
                                    <?= e($c['name']) ?>
                                </option>
                            <?php endforeach; ?>

                        </select>
                    </div>

                    <div class="col-12">
                        <label class="form-label">Upload Post Image</label>

                        <input class="form-control"
                               type="file"
                               name="image"
                               accept="image/jpeg,image/png,image/gif,image/webp">

                        <small class="text-muted">
                            JPG, PNG, GIF or WEBP — maximum size 5MB.
                        </small>

                        <?php if (!empty($editing['image_url'])): ?>
                            <div class="mt-3">
                                <p class="mb-2">Current image:</p>
                                <img
                                    src="<?= e(adminPostImagePath($editing['image_url'])) ?>"
                                    alt="Current post image"
                                    style="width:180px;height:120px;object-fit:cover;border-radius:8px;">
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="col-12">
                        <label class="form-label">Content *</label>

                        <textarea class="form-control"
                                  name="content"
                                  rows="5"
                                  required><?= e($editing['content'] ?? '') ?></textarea>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label">Status</label>

                        <select class="form-select" name="status">
                            <option value="published"
                                <?= ($editing['status'] ?? 'published') === 'published' ? 'selected' : '' ?>>
                                Published
                            </option>

                            <option value="draft"
                                <?= ($editing['status'] ?? '') === 'draft' ? 'selected' : '' ?>>
                                Draft
                            </option>
                        </select>
                    </div>

                    <div class="col-md-4 d-flex align-items-end gap-2">

                        <button class="btn btn-primary">
                            <?= $editing ? 'Save Changes' : 'Create Post' ?>
                        </button>

                        <?php if ($editing): ?>
                            <a class="btn btn-outline-secondary"
                               href="posts.php">
                                Cancel
                            </a>
                        <?php endif; ?>

                    </div>

                </div>
            </form>

        <?php endif; ?>

    </div>
</div>

<div class="card">
    <div class="card-header">
        <strong>All Posts</strong>
    </div>

    <div class="card-body table-responsive">

        <table class="table table-striped table-hover mb-0">

            <thead>
                <tr>
                    <th>ID</th>
                    <th>Image</th>
                    <th>Title</th>
                    <th>Category</th>
                    <th>Location</th>
                    <th>Status</th>
                    <th>Created</th>
                    <th>Actions</th>
                </tr>
            </thead>

            <tbody>

                <?php foreach ($posts as $p): ?>
                    <tr>
                        <td><?= $p['id'] ?></td>

                        <td>
                            <?php if ($p['image_url']): ?>
                                <img
                                    src="<?= e(adminPostImagePath($p['image_url'])) ?>"
                                    alt=""
                                    style="width:75px;height:55px;object-fit:cover;border-radius:6px;">
                            <?php else: ?>
                                —
                            <?php endif; ?>
                        </td>

                        <td><?= e($p['title']) ?></td>

                        <td><?= e($p['category_name'] ?? '—') ?></td>

                        <td>
                            <a href="https://www.google.com/maps/search/?api=1&query=<?= rawurlencode($p['location']) ?>"
                               target="_blank"
                               rel="noopener">
                                <?= e($p['location']) ?>
                            </a>
                        </td>

                        <td>
                            <span class="badge text-bg-<?= $p['status'] === 'published' ? 'success' : 'secondary' ?>">
                                <?= e($p['status']) ?>
                            </span>
                        </td>

                        <td>
                            <?= e(date('M j, Y', strtotime($p['created_at']))) ?>
                        </td>

                        <td class="text-nowrap">

                            <a class="btn btn-sm btn-outline-primary"
                               href="posts.php?edit_id=<?= $p['id'] ?>">
                                Edit
                            </a>

                            <form class="d-inline"
                                  method="post"
                                  onsubmit="return confirm('Delete this post and its comments?')">

                                <input type="hidden" name="csrf"
                                       value="<?= e(csrf_token()) ?>">

                                <input type="hidden" name="action"
                                       value="delete">

                                <input type="hidden" name="post_id"
                                       value="<?= $p['id'] ?>">

                                <button class="btn btn-sm btn-outline-danger">
                                    Delete
                                </button>
                            </form>

                        </td>
                    </tr>
                <?php endforeach; ?>

                <?php if (!$posts): ?>
                    <tr>
                        <td colspan="8" class="text-center">
                            No posts found.
                        </td>
                    </tr>
                <?php endif; ?>

            </tbody>
        </table>
    </div>
</div>

<script>
const locationInput = document.getElementById('locationInput');
const openMapButton = document.getElementById('openMapButton');

function updateMapLink() {
    const location = locationInput.value.trim();

    if (location) {
        openMapButton.href =
            'https://www.google.com/maps/search/?api=1&query=' +
            encodeURIComponent(location);
    } else {
        openMapButton.href = 'https://www.google.com/maps';
    }
}

locationInput.addEventListener('input', updateMapLink);
updateMapLink();
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>
