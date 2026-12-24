<?php
declare(strict_types=1);

namespace DinePOS;

/**
 * DinePOS domain service (representative concept-build code).
 *
 * Money is handled in integer minor units (paisa) end to end. Any action
 * that moves money or stock runs in a transaction together with its
 * audit-log entry, so the log can never claim something that did not happen.
 */
final class PosService
{
    public const ORDER_FLOW = ['New', 'Preparing', 'Ready', 'Served', 'Completed'];
    public const PROMOS = ['AZURE10' => 10, 'FAMILY15' => 15]; // code => % off

    public function __construct(private \PDO $db, private string $actor = 'cashier')
    {
    }

    /* ---------------- menu & stock reads ---------------- */

    public function menu(?string $category = null, ?string $search = null): array
    {
        $sql = 'SELECT id, name, category, description, price_minor
                  FROM menu_items WHERE is_available = 1';
        $args = [];
        if ($category !== null && $category !== '' && $category !== 'All') {
            $sql .= ' AND category = ?';
            $args[] = $category;
        }
        if ($search !== null && trim($search) !== '') {
            $sql .= ' AND (name LIKE ? OR description LIKE ?)';
            $like = '%' . trim($search) . '%';
            $args[] = $like;
            $args[] = $like;
        }
        $sql .= ' ORDER BY category, name';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($args);
        return $stmt->fetchAll();
    }

    public function lowStock(): array
    {
        $pct = (int) $this->settings()['low_stock_pct'];
        $stmt = $this->db->prepare(
            'SELECT i.*, s.name AS supplier
               FROM ingredients i
               LEFT JOIN suppliers s ON s.id = i.supplier_id
              WHERE i.qty_on_hand <= i.par_level * ? / 100
              ORDER BY (i.qty_on_hand / NULLIF(i.par_level, 0)) ASC'
        );
        $stmt->execute([$pct]);
        return $stmt->fetchAll();
    }

    public function settings(): array
    {
        return $this->db->query('SELECT * FROM settings WHERE id = 1')->fetch();
    }

    /* ---------------- orders & kitchen ---------------- */

    /**
     * Fire an order to the kitchen: order + lines + modifiers + recipe
     * ingredient deduction + table state + audit entry, atomically.
     *
     * @param array $lines [{menu_item_id:int, qty:int, modifier_ids:int[]}]
     */
    public function fireOrder(string $type, ?int $tableId, ?int $customerId,
                              string $customerLabel, string $note, array $lines): int
    {
        if ($lines === []) {
            throw new \InvalidArgumentException('Cannot fire an empty order.');
        }

        return $this->tx(function () use ($type, $tableId, $customerId, $customerLabel, $note, $lines) {
            $this->db->prepare(
                'INSERT INTO orders (type, table_id, customer_id, customer_label, kitchen_note)
                 VALUES (?, ?, ?, ?, ?)'
            )->execute([$type, $tableId, $customerId, $customerLabel, $note]);
            $orderId = (int) $this->db->lastInsertId();

            $itemStmt = $this->db->prepare(
                'SELECT name, price_minor FROM menu_items WHERE id = ? AND is_available = 1'
            );
            $modStmt = $this->db->prepare('SELECT name, price_minor FROM modifiers WHERE id = ?');
            $lineStmt = $this->db->prepare(
                'INSERT INTO order_lines (order_id, menu_item_id, name_snapshot, unit_price_minor, qty)
                 VALUES (?, ?, ?, ?, ?)'
            );
            $olmStmt = $this->db->prepare(
                'INSERT INTO order_line_modifiers (order_line_id, name_snapshot, price_minor)
                 VALUES (?, ?, ?)'
            );
            // Recipe deduction: never let stock go silently negative — clamp
            // at zero and let the low-stock alert surface the shortage.
            $deductStmt = $this->db->prepare(
                'UPDATE ingredients i
                   JOIN recipe_lines r ON r.ingredient_id = i.id
                    SET i.qty_on_hand = GREATEST(0, i.qty_on_hand - r.qty_per_portion * ?)
                  WHERE r.menu_item_id = ?'
            );

            foreach ($lines as $line) {
                $itemStmt->execute([(int) $line['menu_item_id']]);
                $item = $itemStmt->fetch();
                if (!$item) {
                    throw new \InvalidArgumentException('Unknown menu item ' . $line['menu_item_id']);
                }
                $qty = max(1, (int) $line['qty']);
                $lineStmt->execute([$orderId, (int) $line['menu_item_id'], $item['name'], $item['price_minor'], $qty]);
                $lineId = (int) $this->db->lastInsertId();

                foreach ($line['modifier_ids'] ?? [] as $modifierId) {
                    $modStmt->execute([(int) $modifierId]);
                    if ($mod = $modStmt->fetch()) {
                        $olmStmt->execute([$lineId, $mod['name'], $mod['price_minor']]);
                    }
                }
                $deductStmt->execute([$qty, (int) $line['menu_item_id']]);
            }

            if ($type === 'Dine-in' && $tableId !== null) {
                $this->db->prepare(
                    "UPDATE dining_tables SET status = 'Occupied', seated_at = NOW() WHERE id = ?"
                )->execute([$tableId]);
            }

            $this->audit("Order #{$orderId} sent to kitchen ({$type}"
                . ($tableId ? ", Table {$tableId}" : '') . ') — recipe ingredients deducted');
            return $orderId;
        });
    }

