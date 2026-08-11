<?php
/**
 * Reusable Product Information Card
 * Expects $product array and optional $basePath ('' or '../').
 */
$bp      = $basePath ?? '';
$imgName = $product['image'] ?? 'placeholder.png';
$imgSrc  = $bp . 'assets/images/' . htmlspecialchars($imgName);
$imgFile = dirname(__DIR__) . '/assets/images/' . $imgName;
$hasImage = is_file($imgFile);
$stock    = (int)$product['stock'];
$stockClass = $stock > 50 ? 'text-success' : ($stock > 10 ? 'text-warning' : 'text-danger');
?>
<div class="glass-card product-card overflow-hidden">
    <div class="row g-0">
        <!-- Product Image -->
        <div class="col-md-4 product-image-wrap d-flex align-items-center justify-content-center p-4">
            <?php if ($hasImage): ?>
                <img src="<?= $imgSrc ?>"
                     alt="<?= htmlspecialchars($product['product_name']) ?>"
                     class="product-img img-fluid rounded">
            <?php else: ?>
                <div class="product-placeholder rounded d-flex flex-column align-items-center justify-content-center">
                    <i class="bi bi-box-seam" style="font-size:3rem"></i>
                    <span class="small mt-2">No Image</span>
                </div>
            <?php endif; ?>
        </div>

        <!-- Product Details -->
        <div class="col-md-8">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <h4 class="fw-bold mb-0"><?= htmlspecialchars($product['product_name']) ?></h4>
                    <span class="badge <?= $stock > 0 ? 'bg-success' : 'bg-danger' ?> stock-badge">
                        <i class="bi bi-<?= $stock > 0 ? 'check-circle' : 'x-circle' ?> me-1"></i>
                        <?= $stock > 0 ? 'In Stock' : 'Out of Stock' ?>
                    </span>
                </div>

                <p class="text-muted mb-3">
                    <i class="bi bi-upc me-1"></i>
                    <code class="fs-6"><?= htmlspecialchars($product['barcode']) ?></code>
                </p>

                <div class="row g-3 mb-3">
                    <div class="col-6">
                        <div class="detail-item">
                            <span class="detail-label">Category</span>
                            <span class="detail-value">
                                <i class="bi bi-tag me-1 text-primary"></i>
                                <?= htmlspecialchars($product['category']) ?>
                            </span>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="detail-item">
                            <span class="detail-label">Brand</span>
                            <span class="detail-value">
                                <i class="bi bi-award me-1 text-primary"></i>
                                <?= htmlspecialchars($product['brand']) ?>
                            </span>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="detail-item">
                            <span class="detail-label">Price</span>
                            <span class="detail-value price-value">
                                ₹<?= number_format((float)$product['price'], 2) ?>
                            </span>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="detail-item">
                            <span class="detail-label">Stock Quantity</span>
                            <span class="detail-value">
                                <span class="<?= $stockClass ?> fw-semibold"><?= $stock ?> units</span>
                            </span>
                        </div>
                    </div>
                </div>

                <?php if (!empty($product['description'])): ?>
                    <div class="detail-item">
                        <span class="detail-label">Description</span>
                        <p class="mb-0 text-secondary small"><?= htmlspecialchars($product['description']) ?></p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
