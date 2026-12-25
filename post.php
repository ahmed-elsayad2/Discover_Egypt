<?php

require_once __DIR__ . '/config.php';

$pdo = db();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

$stmt = $pdo->prepare(
    'SELECT p.*, c.name AS category_name
     FROM posts p
     JOIN categories c ON c.id = p.category_id
     WHERE p.id = ? AND p.status = "published"'
);

$stmt->execute([$id]);

$post = $stmt->fetch();

/* Post not found */
if (!$post) {
    http_response_code(404);

    $pageTitle = 'Page not found';

    require __DIR__ . '/includes/header.php';

    echo '
        <main class="container py-5">
            <h1>Destination not found</h1>
            <a href="index.php">Back home</a>
        </main>
    ';

    require __DIR__ . '/includes/footer.php';
    exit;
}


/* Image path */
$image = trim($post['image_url'] ?? '');

if (str_starts_with($image, '../uploads/')) {
    $image = substr($image, 3);
}

if ($image === '') {
    $image = 'https://images.unsplash.com/photo-1539650116574-75c0c6d73f6e?auto=format&fit=crop&w=1400&q=85';
}


/* Google Maps location */
$location = trim($post['location'] ?? '');

$mapUrl = 'https://www.google.com/maps/search/?api=1&query='
    . rawurlencode($location);


/* Comments */
$commentError = '';
$commentSuccess = '';

if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    isset($_POST['submit_comment'])
) {
    verify_csrf();

    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $content = trim($_POST['content'] ?? '');

    if (
        $name === '' ||
        mb_strlen($name) > 100 ||
        !filter_var($email, FILTER_VALIDATE_EMAIL) ||
        mb_strlen($email) > 190 ||
        $content === '' ||
        mb_strlen($content) > 3000
    ) {
        $commentError = 'Please enter a valid name, email address, and comment (up to 3000 characters).';

    } else {

        $q = $pdo->prepare(
            'INSERT INTO comments
             (post_id, name, email, content, status)
             VALUES (?, ?, ?, ?, "pending")'
        );

        $q->execute([
            $id,
            $name,
            $email,
            $content
        ]);

        $commentSuccess = 'Thanks! Your comment was sent and will appear after admin approval.';
    }
}


/* Get approved comments */
$q = $pdo->prepare(
    'SELECT name, content, created_at
     FROM comments
     WHERE post_id = ? AND status = "approved"
     ORDER BY created_at DESC'
);

$q->execute([$id]);

$comments = $q->fetchAll();

$pageTitle = $post['title'];

require __DIR__ . '/includes/header.php';

?>


<!-- DETAIL HERO -->
<section class="detail-hero" style="background-image: url('<?= e($image) ?>')">

    <div class="detail-overlay"></div>

    <div class="container detail-heading">

        <a href="index.php" class="back-link">
            <i class="bi bi-arrow-left"></i>
            All destinations
        </a>

        <span class="section-kicker">
            <?= e($post['category_name']) ?>
        </span>

        <h1>
            <?= e($post['title']) ?>
        </h1>


        <!-- CLICKABLE GOOGLE MAPS LOCATION -->
        <p class="detail-location">

            <a href="<?= e($mapUrl) ?>" target="_blank" rel="noopener" class="text-white text-decoration-none"
                title="Open location in Google Maps">

                <i class="bi bi-geo-alt-fill"></i>

                <?= e($location) ?>

                <i class="bi bi-box-arrow-up-right ms-1"></i>

            </a>

        </p>

    </div>

</section>


<!-- DETAIL CONTENT -->
<main class="container detail-content">

    <div class="row justify-content-center">

        <div class="col-lg-8">


            <!-- POST META -->
            <div class="detail-meta">

                <span>
                    <i class="bi bi-calendar3"></i>

                    <?= e(date(
                        'F j, Y',
                        strtotime($post['created_at'])
                    )) ?>
                </span>

                <span>
                    <i class="bi bi-bookmark"></i>

                    <?= e($post['category_name']) ?>
                </span>

            </div>


            <!-- POST CONTENT -->
            <div class="article-copy">

                <?= nl2br(e($post['content'])) ?>

            </div>


            <!-- GOOGLE MAPS BUTTON -->
            <a href="<?= e($mapUrl) ?>" target="_blank" rel="noopener" class="btn btn-outline-dark mt-4">

                <i class="bi bi-geo-alt"></i>

                View Location on Google Maps

                <i class="bi bi-box-arrow-up-right ms-1"></i>

            </a>


            <!-- BACK BUTTON -->
            <a class="btn btn-outline-dark mt-4" href="index.php">

                <i class="bi bi-arrow-left"></i>

                Back to Discover Egypt

            </a>


            <!-- COMMENTS SECTION -->
            <section class="mt-5 pt-4 border-top" id="comments">

                <h2 class="h3 mb-4">
                    Comments (<?= count($comments) ?>)
                </h2>


                <?php if ($commentError): ?>

                    <div class="alert alert-danger">
                        <?= e($commentError) ?>
                    </div>

                <?php endif; ?>


                <?php if ($commentSuccess): ?>

                    <div class="alert alert-success">
                        <?= e($commentSuccess) ?>
                    </div>

                <?php endif; ?>


                <!-- DISPLAY COMMENTS -->
                <?php foreach ($comments as $cm): ?>

                    <article class="border rounded p-3 mb-3">

                        <div class="d-flex justify-content-between gap-2">

                            <strong>
                                <?= e($cm['name']) ?>
                            </strong>

                            <small class="text-muted">

                                <?= e(date(
                                    'M j, Y',
                                    strtotime($cm['created_at'])
                                )) ?>

                            </small>

                        </div>

                        <p class="mb-0 mt-2">
                            <?= nl2br(e($cm['content'])) ?>
                        </p>

                    </article>

                <?php endforeach; ?>


                <?php if (!$comments): ?>

                    <p class="text-muted">
                        No comments yet. Be the first to share your thoughts.
                    </p>

                <?php endif; ?>


                <!-- ADD COMMENT FORM -->
                <div class="card mt-4">

                    <div class="card-body">

                        <h3 class="h5 mb-3">
                            Leave a Comment
                        </h3>

                        <form method="post">

                            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

                            <div class="row g-3">

                                <div class="col-md-6">

                                    <label class="form-label">
                                        Name
                                    </label>

                                    <input class="form-control" name="name" maxlength="100" required>

                                </div>


                                <div class="col-md-6">

                                    <label class="form-label">
                                        Email
                                    </label>

                                    <input class="form-control" type="email" name="email" maxlength="190" required>

                                </div>


                                <div class="col-12">

                                    <label class="form-label">
                                        Comment
                                    </label>

                                    <textarea class="form-control" name="content" rows="4" maxlength="3000"
                                        required></textarea>

                                </div>


                                <div class="col-12">

                                    <button class="btn btn-darkgreen" name="submit_comment" value="1">

                                        Submit Comment

                                    </button>

                                    <small class="text-muted ms-2">
                                        Comments appear after approval.
                                    </small>

                                </div>

                            </div>

                        </form>

                    </div>

                </div>

            </section>

        </div>

    </div>

</main>


<?php require __DIR__ . '/includes/footer.php'; ?>