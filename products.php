<?php
/**
 * Products Page – list, add, view barcode
 * Product Scan System
 */

require_once __DIR__ . '/config/database.php';

$pageTitle = 'Products – Product Scan System';
$basePath  = '';
$conn      = getConnection();

$message = '';
$msgType = '';
$form     = [
    'barcode'      => '',
    'product_name' => '',
    'category'     => '',
    'brand'        => '',
    'price'        => '',
    'stock'        => '',
    'description'  => '',
];

// Delete product
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    $id = (int)$_POST['delete_id'];
    if ($id > 0 && deleteProduct($conn, $id)) {
        $message = 'Product deleted successfully.';
        $msgType = 'success';
    } else {
        $message = 'Failed to delete product.';
        $msgType = 'danger';
    }
}

// Add product
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_product'])) {
    $form['barcode']      = trim($_POST['barcode'] ?? '');
    $form['product_name'] = trim($_POST['product_name'] ?? '');
    $form['category']     = trim($_POST['category'] ?? '');
    $form['brand']        = trim($_POST['brand'] ?? '');
    $form['price']        = trim($_POST['price'] ?? '');
    $form['stock']        = trim($_POST['stock'] ?? '');
    $form['description']  = trim($_POST['description'] ?? '');

    if ($form['barcode'] === '' || $form['product_name'] === '') {
        $message = 'Barcode and product name are required.';
        $msgType = 'danger';
    } elseif (barcodeExists($conn, $form['barcode'])) {
        $message = 'This barcode already exists. Please use a different barcode.';
        $msgType = 'warning';
    } else {
        $ok = addProduct($conn, [
            'barcode'      => $form['barcode'],
            'product_name' => $form['product_name'],
            'category'     => $form['category'] !== '' ? $form['category'] : 'General',
            'brand'        => $form['brand'] !== '' ? $form['brand'] : 'N/A',
            'price'        => (float)$form['price'],
            'stock'        => (int)$form['stock'],
            'description'  => $form['description'],
            'image'        => 'placeholder.png',
        ]);

        if ($ok) {
            $message = 'Product added successfully.';
            $msgType = 'success';
            $form = [
                'barcode' => '', 'product_name' => '', 'category' => '',
                'brand' => '', 'price' => '', 'stock' => '', 'description' => '',
            ];
        } else {
            $message = 'Failed to add product.';
            $msgType = 'danger';
        }
    }
}

$products = getAllProducts($conn, 200);

// Optional deep-link: products.php?view=ID
$viewId = isset($_GET['view']) ? (int)$_GET['view'] : 0;

include __DIR__ . '/includes/header.php';
?>

