<?php $activePage = $activePage ?? '';
$pageHeading = $pageHeading ?? 'Dashboard Overview'; ?><!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageHeading) ?> | Discover Egypt Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="admin.css">
</head>

<body class="admin-layout">
    <nav class="navbar navbar-dark bg-dark admin-navbar">
        <div class="container-fluid"><a class="navbar-brand" href="index.php"><i class="bi bi-speedometer2"></i> Admin
                Dashboard</a>
            <div class="d-flex align-items-center text-white gap-3"><span class="small"><i
                        class="bi bi-person-circle"></i> <?= e($_SESSION['admin_name'] ?? 'Admin User') ?></span><a
                    href="logout.php" class="btn btn-outline-light btn-sm"><i class="bi bi-box-arrow-right"></i>
                    Logout</a></div>
        </div>
    </nav>
    <div class="container-fluid">
        <div class="row">