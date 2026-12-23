<?php
/**
 * SalonBook — salon/spa booking backend (sample project, Taha Solutions).
 * Plain PHP 8 + PDO/MySQL. WordPress-ready: the SalonBook class has no
 * framework dependencies, so it can be wrapped in a WP plugin shortcode /
 * REST route (register_rest_route) using $wpdb's connection details.
 *
 * Run standalone:  php -S localhost:8000   (after importing schema.sql)
 * Config via env:  DB_HOST DB_NAME DB_USER DB_PASS
 */
declare(strict_types=1);

final class SalonBook
{
    public function __construct(private PDO $db) {}

    public static function connect(): self
    {
        $dsn = sprintf('mysql:host=%s;dbname=%s;charset=utf8mb4',
            getenv('DB_HOST') ?: '127.0.0.1', getenv('DB_NAME') ?: 'salonbook');
        return new self(new PDO($dsn, getenv('DB_USER') ?: 'root', getenv('DB_PASS') ?: '', [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]));
    }

    /* ---------- Catalogue ---------- */
    public function services(?string $category = null, string $search = ''): array
    {
        $sql = 'SELECT * FROM services WHERE is_active = 1';
        $args = [];
        if ($category) { $sql .= ' AND category = ?'; $args[] = $category; }
        if ($search !== '') { $sql .= ' AND name LIKE ?'; $args[] = "%$search%"; }
        $st = $this->db->prepare($sql . ' ORDER BY category, price');
        $st->execute($args);
        return $st->fetchAll();
    }

    public function stylists(): array
    {
        return $this->db->query(
            'SELECT * FROM stylists WHERE is_active = 1 ORDER BY rating DESC')->fetchAll();
    }

    /* ---------- Availability & conflict check ---------- */
    /** True if the stylist already has a confirmed booking overlapping [start, end). */
    public function hasConflict(int $stylistId, DateTimeImmutable $start, DateTimeImmutable $end, ?int $ignoreId = null): bool
    {
        $sql = "SELECT COUNT(*) FROM appointments
                WHERE stylist_id = ? AND status = 'confirmed'
                  AND starts_at < ? AND ends_at > ?";
        $args = [$stylistId, $end->format('Y-m-d H:i:s'), $start->format('Y-m-d H:i:s')];
        if ($ignoreId) { $sql .= ' AND id <> ?'; $args[] = $ignoreId; }
        $st = $this->db->prepare($sql);
        $st->execute($args);
        return (int) $st->fetchColumn() > 0;
    }

    /** Free hourly slots (10:00–19:00) for a stylist on a date, given service length. */
    public function freeSlots(int $stylistId, string $date, int $durationMin): array
    {
        $free = [];
        for ($h = 10; $h <= 19; $h++) {
            $start = new DateTimeImmutable("$date $h:00");
            $end = $start->modify("+$durationMin minutes");
            if (!$this->hasConflict($stylistId, $start, $end)) {
                $free[] = $start->format('H:i');
            }
        }
        return $free;
    }