    public function kitchenQueue(?string $status = null): array
    {
        $sql = "SELECT o.*, TIMESTAMPDIFF(MINUTE, o.created_at, NOW()) AS age_minutes
                  FROM orders o
                 WHERE o.status <> 'Completed'";
        $args = [];
        if ($status !== null && in_array($status, self::ORDER_FLOW, true)) {
            $sql .= ' AND o.status = ?';
            $args[] = $status;
        }
        $sql .= ' ORDER BY o.created_at ASC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($args);
        return $stmt->fetchAll();
    }

    /** Advance one step along New → Preparing → Ready → Served → Completed. */
    public function advanceOrder(int $orderId): string
    {
        return $this->tx(function () use ($orderId) {
            $stmt = $this->db->prepare('SELECT status FROM orders WHERE id = ? FOR UPDATE');
            $stmt->execute([$orderId]);
            $current = $stmt->fetchColumn();
            if ($current === false) {
                throw new \InvalidArgumentException("Order {$orderId} not found.");
            }
            $next = self::ORDER_FLOW[array_search($current, self::ORDER_FLOW, true) + 1] ?? null;
            if ($next === null) {
                return $current; // already Completed; idempotent
            }
            $this->db->prepare('UPDATE orders SET status = ? WHERE id = ?')
                ->execute([$next, $orderId]);
            $this->audit("Kitchen: order #{$orderId} → {$next}");
            return $next;
        });
    }

    /* ---------------- billing ---------------- */

    /**
     * Single source of truth for bill maths — POS total, receipt and
     * Z report all derive from this, so they can never disagree.
     * All values in minor units.
     */
    public function billTotals(int $orderId, float $discountPct = 0, ?string $promo = null,
                               bool $redeemPoints = false): array
    {
        $stmt = $this->db->prepare(
            'SELECT COALESCE(SUM(l.qty * (l.unit_price_minor + COALESCE(m.mods, 0))), 0)
               FROM order_lines l
               LEFT JOIN (SELECT order_line_id, SUM(price_minor) AS mods
                            FROM order_line_modifiers GROUP BY order_line_id) m
                      ON m.order_line_id = l.id
              WHERE l.order_id = ?'
        );
        $stmt->execute([$orderId]);
        $subtotal = (int) $stmt->fetchColumn();

        $pct = min(90.0, max(0.0, $discountPct + (self::PROMOS[strtoupper((string) $promo)] ?? 0)));
        $discount = (int) round($subtotal * $pct / 100);

        $pointsValue = 0;
        $customerId = $this->orderCustomerId($orderId);
        if ($redeemPoints && $customerId !== null) {
            $points = (int) $this->scalar(
                'SELECT loyalty_points FROM customers WHERE id = ?', [$customerId]
            );
            // 100 points = Rs 100 = 10,000 minor units, capped at the bill.
            $pointsValue = min(intdiv($points, 100) * 10000, $subtotal - $discount);
        }

        $settings = $this->settings();
        $taxable = max(0, $subtotal - $discount - $pointsValue);
        $tax = (int) round($taxable * (float) $settings['tax_pct'] / 100);
        $service = (int) round($taxable * (float) $settings['service_pct'] / 100);

        return [
            'order_id'        => $orderId,
            'subtotal_minor'  => $subtotal,
            'discount_pct'    => $pct,
            'discount_minor'  => $discount,
            'points_redeemed' => $pointsValue, // minor units; points = value / 100
            'tax_minor'       => $tax,
            'service_minor'   => $service,
            'total_minor'     => $taxable + $tax + $service,
            'customer_id'     => $customerId,
        ];
    }

