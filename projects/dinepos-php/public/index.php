<?php
declare(strict_types=1);

/**
 * DinePOS front controller (concept build).
 *
 * Every request enters here, is routed as `METHOD /path` to PosService and
 * answered as JSON. Run locally with:
 *   php -S localhost:8000 -t public
 *
 * Auth note: a real deployment must gate these endpoints behind a staff
 * session/PIN check before routing; the audit log already records an actor.
 */

require __DIR__ . '/../src/Database.php';
require __DIR__ . '/../src/PosService.php';

use DinePOS\Database;
use DinePOS\PosService;

header('Content-Type: application/json; charset=utf-8');

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$path = rtrim(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/', '/') ?: '/';
$body = json_decode(file_get_contents('php://input') ?: '[]', true) ?: [];
$query = $_GET;

$respond = static function (mixed $data, int $status = 200): void {
    http_response_code($status);
    echo json_encode(['ok' => $status < 400, 'data' => $data], JSON_UNESCAPED_UNICODE);
};

try {
    $pos = new PosService(Database::pdo(), $body['actor'] ?? 'cashier');

    // --- read-only collections -------------------------------------------
    if ($method === 'GET' && $path === '/api/menu') {
        $respond($pos->menu($query['category'] ?? null, $query['search'] ?? null));
    } elseif ($method === 'GET' && $path === '/api/kitchen') {
        $respond($pos->kitchenQueue($query['status'] ?? null));
    } elseif ($method === 'GET' && $path === '/api/inventory/low-stock') {
        $respond($pos->lowStock());
    } elseif ($method === 'GET' && $path === '/api/settings') {
        $respond($pos->settings());
    } elseif ($method === 'GET' && $path === '/api/reports/z') {
        $respond($pos->zReport($query['day'] ?? null));
    } elseif ($method === 'GET' && $path === '/api/reports/hourly') {
        $respond($pos->salesByHour($query['day'] ?? date('Y-m-d')));

    // --- orders ------------------------------------------------------------
    } elseif ($method === 'POST' && $path === '/api/orders') {
        $orderId = $pos->fireOrder(
            $body['type'] ?? 'Dine-in',
            isset($body['table_id']) ? (int) $body['table_id'] : null,
            isset($body['customer_id']) ? (int) $body['customer_id'] : null,
            (string) ($body['customer_label'] ?? 'Walk-in'),
            (string) ($body['kitchen_note'] ?? ''),
            $body['lines'] ?? []
        );
        $respond(['order_id' => $orderId, 'status' => 'New'], 201);
    } elseif ($method === 'PATCH' && preg_match('#^/api/orders/(\d+)/status$#', $path, $m)) {
        $respond(['order_id' => (int) $m[1], 'status' => $pos->advanceOrder((int) $m[1])]);
    } elseif ($method === 'GET' && preg_match('#^/api/orders/(\d+)/bill$#', $path, $m)) {
        $respond($pos->billTotals(
            (int) $m[1],
            (float) ($query['discount_pct'] ?? 0),
            $query['promo'] ?? null,
            filter_var($query['redeem_points'] ?? false, FILTER_VALIDATE_BOOL)
        ));
    } elseif ($method === 'POST' && preg_match('#^/api/orders/(\d+)/pay$#', $path, $m)) {
        $respond($pos->pay(
            (int) $m[1],
            (string) ($body['method'] ?? 'Cash'),
            (int) ($body['tendered_minor'] ?? 0),
            (float) ($body['discount_pct'] ?? 0),
            $body['promo'] ?? null,
            (bool) ($body['redeem_points'] ?? false),
            (int) ($body['split_between'] ?? 1)
        ));

    // --- purchasing ---------------------------------------------------------
    } elseif ($method === 'PATCH' && preg_match('#^/api/purchase-orders/(\d+)$#', $path, $m)) {
        $respond(['po_id' => (int) $m[1], 'status' => $pos->advancePurchaseOrder((int) $m[1])]);
    } elseif ($method === 'POST' && $path === '/api/purchase-orders/auto-low-stock') {
        $respond(['created_po_ids' => $pos->autoPurchaseOrdersForLowStock()], 201);

    } else {
        $respond(['error' => "No route for {$method} {$path}"], 404);
    }
} catch (InvalidArgumentException $e) {
    $respond(['error' => $e->getMessage()], 422);
} catch (Throwable $e) {
    // Log details server-side; never leak internals to the till.
    error_log('DinePOS: ' . $e->getMessage());
    $respond(['error' => 'Internal error — see server log.'], 500);
}