<div class="container py-5">

    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <div>
            <h2 class="fw-bold text-white mb-1">
                <i class="bi bi-box-seam me-2"></i>Products
            </h2>
            <p class="text-white-50 mb-0">Add products · view barcodes</p>
        </div>
        <a href="scanner/scan.php" class="btn btn-outline-light btn-sm">
            <i class="bi bi-camera me-1"></i>Go to Scan
        </a>
    </div>

    <?php if ($message !== ''): ?>
        <div class="alert alert-<?= $msgType ?> alert-dismissible fade show" role="alert">
            <i class="bi bi-<?= $msgType === 'success' ? 'check-circle' : 'exclamation-circle' ?> me-2"></i>
            <?= htmlspecialchars($message) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <div class="row g-4">

        <!-- Add Product Form -->
        <div class="col-lg-5">
            <div class="glass-card p-4">
                <h5 class="fw-semibold mb-3">
                    <i class="bi bi-plus-circle me-2 text-primary"></i>Add Product
                </h5>
                <form method="POST" action="products.php" id="addProductForm" novalidate>
                    <input type="hidden" name="add_product" value="1">

                    <div class="mb-3">
                        <label class="form-label" for="barcode">Barcode <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="barcode" id="barcode"
                               value="<?= htmlspecialchars($form['barcode']) ?>"
                               placeholder="e.g. 8901030865482" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="product_name">Product Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="product_name" id="product_name"
                               value="<?= htmlspecialchars($form['product_name']) ?>"
                               placeholder="Product name" required>
                    </div>

                    <div class="row g-2">
                        <div class="col-md-6 mb-3">
                            <label class="form-label" for="category">Category</label>
                            <input type="text" class="form-control" name="category" id="category"
                                   value="<?= htmlspecialchars($form['category']) ?>"
                                   placeholder="e.g. Beverages">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label" for="brand">Brand</label>
                            <input type="text" class="form-control" name="brand" id="brand"
                                   value="<?= htmlspecialchars($form['brand']) ?>"
                                   placeholder="e.g. Nescafe">
                        </div>
                    </div>

                    <div class="row g-2">
                        <div class="col-md-6 mb-3">
                            <label class="form-label" for="price">Price (₹)</label>
                            <input type="number" class="form-control" name="price" id="price"
                                   value="<?= htmlspecialchars($form['price']) ?>"
                                   min="0" step="0.01" placeholder="0.00">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label" for="stock">Stock</label>
                            <input type="number" class="form-control" name="stock" id="stock"
                                   value="<?= htmlspecialchars($form['stock']) ?>"
                                   min="0" step="1" placeholder="0">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="description">Description</label>
                        <textarea class="form-control" name="description" id="description"
                                  rows="3" placeholder="Short product description"><?= htmlspecialchars($form['description']) ?></textarea>
                    </div>

                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-check2-circle me-1"></i>Save Product
                    </button>
                </form>
            </div>
        </div>

        <!-- Product List -->
        <div class="col-lg-7">
            <div class="glass-card p-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="fw-semibold mb-0">
                        <i class="bi bi-list-ul me-2 text-primary"></i>Product Catalog
                    </h5>
                    <span class="badge bg-primary"><?= count($products) ?> items</span>
                </div>

                <?php if (empty($products)): ?>
                    <div class="text-center text-muted py-5">
                        <i class="bi bi-inbox" style="font-size:2.5rem"></i>
                        <p class="mt-2 mb-0">No products yet. Add one using the form.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Barcode</th>
                                    <th>Name</th>
                                    <th>Price</th>
                                    <th>Stock</th>
                                    <th class="text-center">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($products as $row): ?>
                                    <tr>
                                        <td><code><?= htmlspecialchars($row['barcode']) ?></code></td>
                                        <td>
                                            <div class="fw-semibold"><?= htmlspecialchars($row['product_name']) ?></div>
                                            <div class="small text-muted">
                                                <?= htmlspecialchars($row['brand']) ?> · <?= htmlspecialchars($row['category']) ?>
                                            </div>
                                        </td>
                                        <td>₹<?= number_format((float)$row['price'], 2) ?></td>
                                        <td><?= (int)$row['stock'] ?></td>
                                        <td class="text-center text-nowrap">
                                            <button type="button"
                                                    class="btn btn-sm btn-outline-primary btn-view-product"
                                                    title="View barcode"
                                                    data-id="<?= (int)$row['id'] ?>"
                                                    data-barcode="<?= htmlspecialchars($row['barcode'], ENT_QUOTES) ?>"
                                                    data-name="<?= htmlspecialchars($row['product_name'], ENT_QUOTES) ?>"
                                                    data-brand="<?= htmlspecialchars($row['brand'], ENT_QUOTES) ?>"
                                                    data-category="<?= htmlspecialchars($row['category'], ENT_QUOTES) ?>"
                                                    data-price="<?= number_format((float)$row['price'], 2, '.', '') ?>"
                                                    data-stock="<?= (int)$row['stock'] ?>"
                                                    data-description="<?= htmlspecialchars($row['description'] ?? '', ENT_QUOTES) ?>">
                                                <i class="bi bi-eye"></i>
                                            </button>
                                            <form method="POST" action="products.php" class="d-inline"
                                                  onsubmit="return confirm('Delete this product?');">
                                                <input type="hidden" name="delete_id" value="<?= (int)$row['id'] ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>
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