    /** Equal split that always sums back to the total (first share absorbs rounding). */
    public static function splitBill(int $totalMinor, int $people): array
    {
        $people = max(1, min(12, $people));
        $each = intdiv($totalMinor, $people);
        $shares = array_fill(0, $people, $each);
        $shares[0] += $totalMinor - $each * $people;
        return $shares;
    }

    /**
     * Take payment: record it, complete the order, free the table to
     * Cleaning, settle loyalty points and audit — one transaction.
     * Returns the receipt payload (totals, change, points earned).
     */
    public function pay(int $orderId, string $method, int $tenderedMinor,
                        float $discountPct = 0, ?string $promo = null,
                        bool $redeemPoints = false, int $splitBetween = 1): array
    {
        if (!in_array($method, ['Cash', 'Card', 'Cash + Card'], true)) {
            throw new \InvalidArgumentException("Unknown payment method {$method}.");
        }

        return $this->tx(function () use ($orderId, $method, $tenderedMinor, $discountPct, $promo, $redeemPoints, $splitBetween) {
            $bill = $this->billTotals($orderId, $discountPct, $promo, $redeemPoints);
            if ($method !== 'Card' && $tenderedMinor < $bill['total_minor']) {
                throw new \InvalidArgumentException('Cash tendered is less than the total due.');
            }
            $change = $method === 'Card' ? 0 : $tenderedMinor - $bill['total_minor'];

            $this->db->prepare(
                'INSERT INTO payments
                   (order_id, method, subtotal_minor, discount_minor, points_redeemed,
                    tax_minor, service_minor, total_minor, tendered_minor, change_minor, split_between)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            )->execute([
                $orderId, $method, $bill['subtotal_minor'], $bill['discount_minor'],
                intdiv($bill['points_redeemed'], 100), $bill['tax_minor'], $bill['service_minor'],
                $bill['total_minor'], $tenderedMinor, $change, max(1, $splitBetween),
            ]);

            $tableId = $this->scalar('SELECT table_id FROM orders WHERE id = ?', [$orderId]);
            $this->db->prepare("UPDATE orders SET status = 'Completed' WHERE id = ?")
                ->execute([$orderId]);
            if ($tableId !== null) {
                $this->db->prepare(
                    "UPDATE dining_tables SET status = 'Cleaning', guests = 0 WHERE id = ?"
                )->execute([(int) $tableId]);
            }

            $earned = 0;
            if ($bill['customer_id'] !== null) {
                $perHundred = (int) $this->settings()['loyalty_per_100'];
                $earned = intdiv($bill['total_minor'], 10000) * $perHundred; // per Rs 100
                $this->db->prepare(
                    'UPDATE customers
                        SET loyalty_points = loyalty_points - ? + ?, visits = visits + 1
                      WHERE id = ?'
                )->execute([intdiv($bill['points_redeemed'], 100), $earned, $bill['customer_id']]);
            }

            $this->audit("Payment taken for order #{$orderId}: {$bill['total_minor']} minor by {$method}"
                . ($change ? ", change {$change}" : '')
                . ($earned ? ", +{$earned} loyalty pts" : ''));

            return $bill + [
                'method'        => $method,
                'tendered_minor' => $tenderedMinor,
                'change_minor'  => $change,
                'points_earned' => $earned,
                'split_shares'  => self::splitBill($bill['total_minor'], $splitBetween),
            ];
        });
    }

    /* ---------------- purchasing ---------------- */