    /* ---------- Booking (transactional: coupon + gift card + loyalty) ---------- */
    public function book(array $in): array
    {
        foreach (['name', 'phone', 'service_id', 'stylist_id', 'date', 'time'] as $f) {
            if (empty($in[$f])) throw new InvalidArgumentException("Missing field: $f");
        }
        if (!preg_match('/^[\d+\-\s]{10,}$/', $in['phone'])) {
            throw new InvalidArgumentException('Invalid phone number');
        }
        $svc = $this->one('SELECT * FROM services WHERE id = ? AND is_active = 1', [$in['service_id']])
            ?? throw new InvalidArgumentException('Service not available');
        $start = new DateTimeImmutable("{$in['date']} {$in['time']}");
        $end = $start->modify("+{$svc['duration_min']} minutes");
        if ($start < new DateTimeImmutable()) throw new InvalidArgumentException('Slot is in the past');

        $this->db->beginTransaction();
        try {
            // Lock the stylist's overlapping rows so two clients can't grab one slot.
            $lock = $this->db->prepare(
                "SELECT id FROM appointments WHERE stylist_id = ? AND status = 'confirmed'
                 AND starts_at < ? AND ends_at > ? FOR UPDATE");
            $lock->execute([$in['stylist_id'], $end->format('Y-m-d H:i:s'), $start->format('Y-m-d H:i:s')]);
            if ($lock->fetch()) throw new RuntimeException('That slot was just taken — pick another.');

            $client = $this->upsertClient($in['name'], $in['phone']);
            $price = (float) $svc['price'];
            $discount = 0.0;

            if (!empty($in['coupon'])) {                       // coupon % off
                $c = $this->one('SELECT * FROM coupons WHERE code = ? AND is_active = 1
                                  AND (expires_at IS NULL OR expires_at >= CURDATE())',
                                 [strtoupper($in['coupon'])]);
                if ($c) $discount += $price * $c['percent_off'] / 100;
            }
            if (!empty($in['redeem_points'])) {                // 1 point = Rs 1
                $use = min((int) $client['loyalty_points'], (int) ($price - $discount));
                if ($use > 0) { $discount += $use; $this->addLoyalty($client['id'], -$use, 'Redeemed on ' . $svc['name']); }
            }
            if (!empty($in['gift_card'])) {                    // gift-card balance
                $g = $this->one('SELECT * FROM gift_cards WHERE code = ? FOR UPDATE',
                                [strtoupper($in['gift_card'])]);
                if ($g && $g['balance'] > 0) {
                    $use = min((float) $g['balance'], $price - $discount);
                    $discount += $use;
                    $this->db->prepare('UPDATE gift_cards SET balance = balance - ? WHERE code = ?')
                             ->execute([$use, $g['code']]);
                }
            }
            $total = max(0.0, $price - $discount);
            $pay = ($in['pay'] ?? 'later') === 'now' ? 'paid' : 'pay_at_salon';

            $this->db->prepare(
                'INSERT INTO appointments (client_id, service_id, stylist_id, starts_at, ends_at,
                                           price, discount, payment_status, notes)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)')
                ->execute([$client['id'], $svc['id'], $in['stylist_id'],
                           $start->format('Y-m-d H:i:s'), $end->format('Y-m-d H:i:s'),
                           $total, $discount, $pay, $in['notes'] ?? null]);
            $id = (int) $this->db->lastInsertId();

            $earned = (int) floor($total / 100);               // earn 1 pt / Rs 100
            if ($earned) $this->addLoyalty($client['id'], $earned, $svc['name'] . ' booking');

            $this->db->commit();
            return ['id' => $id, 'total' => $total, 'discount' => $discount,
                    'payment_status' => $pay, 'points_earned' => $earned,
                    'starts_at' => $start->format('Y-m-d H:i')];
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function reschedule(int $apptId, string $date, string $time): void
    {
        $a = $this->one('SELECT * FROM appointments WHERE id = ? AND status = "confirmed"', [$apptId])
            ?? throw new InvalidArgumentException('Appointment not found');
        $dur = (strtotime($a['ends_at']) - strtotime($a['starts_at'])) / 60;
        $start = new DateTimeImmutable("$date $time");
        $end = $start->modify("+$dur minutes");
        if ($this->hasConflict((int) $a['stylist_id'], $start, $end, $apptId)) {
            throw new RuntimeException('New slot conflicts with another booking');
        }
        $this->db->prepare('UPDATE appointments SET starts_at = ?, ends_at = ? WHERE id = ?')
                 ->execute([$start->format('Y-m-d H:i:s'), $end->format('Y-m-d H:i:s'), $apptId]);
    }

    public function cancel(int $apptId): void
    {
        $this->db->prepare("UPDATE appointments SET status = 'cancelled',
            payment_status = IF(payment_status = 'paid', 'refunded', payment_status) WHERE id = ?")
            ->execute([$apptId]);
    }

    /* ---------- Loyalty / gift cards / membership ---------- */
    private function addLoyalty(int $clientId, int $points, string $reason): void
    {
        $this->db->prepare('UPDATE clients SET loyalty_points = loyalty_points + ? WHERE id = ?')
                 ->execute([$points, $clientId]);
        $this->db->prepare('INSERT INTO loyalty_ledger (client_id, points, reason) VALUES (?, ?, ?)')
                 ->execute([$clientId, $points, $reason]);
    }

    public function buyGiftCard(float $amount, string $recipient): string
    {
        $code = 'GIFT-' . strtoupper(bin2hex(random_bytes(3)));
        $this->db->prepare('INSERT INTO gift_cards (code, balance, recipient) VALUES (?, ?, ?)')
                 ->execute([$code, $amount, $recipient]);
        return $code;
    }

    public function subscribe(int $clientId, string $plan, float $monthly): void
    {
        $this->db->prepare("UPDATE memberships SET status = 'cancelled' WHERE client_id = ? AND status = 'active'")
                 ->execute([$clientId]);
        $this->db->prepare('INSERT INTO memberships (client_id, plan, monthly_price, started_at)
                            VALUES (?, ?, ?, CURDATE())')->execute([$clientId, $plan, $monthly]);
    }

    /* ---------- Admin ---------- */
    public function daySchedule(string $date): array
    {
        $st = $this->db->prepare(
            'SELECT a.starts_at, c.name AS client, s.name AS service, st.name AS stylist,
                    a.price, a.payment_status, a.status
             FROM appointments a JOIN clients c ON c.id = a.client_id
             JOIN services s ON s.id = a.service_id JOIN stylists st ON st.id = a.stylist_id
             WHERE DATE(a.starts_at) = ? AND a.status <> "cancelled" ORDER BY a.starts_at');
        $st->execute([$date]);
        return $st->fetchAll();
    }

    public function revenueLast7Days(): array
    {
        return $this->db->query(
            "SELECT DATE(starts_at) AS day, SUM(price) AS revenue, COUNT(*) AS bookings
             FROM appointments WHERE status IN ('confirmed','completed')
               AND starts_at >= CURDATE() - INTERVAL 6 DAY
             GROUP BY day ORDER BY day")->fetchAll();
    }

    public function toggleService(int $id, bool $on): void
    {
        $this->db->prepare('UPDATE services SET is_active = ? WHERE id = ?')->execute([(int) $on, $id]);
    }
    public function toggleStylist(int $id, bool $on): void
    {
        $this->db->prepare('UPDATE stylists SET is_active = ? WHERE id = ?')->execute([(int) $on, $id]);
    }

    private function upsertClient(string $name, string $phone): array
    {
        $this->db->prepare('INSERT INTO clients (name, phone) VALUES (?, ?)
                            ON DUPLICATE KEY UPDATE name = VALUES(name)')->execute([$name, $phone]);
        return $this->one('SELECT * FROM clients WHERE phone = ?', [$phone]);
    }
    private function one(string $sql, array $args): ?array
    {
        $st = $this->db->prepare($sql); $st->execute($args);
        return $st->fetch() ?: null;
    }
}

/* ---------- Tiny JSON API (skip when included from WordPress/tests) ---------- */
if (PHP_SAPI !== 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    header('Content-Type: application/json');
    $app = SalonBook::connect();
    try {
        $route = $_GET['route'] ?? 'services';
        $body = json_decode(file_get_contents('php://input'), true) ?? [];
        echo json_encode(match ($route) {
            'services'  => $app->services($_GET['category'] ?? null, $_GET['q'] ?? ''),
            'stylists'  => $app->stylists(),
            'slots'     => $app->freeSlots((int) $_GET['stylist_id'], $_GET['date'], (int) ($_GET['duration'] ?? 60)),
            'book'      => $app->book($body),
            'cancel'    => ['ok' => true, 'cancelled' => $app->cancel((int) $body['id'])],
            'reschedule'=> ['ok' => true, 'moved' => $app->reschedule((int) $body['id'], $body['date'], $body['time'])],
            'schedule'  => $app->daySchedule($_GET['date'] ?? date('Y-m-d')),
            'revenue'   => $app->revenueLast7Days(),
            default     => throw new InvalidArgumentException('Unknown route'),
        });
    } catch (Throwable $e) {
        http_response_code(422);
        echo json_encode(['error' => $e->getMessage()]);
    }
}