<!-- View Product Modal: details + barcode -->
<div class="modal fade" id="productViewModal" tabindex="-1" aria-labelledby="productViewModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content product-view-modal">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold" id="productViewModalLabel">Product Codes</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body pt-2">
                <div class="row g-4 align-items-start">
                    <div class="col-md-5">
                        <h6 class="text-muted text-uppercase small mb-1">Product</h6>
                        <h4 class="fw-bold mb-1" id="viewProductName">—</h4>
                        <p class="text-muted small mb-3" id="viewProductMeta">—</p>
                        <p class="small mb-2">
                            <span class="text-muted">Barcode:</span>
                            <code id="viewProductBarcode" class="fs-6"></code>
                        </p>
                        <p class="small mb-2">
                            <span class="text-muted">Price:</span>
                            <strong id="viewProductPrice">—</strong>
                            <span class="text-muted ms-2">Stock:</span>
                            <strong id="viewProductStock">—</strong>
                        </p>
                        <p class="small text-secondary mb-0" id="viewProductDesc"></p>
                    </div>
                    <div class="col-md-7">
                        <div class="code-preview-card p-3 text-center">
                            <div class="small text-muted mb-2">
                                <i class="bi bi-upc me-1"></i>Barcode
                            </div>
                            <svg id="viewBarcodeSvg" class="w-100"></svg>
                        </div>
                        <p class="small text-muted text-center mt-3 mb-0">
                            Point the scanner at this barcode to look up the product.
                        </p>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-outline-secondary btn-sm" onclick="window.print()">
                    <i class="bi bi-printer me-1"></i>Print
                </button>
                <button type="button" class="btn btn-primary btn-sm" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.6/dist/JsBarcode.all.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var modalEl = document.getElementById('productViewModal');
    if (!modalEl || typeof bootstrap === 'undefined') return;

    var modal = bootstrap.Modal.getOrCreateInstance(modalEl);
    var openId = <?= (int)$viewId ?>;
    var pendingData = null;

    function renderCodes(data) {
        var barcodeSvg = document.getElementById('viewBarcodeSvg');
        var code = String(data.barcode || '').trim();

        if (barcodeSvg) {
            while (barcodeSvg.firstChild) barcodeSvg.removeChild(barcodeSvg.firstChild);
        }

        if (!code || typeof JsBarcode === 'undefined') return;

        try {
            JsBarcode(barcodeSvg, code, {
                format: 'CODE128',
                width: 2,
                height: 70,
                displayValue: true,
                fontSize: 14,
                margin: 8
            });
        } catch (e) {
            try {
                JsBarcode(barcodeSvg, code, {
                    width: 2,
                    height: 70,
                    displayValue: true,
                    fontSize: 14,
                    margin: 8
                });
            } catch (e2) {
                console.warn('Barcode render failed', e2);
            }
        }
    }

    function showProductView(data) {
        pendingData = data;
        document.getElementById('viewProductName').textContent = data.name || '—';
        document.getElementById('viewProductMeta').textContent =
            (data.brand || 'N/A') + ' · ' + (data.category || 'General');
        document.getElementById('viewProductBarcode').textContent = data.barcode || '';
        document.getElementById('viewProductPrice').textContent = '₹' + (data.price || '0.00');
        document.getElementById('viewProductStock').textContent = (data.stock || '0') + ' units';
        document.getElementById('viewProductDesc').textContent = data.description || '';
        modal.show();
    }

    modalEl.addEventListener('shown.bs.modal', function () {
        if (pendingData) renderCodes(pendingData);
    });

    document.querySelectorAll('.btn-view-product').forEach(function (btn) {
        btn.addEventListener('click', function () {
            showProductView({
                id: btn.getAttribute('data-id'),
                barcode: btn.getAttribute('data-barcode'),
                name: btn.getAttribute('data-name'),
                brand: btn.getAttribute('data-brand'),
                category: btn.getAttribute('data-category'),
                price: btn.getAttribute('data-price'),
                stock: btn.getAttribute('data-stock'),
                description: btn.getAttribute('data-description')
            });
        });

        if (openId && String(btn.getAttribute('data-id')) === String(openId)) {
            btn.click();
        }
    });
});
</script>

<?php
$conn->close();
include __DIR__ . '/includes/footer.php';
?>