    /** Draft → Sent → Received; receiving adds the ordered stock. */
    public function advancePurchaseOrder(int $poId): string
    {
        return $this->tx(function () use ($poId) {
            $stmt = $this->db->prepare('SELECT status FROM purchase_orders WHERE id = ? FOR UPDATE');
            $stmt->execute([$poId]);
            $status = $stmt->fetchColumn();
            if ($status === false) {
                throw new \InvalidArgumentException("PO {$poId} not found.");
            }
            if ($status === 'Draft') {
                $this->db->prepare("UPDATE purchase_orders SET status = 'Sent' WHERE id = ?")
                    ->execute([$poId]);
                $this->audit("PO-{$poId} sent to supplier");
                return 'Sent';
            }
            if ($status === 'Sent') {
                $this->db->prepare(
                    'UPDATE ingredients i
                       JOIN purchase_order_lines l ON l.ingredient_id = i.id
                        SET i.qty_on_hand = i.qty_on_hand + l.qty
                      WHERE l.po_id = ?'
                )->execute([$poId]);
                $this->db->prepare(
                    "UPDATE purchase_orders SET status = 'Received', received_at = NOW() WHERE id = ?"
                )->execute([$poId]);
                $this->audit("PO-{$poId} received — stock updated");
                return 'Received';
            }
            return 'Received'; // idempotent
        });
    }

    /** One draft PO per supplier covering every low-stock ingredient up to par. */
    public function autoPurchaseOrdersForLowStock(): array
    {
        return $this->tx(function () {
            $created = [];
            $bySupplier = [];
            foreach ($this->lowStock() as $row) {
                if ($row['supplier_id'] !== null) {
                    $bySupplier[(int) $row['supplier_id']][] = $row;
                }
            }
            foreach ($bySupplier as $supplierId => $rows) {
                $this->db->prepare('INSERT INTO purchase_orders (supplier_id) VALUES (?)')
                    ->execute([$supplierId]);
                $poId = (int) $this->db->lastInsertId();
                $line = $this->db->prepare(
                    'INSERT INTO purchase_order_lines (po_id, ingredient_id, qty, unit_cost_minor)
                     VALUES (?, ?, ?, ?)'
                );
                foreach ($rows as $row) {
                    $need = max(0, (float) $row['par_level'] - (float) $row['qty_on_hand']);
                    $line->execute([$poId, $row['id'], $need, $row['unit_cost_minor']]);
                }
                $created[] = $poId;
            }
            if ($created !== []) {
                $this->audit('Auto-POs created for low stock: ' . implode(', ', $created));
            }
            return $created;
        });
    }

    /* ---------------- reports ---------------- */

    /** Day-end Z report for one calendar day (defaults to today). */
    public function zReport(?string $day = null): array
    {
        $day = $day ?: date('Y-m-d');
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) AS paid_orders,
                    COALESCE(SUM(total_minor), 0)    AS gross_minor,
                    COALESCE(SUM(CASE WHEN method = 'Card' THEN total_minor ELSE 0 END), 0) AS card_minor,
                    COALESCE(SUM(CASE WHEN method <> 'Card' THEN total_minor ELSE 0 END), 0) AS cash_minor,
                    COALESCE(SUM(discount_minor), 0) AS discounts_minor,
                    COALESCE(SUM(tax_minor), 0)      AS tax_minor
               FROM payments WHERE DATE(paid_at) = ?"
        );
        $stmt->execute([$day]);
        $report = $stmt->fetch();
        $report['day'] = $day;
        $report['open_orders'] = (int) $this->scalar(
            "SELECT COUNT(*) FROM orders o
              LEFT JOIN payments p ON p.order_id = o.id WHERE p.id IS NULL"
        );
        $report['low_stock'] = array_column($this->lowStock(), 'name');
        $this->audit("Day-end Z report generated for {$day}");
        return $report;
    }

    public function salesByHour(string $day): array
    {
        $stmt = $this->db->prepare(
            'SELECT HOUR(paid_at) AS hour, SUM(total_minor) AS total_minor, COUNT(*) AS orders
               FROM payments WHERE DATE(paid_at) = ?
              GROUP BY HOUR(paid_at) ORDER BY hour'
        );
        $stmt->execute([$day]);
        return $stmt->fetchAll();
    }

    /* ---------------- internals ---------------- */

    private function orderCustomerId(int $orderId): ?int
    {
        $value = $this->scalar('SELECT customer_id FROM orders WHERE id = ?', [$orderId]);
        return $value === null ? null : (int) $value;
    }

    private function scalar(string $sql, array $args = []): mixed
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($args);
        $value = $stmt->fetchColumn();
        return $value === false ? null : $value;
    }

    private function audit(string $action): void
    {
        $this->db->prepare('INSERT INTO audit_log (actor, action) VALUES (?, ?)')
            ->execute([$this->actor, $action]);
    }

    private function tx(callable $work): mixed
    {
        $this->db->beginTransaction();
        try {
            $result = $work();
            $this->db->commit();
            return $result;
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }
}
