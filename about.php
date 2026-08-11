<?php
/**
 * About Page
 * Product Scan System
 */

$pageTitle = 'About – Product Scan System';
$basePath  = '';

include __DIR__ . '/includes/header.php';
?>

<div class="container py-5">

    <div class="row justify-content-center">
        <div class="col-lg-8">

            <div class="text-center mb-5">
                <div class="hero-icon mx-auto mb-3">
                    <i class="bi bi-info-circle"></i>
                </div>
                <h2 class="fw-bold text-white">About This Project</h2>
                <p class="text-white-50">A simple barcode-based product lookup system</p>
            </div>

            <div class="glass-card p-4 mb-4">
                <h5 class="fw-semibold mb-3">
                    <i class="bi bi-lightbulb me-2 text-primary"></i>Overview
                </h5>
                <p class="text-secondary mb-0">
                    The <strong>Product Scan System</strong> is a college assignment project that allows
                    users to scan product barcodes using a webcam, or manually enter a
                    barcode number, to retrieve detailed product information stored in a MySQL database.
                    Every successful lookup is saved to a scan history for later review.
                </p>
            </div>

            <div class="glass-card p-4 mb-4">
                <h5 class="fw-semibold mb-3">
                    <i class="bi bi-stack me-2 text-primary"></i>Technology Stack
                </h5>
                <div class="row g-3">
                    <div class="col-6 col-md-4">
                        <div class="tech-badge">
                            <i class="bi bi-filetype-php"></i>
                            <span>PHP 8+</span>
                        </div>
                    </div>
                    <div class="col-6 col-md-4">
                        <div class="tech-badge">
                            <i class="bi bi-database"></i>
                            <span>MySQL</span>
                        </div>
                    </div>
                    <div class="col-6 col-md-4">
                        <div class="tech-badge">
                            <i class="bi bi-bootstrap"></i>
                            <span>Bootstrap 5</span>
                        </div>
                    </div>
                    <div class="col-6 col-md-4">
                        <div class="tech-badge">
                            <i class="bi bi-filetype-html"></i>
                            <span>HTML5</span>
                        </div>
                    </div>
                    <div class="col-6 col-md-4">
                        <div class="tech-badge">
                            <i class="bi bi-filetype-css"></i>
                            <span>CSS3</span>
                        </div>
                    </div>
                    <div class="col-6 col-md-4">
                        <div class="tech-badge">
                            <i class="bi bi-filetype-js"></i>
                            <span>JavaScript</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="glass-card p-4 mb-4">
                <h5 class="fw-semibold mb-3">
                    <i class="bi bi-list-check me-2 text-primary"></i>Features
                </h5>
                <ul class="feature-list list-unstyled mb-0">
                    <li><i class="bi bi-check2-circle text-success me-2"></i>Webcam barcode scanning (Quagga2)</li>
                    <li><i class="bi bi-check2-circle text-success me-2"></i>Manual barcode search with validation</li>
                    <li><i class="bi bi-check2-circle text-success me-2"></i>Product details display (image, price, stock, etc.)</li>
                    <li><i class="bi bi-check2-circle text-success me-2"></i>Scan history with delete &amp; clear-all</li>
                    <li><i class="bi bi-check2-circle text-success me-2"></i>Responsive pixel-art UI</li>
                    <li><i class="bi bi-check2-circle text-success me-2"></i>Friendly error handling</li>
                </ul>
            </div>

            <div class="glass-card p-4">
                <h5 class="fw-semibold mb-3">
                    <i class="bi bi-upc me-2 text-primary"></i>Sample Barcodes
                </h5>
                <p class="text-secondary small mb-3">Use these barcodes to test the system:</p>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Barcode</th>
                                <th>Product</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr><td><code>8901030865482</code></td><td>Nescafe Classic Coffee 200g</td></tr>
                            <tr><td><code>8901262020154</code></td><td>Maggi 2-Minute Noodles Masala</td></tr>
                            <tr><td><code>8901030699119</code></td><td>Lux Soft Touch Soap 100g</td></tr>
                            <tr><td><code>8906007280123</code></td><td>Amul Butter 500g</td></tr>
                            <tr><td><code>8901491101837</code></td><td>Lays Classic Salted Chips 52g</td></tr>
                            <tr><td><code>8901030722138</code></td><td>Dove Intense Repair Shampoo 340ml</td></tr>
                            <tr><td><code>8901262010018</code></td><td>KitKat 4 Finger Chocolate</td></tr>
                            <tr><td><code>8901030654800</code></td><td>Surf Excel Matic Front Load 2kg</td></tr>
                            <tr><td><code>8906006280065</code></td><td>Britannia Good Day Butter Cookies</td></tr>
                            <tr><td><code>8901030743218</code></td><td>Pepsi Soft Drink 750ml</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>

</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
