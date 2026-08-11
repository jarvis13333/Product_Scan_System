<?php
/**
 * Home Dashboard
 * Product Scan System
 */

require_once __DIR__ . '/config/database.php';

$pageTitle = 'Home – Product Scan System';
$basePath  = '';

$conn = getConnection();

// Handle manual barcode search (POST from home form)
$error   = '';
$product = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['barcode'])) {
    $barcode = trim($_POST['barcode']);

    if ($barcode === '') {
        $error = 'Please enter a barcode number.';
    } else {
        $product = getProductByBarcode($conn, $barcode);

        if ($product) {
            saveScanHistory($conn, $barcode);
        } else {
            $error = 'Product not found for barcode: ' . htmlspecialchars($barcode);
        }
    }
}

// Recent scanned products (last 5)
$recentScans = getScanHistory($conn, 5);

include __DIR__ . '/includes/header.php';
?>

<div class="container py-5">

    <!-- ===== Hero Section ===== -->
    <div class="hero-section text-center mb-5">
        <div class="hero-icon mx-auto mb-3">
            <i class="bi bi-upc-scan"></i>
        </div>
        <h1 class="display-5 fw-bold text-white mb-2">PRODUCT SCAN</h1>
        <p class="lead text-white-50 mb-4">
            Insert coin · scan barcode · get product data
        </p>
        <a href="scanner/scan.php" class="btn btn-scan btn-lg px-5">
            <i class="bi bi-camera me-2"></i>START SCAN
        </a>
    </div>

    <!-- ===== Manual Search Card ===== -->
    <div class="row justify-content-center mb-5">
        <div class="col-lg-7 col-md-9">
            <div class="glass-card p-4">
                <h5 class="fw-semibold mb-3">
                    <i class="bi bi-search me-2 text-primary"></i>Manual Barcode Search
                </h5>
                <form method="POST" action="index.php" id="manualSearchForm" novalidate>
                    <div class="input-group input-group-lg">
                        <input type="text"
                               class="form-control"
                               name="barcode"
                               id="barcodeInput"
                               placeholder="Enter barcode number…"
                               value="<?= isset($_POST['barcode']) ? htmlspecialchars($_POST['barcode']) : '' ?>"
                               autocomplete="off"
                               required>
                        <button class="btn btn-primary px-4" type="submit">
                            <i class="bi bi-search me-1"></i>Search
                        </button>
                    </div>
                    <div class="form-text mt-2">
                        Try a sample barcode:
                        <button type="button" class="btn btn-link btn-sm p-0 sample-barcode" data-barcode="8901030865482">8901030865482</button>,
                        <button type="button" class="btn btn-link btn-sm p-0 sample-barcode" data-barcode="8901491101837">8901491101837</button>
                    </div>
                </form>

                <!-- Error Alert -->
                <?php if ($error !== ''): ?>
                    <div class="alert alert-danger alert-dismissible fade show mt-3 mb-0" role="alert">
                        <i class="bi bi-exclamation-circle me-2"></i><?= $error ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- ===== Product Result ===== -->
    <?php if ($product): ?>
        <div class="row justify-content-center mb-5" id="productResult">
            <div class="col-lg-8">
                <?php include __DIR__ . '/includes/product_card.php'; ?>
            </div>
        </div>
    <?php endif; ?>

    <!-- ===== Recent Scanned Products ===== -->
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="glass-card p-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="fw-semibold mb-0">
                        <i class="bi bi-clock-history me-2 text-primary"></i>Recent Scanned Products
                    </h5>
                    <?php if (!empty($recentScans)): ?>
                        <a href="history.php" class="btn btn-sm btn-outline-primary">View All</a>
                    <?php endif; ?>
                </div>

                <?php if (empty($recentScans)): ?>
                    <div class="text-center text-muted py-4">
                        <i class="bi bi-inbox" style="font-size:2.5rem"></i>
                        <p class="mt-2 mb-0">No scans yet. Scan a product to get started!</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Barcode</th>
                                    <th>Product Name</th>
                                    <th>Scanned At</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recentScans as $scan): ?>
                                    <tr>
                                        <td>
                                            <code><?= htmlspecialchars($scan['barcode']) ?></code>
                                        </td>
                                        <td><?= htmlspecialchars($scan['product_name'] ?? 'Unknown') ?></td>
                                        <td class="text-muted small">
                                            <?= date('d M Y, h:i A', strtotime($scan['scanned_at'])) ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

</div>

<?php
$conn->close();
include __DIR__ . '/includes/footer.php';
?>
