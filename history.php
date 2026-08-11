<?php
/**
 * Scan History Page
 * Product Scan System
 */

require_once __DIR__ . '/config/database.php';

$pageTitle = 'Scan History – Product Scan System';
$basePath  = '';
$conn      = getConnection();
$message   = '';
$msgType   = '';

// Handle delete one / clear all
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['delete_id'])) {
        $id = (int)$_POST['delete_id'];
        if ($id > 0 && deleteHistoryRecord($conn, $id)) {
            $message = 'Scan record deleted successfully.';
            $msgType = 'success';
        } else {
            $message = 'Failed to delete the record.';
            $msgType = 'danger';
        }
    }

    if (isset($_POST['clear_all'])) {
        if (clearAllHistory($conn)) {
            $message = 'All scan history has been cleared.';
            $msgType = 'success';
        } else {
            $message = 'Failed to clear history.';
            $msgType = 'danger';
        }
    }
}

$history = getScanHistory($conn, 100);

include __DIR__ . '/includes/header.php';
?>

<div class="container py-5">

    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <div>
            <h2 class="fw-bold text-white mb-1">
                <i class="bi bi-clock-history me-2"></i>Scan History
            </h2>
            <p class="text-white-50 mb-0">All previously scanned products</p>
        </div>
        <?php if (!empty($history)): ?>
            <form method="POST" action="history.php"
                  onsubmit="return confirm('Are you sure you want to clear ALL scan history?');">
                <input type="hidden" name="clear_all" value="1">
                <button type="submit" class="btn btn-outline-danger">
                    <i class="bi bi-trash3 me-1"></i>Clear All
                </button>
            </form>
        <?php endif; ?>
    </div>

    <?php if ($message !== ''): ?>
        <div class="alert alert-<?= $msgType ?> alert-dismissible fade show" role="alert">
            <i class="bi bi-<?= $msgType === 'success' ? 'check-circle' : 'exclamation-circle' ?> me-2"></i>
            <?= htmlspecialchars($message) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <div class="glass-card p-4">
        <?php if (empty($history)): ?>
            <div class="text-center text-muted py-5">
                <i class="bi bi-inbox" style="font-size:3rem"></i>
                <h5 class="mt-3">No Scan History</h5>
                <p class="mb-3">Scan or search for a product to start building history.</p>
                <a href="scanner/scan.php" class="btn btn-primary">
                    <i class="bi bi-camera me-1"></i>Scan Now
                </a>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" id="historyTable">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Barcode</th>
                            <th>Product Name</th>
                            <th>Scan Date &amp; Time</th>
                            <th class="text-center">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($history as $i => $row): ?>
                            <tr>
                                <td class="text-muted"><?= $i + 1 ?></td>
                                <td><code><?= htmlspecialchars($row['barcode']) ?></code></td>
                                <td><?= htmlspecialchars($row['product_name'] ?? 'Unknown Product') ?></td>
                                <td class="text-muted small">
                                    <?= date('d M Y, h:i:s A', strtotime($row['scanned_at'])) ?>
                                </td>
                                <td class="text-center">
                                    <form method="POST" action="history.php" class="d-inline"
                                          onsubmit="return confirm('Delete this scan record?');">
                                        <input type="hidden" name="delete_id" value="<?= (int)$row['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger"
                                                title="Delete">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <p class="text-muted small mt-3 mb-0">
                Showing <?= count($history) ?> record<?= count($history) !== 1 ? 's' : '' ?>
            </p>
        <?php endif; ?>
    </div>

</div>

<?php
$conn->close();
include __DIR__ . '/includes/footer.php';
?>
