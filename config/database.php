<?php
/**
 * Database Configuration
 * Product Scan System
 *
 * Update credentials below to match your MySQL / XAMPP setup.
 */

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');          // Default XAMPP password is empty
define('DB_NAME', 'product_scan_system');

/**
 * Create and return a MySQLi database connection.
 *
 * @return mysqli Connected MySQLi instance
 */
function getConnection(): mysqli
{
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

    try {
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        $conn->set_charset('utf8mb4');
        return $conn;
    } catch (mysqli_sql_exception $e) {
        // Friendly error page instead of a raw stack trace
        http_response_code(500);
        die(
            '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8">'
            . '<meta name="viewport" content="width=device-width, initial-scale=1">'
            . '<title>Database Error</title>'
            . '<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">'
            . '</head><body class="bg-light d-flex align-items-center justify-content-center" style="min-height:100vh">'
            . '<div class="card shadow border-0" style="max-width:480px">'
            . '<div class="card-body text-center p-5">'
            . '<i class="bi bi-exclamation-triangle-fill text-danger" style="font-size:3rem"></i>'
            . '<h4 class="mt-3">Database Connection Failed</h4>'
            . '<p class="text-muted">Unable to connect to the MySQL database. '
            . 'Please ensure MySQL is running and the database <strong>product_scan_system</strong> exists.</p>'
            . '<p class="small text-secondary mb-0">Error: ' . htmlspecialchars($e->getMessage()) . '</p>'
            . '</div></div></body></html>'
        );
    }
}

/**
 * Look up a product by its barcode using a prepared statement.
 *
 * @param  mysqli $conn
 * @param  string $barcode
 * @return array|null Product row or null if not found
 */
function getProductByBarcode(mysqli $conn, string $barcode): ?array
{
    $stmt = $conn->prepare(
        'SELECT id, barcode, product_name, category, brand, price, stock, description, image
         FROM products WHERE barcode = ? LIMIT 1'
    );
    $stmt->bind_param('s', $barcode);
    $stmt->execute();
    $result = $stmt->get_result();
    $product = $result->fetch_assoc();
    $stmt->close();

    return $product ?: null;
}

/**
 * Insert a scan record into scan_history.
 *
 * @param  mysqli $conn
 * @param  string $barcode
 * @return bool
 */
function saveScanHistory(mysqli $conn, string $barcode): bool
{
    $stmt = $conn->prepare('INSERT INTO scan_history (barcode) VALUES (?)');
    $stmt->bind_param('s', $barcode);
    $ok = $stmt->execute();
    $stmt->close();
    return $ok;
}

/**
 * Fetch recent scan history joined with product names.
 *
 * @param  mysqli $conn
 * @param  int    $limit
 * @return array
 */
function getScanHistory(mysqli $conn, int $limit = 50): array
{
    $stmt = $conn->prepare(
        'SELECT sh.id, sh.barcode, sh.scanned_at, p.product_name
         FROM scan_history sh
         LEFT JOIN products p ON sh.barcode = p.barcode
         ORDER BY sh.scanned_at DESC
         LIMIT ?'
    );
    $stmt->bind_param('i', $limit);
    $stmt->execute();
    $result = $stmt->get_result();
    $rows = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    return $rows;
}

/**
 * Delete a single scan history record by ID.
 *
 * @param  mysqli $conn
 * @param  int    $id
 * @return bool
 */
function deleteHistoryRecord(mysqli $conn, int $id): bool
{
    $stmt = $conn->prepare('DELETE FROM scan_history WHERE id = ?');
    $stmt->bind_param('i', $id);
    $ok = $stmt->execute();
    $stmt->close();
    return $ok;
}

/**
 * Clear all scan history records.
 *
 * @param  mysqli $conn
 * @return bool
 */
function clearAllHistory(mysqli $conn): bool
{
    return $conn->query('DELETE FROM scan_history') !== false;
}

/**
 * Fetch a single product by ID.
 *
 * @param  mysqli $conn
 * @param  int    $id
 * @return array|null
 */
function getProductById(mysqli $conn, int $id): ?array
{
    $stmt = $conn->prepare(
        'SELECT id, barcode, product_name, category, brand, price, stock, description, image
         FROM products WHERE id = ? LIMIT 1'
    );
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $row ?: null;
}

/**
 * Fetch all products (newest first).
 *
 * @param  mysqli $conn
 * @param  int    $limit
 * @return array
 */
function getAllProducts(mysqli $conn, int $limit = 200): array
{
    $stmt = $conn->prepare(
        'SELECT id, barcode, product_name, category, brand, price, stock, description, image
         FROM products
         ORDER BY id DESC
         LIMIT ?'
    );
    $stmt->bind_param('i', $limit);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    return $rows;
}

/**
 * Insert a new product. Returns true on success.
 *
 * @param  mysqli $conn
 * @param  array  $data
 * @return bool
 */
function addProduct(mysqli $conn, array $data): bool
{
    $barcode     = $data['barcode'];
    $productName = $data['product_name'];
    $category    = $data['category'];
    $brand       = $data['brand'];
    $price       = (float)$data['price'];
    $stock       = (int)$data['stock'];
    $description = $data['description'];
    $image       = $data['image'];

    $stmt = $conn->prepare(
        'INSERT INTO products
         (barcode, product_name, category, brand, price, stock, description, image)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->bind_param(
        'ssssdiss',
        $barcode,
        $productName,
        $category,
        $brand,
        $price,
        $stock,
        $description,
        $image
    );
    $ok = $stmt->execute();
    $stmt->close();
    return $ok;
}

/**
 * Delete a product by ID.
 *
 * @param  mysqli $conn
 * @param  int    $id
 * @return bool
 */
function deleteProduct(mysqli $conn, int $id): bool
{
    $stmt = $conn->prepare('DELETE FROM products WHERE id = ?');
    $stmt->bind_param('i', $id);
    $ok = $stmt->execute();
    $stmt->close();
    return $ok;
}

/**
 * Check if a barcode already exists.
 *
 * @param  mysqli $conn
 * @param  string $barcode
 * @return bool
 */
function barcodeExists(mysqli $conn, string $barcode): bool
{
    $stmt = $conn->prepare('SELECT id FROM products WHERE barcode = ? LIMIT 1');
    $stmt->bind_param('s', $barcode);
    $stmt->execute();
    $exists = $stmt->get_result()->num_rows > 0;
    $stmt->close();
    return $exists;
}
