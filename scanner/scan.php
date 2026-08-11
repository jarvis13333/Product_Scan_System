<?php
/**
 * Barcode Scanner Page
 * Product Scan System — Quagga2 live scanner
 */

require_once __DIR__ . '/../config/database.php';

$pageTitle = 'Scan Product – Product Scan System';
$basePath  = '../';
$skipFooterScript = true;
$conn      = getConnection();

$error   = '';
$product = null;
$scanned = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['barcode'])) {
    $barcode = trim($_POST['barcode']);
    $scanned = $barcode;

    if ($barcode === '') {
        $error = 'Please enter or scan a barcode number.';
    } else {
        $product = getProductByBarcode($conn, $barcode);

        if ($product) {
            saveScanHistory($conn, $barcode);
        } else {
            $error = 'Product not found for barcode: ' . htmlspecialchars($barcode)
                   . '. Please check the number and try again.';
        }
    }
}

include __DIR__ . '/../includes/header.php';
?>

<div class="container py-5">

    <div class="text-center mb-4">
        <h2 class="fw-bold text-white mb-1">
            <i class="bi bi-camera me-2"></i>Barcode Scanner
        </h2>
        <p class="text-white-50 mb-1">Quagga2 realtime · barcode only</p>
        <p class="small text-white-50 mb-0" id="scanEngineLabel">Engine: Quagga2 barcode</p>
    </div>

    <div class="row justify-content-center g-4">

        <div class="col-lg-6">
            <div class="glass-card p-4">
                <h5 class="fw-semibold mb-3">
                    <i class="bi bi-webcam me-2 text-primary"></i>Live Camera
                </h5>

                <div id="qrReader" class="scan-viewport-full mb-2">
                    <div class="scanner-placeholder text-center text-white-50 p-5">
                        <i class="bi bi-camera-video" style="font-size:2.5rem"></i>
                        <p class="mb-0 mt-2 small">Click Start to open camera</p>
                    </div>
                </div>

                <p id="scanHint" class="live-scan-hint mb-3">Click Start…</p>

                <div id="scannerStatus" class="text-center mb-3 d-none">
                    <div class="spinner-border text-primary spinner-border-sm me-2" role="status"></div>
                    <span class="text-muted">Initializing camera…</span>
                </div>

                <div id="scannedDisplay" class="alert alert-success d-none mb-3" role="status">
                    <div class="d-flex flex-wrap gap-3">
                        <div>
                            <span class="small text-muted d-block">Code</span>
                            <strong id="resCode">—</strong>
                        </div>
                        <div>
                            <span class="small text-muted d-block">Type</span>
                            <strong id="resType">—</strong>
                        </div>
                    </div>
                    <textarea id="scanText" class="form-control form-control-sm mt-2" rows="1" readonly></textarea>
                </div>

                <div id="cameraError" class="alert alert-warning d-none mb-3" role="alert">
                    <i class="bi bi-exclamation-triangle me-2"></i>
                    <span id="cameraErrorMsg">Camera permission denied or unavailable.</span>
                </div>

                <div class="d-flex flex-wrap gap-2 mb-3">
                    <button type="button" id="startCamBtn" class="btn btn-primary">
                        <i class="bi bi-play-fill me-1"></i>Start
                    </button>
                    <button type="button" id="stopCamBtn" class="btn btn-outline-secondary d-none">
                        <i class="bi bi-stop-fill me-1"></i>Stop
                    </button>
                    <button type="button" id="switchCamBtn" class="btn btn-outline-primary d-none">
                        <i class="bi bi-arrow-repeat me-1"></i>Switch Cam
                    </button>
                    <label class="btn btn-outline-primary mb-0" for="scanImageInput">
                        <i class="bi bi-image me-1"></i>Upload
                    </label>
                    <input type="file" id="scanImageInput" accept="image/*" capture="environment" class="d-none">
                </div>

                <div class="brightness-wrap mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <label class="form-label small text-muted mb-0" for="brightnessSlider">
                            <i class="bi bi-brightness-high me-1"></i>Scan brightness (auto-dim enabled)
                        </label>
                        <span class="small text-muted" id="brightnessLabel">40%</span>
                    </div>
                    <input type="range" class="form-range" id="brightnessSlider"
                           min="0" max="100" value="40" title="Lower if phone screen is too bright">
                </div>

                <div class="hid-wrap mb-3">
                    <label class="form-label small text-muted mb-1" for="hidInput">
                        <i class="bi bi-upc-scan me-1"></i>USB Barcode Gun (optional)
                    </label>
                    <input type="text"
                           id="hidInput"
                           class="form-control"
                           placeholder="Focus here and scan with USB gun…"
                           autocomplete="off"
                           inputmode="none">
                </div>

                <div class="scan-tips small text-muted">
                    <strong class="text-secondary">Tips:</strong>
                    <ul class="mb-0 ps-3">
                        <li>Phone screen too bright? Drag the brightness slider down</li>
                        <li>Lower phone screen brightness / tilt to reduce glare</li>
                        <li>Printed barcodes scan more reliably than phone screens</li>
                        <li>Use <strong>Switch Cam</strong> if the wrong webcam opens</li>
                    </ul>
                </div>
            </div>

            <div class="glass-card p-4 mt-4">
                <h5 class="fw-semibold mb-3">
                    <i class="bi bi-keyboard me-2 text-primary"></i>Or Enter Manually
                </h5>
                <form method="POST" action="scan.php" id="scanManualForm" novalidate>
                    <div class="input-group">
                        <input type="text"
                               class="form-control"
                               name="barcode"
                               id="scanBarcodeInput"
                               placeholder="Enter barcode…"
                               value="<?= htmlspecialchars($scanned) ?>"
                               autocomplete="off"
                               required>
                        <button class="btn btn-primary" type="submit">
                            <i class="bi bi-search me-1"></i>Lookup
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <div class="col-lg-6">
            <?php if ($error !== ''): ?>
                <div class="alert alert-danger" role="alert">
                    <i class="bi bi-exclamation-circle me-2"></i><?= $error ?>
                </div>
            <?php endif; ?>

            <?php if ($product): ?>
                <?php include __DIR__ . '/../includes/product_card.php'; ?>
                <div class="text-center mt-3">
                    <a href="scan.php" class="btn btn-outline-light btn-sm">
                        <i class="bi bi-arrow-repeat me-1"></i>Scan Another
                    </a>
                </div>
            <?php elseif ($error === ''): ?>
                <div class="glass-card p-5 text-center text-muted h-100 d-flex flex-column align-items-center justify-content-center">
                    <i class="bi bi-box-seam" style="font-size:3.5rem"></i>
                    <h5 class="mt-3">Product Info</h5>
                    <p class="mb-0 small">Scan or enter a barcode to see product details here.</p>
                </div>
            <?php endif; ?>
        </div>

    </div>

