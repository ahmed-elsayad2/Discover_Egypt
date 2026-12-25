<nav class="col-md-3 col-lg-2 d-md-block bg-white sidebar border-end">
    <div class="position-sticky pt-3">
        <h6 class="sidebar-heading px-3 mt-3 mb-2 text-muted text-uppercase">Main Menu</h6>
        <ul class="nav flex-column mb-3">
            <li class="nav-item"><a class="nav-link <?= $activePage === 'dashboard' ? 'active' : '' ?>" href="index.php"><i
                        class="bi bi-house-door"></i> Dashboard</a></li>
        </ul>
        <h6 class="sidebar-heading px-3 mt-4 mb-2 text-muted text-uppercase">Content</h6>
        <ul class="nav flex-column mb-3">
            <li><a class="nav-link <?= $activePage === 'posts' ? 'active' : '' ?>" href="posts.php"><i
                        class="bi bi-file-text"></i> Posts</a></li>
            <li><a class="nav-link <?= $activePage === 'categories' ? 'active' : '' ?>" href="categories.php"><i
                        class="bi bi-tags"></i> Categories</a></li>
            <li><a class="nav-link <?= $activePage === 'comments' ? 'active' : '' ?>" href="comments.php"><i
                        class="bi bi-chat-dots"></i> Comments</a></li>
        </ul>
        <h6 class="sidebar-heading px-3 mt-4 mb-2 text-muted text-uppercase">Other</h6>
        <ul class="nav flex-column">
            <li><a class="nav-link" href="../index.php" target="_blank"><i class="bi bi-globe"></i> View Site</a></li>
        </ul>
    </div>
</nav>
<main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 admin-main">
    <div class="py-4">
        <div class="d-flex justify-content-between flex-wrap align-items-center pb-2 mb-3 border-bottom">
            <h1 class="h2 mb-0"><i class="bi bi-speedometer2"></i> <?= e($pageHeading) ?></h1>
        </div>