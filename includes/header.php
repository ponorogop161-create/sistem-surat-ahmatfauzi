
<?php
require_once __DIR__ . '/../config/database.php';
wajib_login();

$pageTitle = $pageTitle ?? 'Dashboard';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= e($pageTitle) ?> | SIPERSURAT</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <link href="<?= BASE_URL ?>assets/css/style.css" rel="stylesheet">
</head>

<body>

<?php include __DIR__ . '/sidebar.php'; ?>

<div class="main-wrapper">

    <header class="topbar">

        <div class="d-flex align-items-center gap-3">

            <button class="mobile-menu-btn"
                    type="button"
                    onclick="toggleSidebar()">
                <i class="bi bi-list"></i>
            </button>

            <div>
                <div class="fw-bold"><?= e($pageTitle) ?></div>
                <small class="text-secondary">
                    Sistem Administrasi Persuratan
                </small>
            </div>

        </div>

        <div class="d-flex align-items-center gap-3">

            <div class="text-end d-none d-sm-block">
                <div class="fw-semibold">
                    <?= e($_SESSION['nama']) ?>
                </div>

                <small class="text-secondary">
                    <?= ucfirst(e($_SESSION['role'])) ?>
                </small>
            </div>

            <div class="user-avatar">
                <?= strtoupper(substr($_SESSION['nama'], 0, 1)) ?>
            </div>

        </div>

    </header>

    <main class="page-content">