</div>

<form method="POST" action="scan.php" id="autoSubmitForm" class="d-none">
    <input type="hidden" name="barcode" id="autoBarcode">
</form>

<!-- Quagga2 + app script -->
<script src="https://cdn.jsdelivr.net/npm/@ericblade/quagga2@1.8.4/dist/quagga.min.js"></script>
<script src="<?= htmlspecialchars(isset($basePath) ? $basePath : '../') ?>assets/js/script.js?v=22"></script>

<script>
(function () {
    if (typeof ProductScan === 'undefined' || !ProductScan.initScanner) {
        console.error('ProductScan failed to load');
        return;
    }
    if (typeof Quagga === 'undefined') {
        console.error('Quagga2 failed to load');
        return;
    }

    ProductScan.initScanner({
        readerId: 'qrReader',
        btnStart: 'startCamBtn',
        btnStop: 'stopCamBtn',
        btnSwitch: 'switchCamBtn',
        statusId: 'scannerStatus',
        displayId: 'scannedDisplay',
        valueId: 'resCode',
        typeId: 'resType',
        scanTextId: 'scanText',
        errorId: 'cameraError',
        errorMsgId: 'cameraErrorMsg',
        formId: 'autoSubmitForm',
        barcodeInputId: 'autoBarcode',
        fileInputId: 'scanImageInput',
        engineId: 'scanEngineLabel',
        liveHintId: 'scanHint',
        hidInputId: 'hidInput',
        brightnessId: 'brightnessSlider',
        brightnessLabelId: 'brightnessLabel',
        autoStart: false
    });
})();
</script>

<?php
$conn->close();
include __DIR__ . '/../includes/footer.php';
?>
