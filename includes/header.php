<?php
/**
 * Shared Header Include
 * Product Scan System
 *
 * Set $pageTitle and optionally $basePath before including.
 * $basePath should be '' for root pages or '../' for subfolder pages.
 */
if (!isset($pageTitle)) {
    $pageTitle = 'Product Scan System';
}
if (!isset($basePath)) {
    $basePath = '';
}

$currentPage = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Pixel-style Product Scan System – scan barcodes and retrieve product information.">
    <title><?= htmlspecialchars($pageTitle) ?></title>

    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <!-- Pixel fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Press+Start+2P&family=VT323&display=swap" rel="stylesheet">

    <!-- Custom Styles -->
    <link rel="stylesheet" href="<?= $basePath ?>assets/css/style.css?v=31">
</head>
<body>

<!-- ===== Navigation ===== -->
<nav class="navbar navbar-expand-lg sticky-top glass-nav">
    <div class="container">
        <a class="navbar-brand" href="<?= $basePath ?>index.php">
            <i class="bi bi-upc-scan me-2"></i>SCAN SYS
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse"
                data-bs-target="#mainNav" aria-controls="mainNav"
                aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav ms-auto">
                <li class="nav-item">
                    <a class="nav-link <?= $currentPage === 'index.php' ? 'active' : '' ?>"
                       href="<?= $basePath ?>index.php">Home</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $currentPage === 'scan.php' ? 'active' : '' ?>"
                       href="<?= $basePath ?>scanner/scan.php">Scan</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $currentPage === 'products.php' ? 'active' : '' ?>"
                       href="<?= $basePath ?>products.php">Products</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $currentPage === 'history.php' ? 'active' : '' ?>"
                       href="<?= $basePath ?>history.php">History</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $currentPage === 'about.php' ? 'active' : '' ?>"
                       href="<?= $basePath ?>about.php">About</a>
                </li>
            </ul>
        </div>
    </div>
</nav>

<!-- ===== Main Content Wrapper ===== -->
<main class="main-content">
