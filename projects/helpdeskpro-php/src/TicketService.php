<?php
declare(strict_types=1);

require_once __DIR__ . '/Database.php';

/**
 * Core ticketing logic for HelpDesk Pro.
 *
 * SLA targets (hours) are derived from priority, so changing a ticket's
 * priority automatically recalculates its response/resolution deadlines.
 * Every query uses PDO prepared statements; sort columns are whitelisted
 * because they cannot be bound as parameters.
 */
final class TicketService
{
    /** priority => [first-response hours, resolution hours] */
    public const SLA_TARGETS = [
        'Urgent' => ['response' => 1,  'resolution' => 4],
        'High'   => ['response' => 4,  'resolution' => 24],
        'Medium' => ['response' => 8,  'resolution' => 48],
        'Low'    => ['response' => 24, 'resolution' => 72],
    ];

    public const CATEGORIES = [
        'Billing', 'Technical', 'Account Access',
        'Bug Report', 'Feature Request', 'General',
    ];

    public const STATUSES = ['Open', 'Pending', 'Resolved', 'Closed'];

    /** Agent dashboard KPIs. */
    public function dashboardKpis(): array
    {
        $pdo = Database::connection();
        $row = $pdo->query(
            "SELECT
                SUM(status = 'Open')    AS open_tickets,
                SUM(status = 'Pending') AS pending_tickets,
                SUM(DATE(resolved_at) = CURDATE()) AS resolved_today,
                AVG(TIMESTAMPDIFF(MINUTE, created_at, first_response_at)) AS avg_first_response_min
             FROM tickets"
        )->fetch();

        return [
            'open'                    => (int) $row['open_tickets'],
            'pending'                 => (int) $row['pending_tickets'],
            'resolved_today'          => (int) $row['resolved_today'],
            'avg_first_response_min'  => $row['avg_first_response_min'] === null
                ? null
                : round((float) $row['avg_first_response_min']),
        ];
    }

    /**
     * Ticket queue with search, status/priority filters, optional
     * "my tickets" scoping and whitelisted sorting.
     */
    public function queue(
        string $search = '',
        string $status = '',
        string $priority = '',
        ?int $agentId = null,
        string $sort = 'sla'
    ): array {
        $sql = 'SELECT t.id, t.code, t.subject, t.category, t.priority, t.status,
                       t.created_at, t.first_response_at, t.resolved_at,
                       c.name AS customer, a.name AS agent
                FROM tickets t
                JOIN users c ON c.id = t.customer_id
                LEFT JOIN users a ON a.id = t.agent_id
                WHERE 1 = 1';
        $params = [];

        if ($status !== '' && in_array($status, self::STATUSES, true)) {
            $sql .= ' AND t.status = :status';
            $params['status'] = $status;
        }
        if ($priority !== '' && isset(self::SLA_TARGETS[$priority])) {
            $sql .= ' AND t.priority = :priority';
            $params['priority'] = $priority;
        }
        if ($agentId !== null) {
            $sql .= ' AND t.agent_id = :agent';
            $params['agent'] = $agentId;
        }
        if ($search !== '') {
            // Distinct placeholders: native prepares cannot reuse one name.
            $sql .= ' AND (t.subject LIKE :q1 OR t.code LIKE :q2 OR c.name LIKE :q3)';
            $params['q1'] = $params['q2'] = $params['q3'] = "%{$search}%";
        }

        $orderBy = [
            'newest'   => 't.created_at DESC',
            'oldest'   => 't.created_at ASC',
            'priority' => "FIELD(t.priority, 'Urgent', 'High', 'Medium', 'Low'), t.created_at ASC",
            // Earliest resolution deadline first: created_at + SLA hours.
            'sla'      => "t.created_at + INTERVAL CASE t.priority
                               WHEN 'Urgent' THEN 4 WHEN 'High' THEN 24
                               WHEN 'Medium' THEN 48 ELSE 72 END HOUR ASC",
        ][$sort] ?? 't.created_at DESC';

        $stmt = Database::connection()->prepare($sql . ' ORDER BY ' . $orderBy);
        $stmt->execute($params);

        return array_map(fn (array $t): array => $t + ['sla' => $this->slaStatus($t)], $stmt->fetchAll());
    }

    /** One ticket with its conversation thread (internal notes staff-only). */
    public function ticketWithThread(int $ticketId, bool $includeInternal): ?array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'SELECT t.*, c.name AS customer, a.name AS agent
             FROM tickets t
             JOIN users c ON c.id = t.customer_id
             LEFT JOIN users a ON a.id = t.agent_id
             WHERE t.id = :id'
        );
        $stmt->execute(['id' => $ticketId]);
        $ticket = $stmt->fetch();
        if ($ticket === false) {
            return null;
        }

        $sql = 'SELECT m.body, m.is_internal, m.created_at, u.name AS author, u.role
                FROM ticket_messages m
                JOIN users u ON u.id = m.author_id
                WHERE m.ticket_id = :id';
        if (!$includeInternal) {
            $sql .= ' AND m.is_internal = 0';
        }
        $stmt = $pdo->prepare($sql . ' ORDER BY m.created_at ASC');
        $stmt->execute(['id' => $ticketId]);

        $ticket['messages'] = $stmt->fetchAll();
        $ticket['sla'] = $this->slaStatus($ticket);
        return $ticket;
    }

    /**
     * Create a ticket after validation. New tickets start unassigned;
     * call autoAssign() to route them to the least-loaded agent.
     *
     * @throws InvalidArgumentException on validation failure
     */
    public function createTicket(
        int $customerId,
        string $subject,
        string $category,
        string $priority,
        string $description
    ): string {
        if (mb_strlen(trim($subject)) < 8) {
            throw new InvalidArgumentException('Subject needs at least 8 characters.');
        }
        if (!in_array($category, self::CATEGORIES, true)) {
            throw new InvalidArgumentException('Choose a valid category.');
        }
        if (!isset(self::SLA_TARGETS[$priority])) {
            throw new InvalidArgumentException('Choose a valid priority — it sets the SLA.');
        }
        if (mb_strlen(trim($description)) < 20) {
            throw new InvalidArgumentException('Describe the issue in at least 20 characters.');
        }

        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            $insert = $pdo->prepare(
                "INSERT INTO tickets (code, customer_id, subject, category, priority, status)
                 VALUES ('PENDING', :customer, :subject, :category, :priority, 'Open')"
            );
            $insert->execute([
                'customer' => $customerId,
                'subject'  => trim($subject),
                'category' => $category,
                'priority' => $priority,
            ]);
            $ticketId = (int) $pdo->lastInsertId();
            $code = 'HD-' . (1000 + $ticketId);

            $pdo->prepare('UPDATE tickets SET code = :code WHERE id = :id')
                ->execute(['code' => $code, 'id' => $ticketId]);
            $pdo->prepare(
                'INSERT INTO ticket_messages (ticket_id, author_id, body) VALUES (:t, :a, :body)'
            )->execute(['t' => $ticketId, 'a' => $customerId, 'body' => trim($description)]);

            $pdo->commit();
            return $code;
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    /**
     * Post a reply. Staff replies stamp first_response_at once and move
     * Open -> Pending; customer replies reopen Pending/Resolved tickets.
     * Internal notes never change status and are hidden from customers.
     */
    public function reply(int $ticketId, int $authorId, string $authorRole, string $body, bool $internal = false): void
    {
        if (mb_strlen(trim($body)) < 2) {
            throw new InvalidArgumentException('Write a reply first.');
        }
        $isStaff = $authorRole !== 'Customer';
        if ($internal && !$isStaff) {
            throw new InvalidArgumentException('Only staff can add internal notes.');
        }

        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            $pdo->prepare(
                'INSERT INTO ticket_messages (ticket_id, author_id, body, is_internal)
                 VALUES (:t, :a, :body, :internal)'
            )->execute([
                't' => $ticketId, 'a' => $authorId,
                'body' => trim($body), 'internal' => $internal ? 1 : 0,
            ]);

            if ($isStaff && !$internal) {
                $pdo->prepare(
                    "UPDATE tickets
                     SET first_response_at = COALESCE(first_response_at, NOW()),
                         resolved_at = IF(status IN ('Resolved', 'Closed'), NULL, resolved_at),
                         status = IF(status IN ('Open', 'Resolved', 'Closed'), 'Pending', status)
                     WHERE id = :id"
                )->execute(['id' => $ticketId]);
            } elseif (!$isStaff) {
                // Ownership check in the WHERE clause: customers can only
                // reopen their own tickets.
                $pdo->prepare(
                    "UPDATE tickets
                     SET resolved_at = IF(status IN ('Resolved', 'Closed'), NULL, resolved_at),
                         status = IF(status IN ('Pending', 'Resolved', 'Closed'), 'Open', status)
                     WHERE id = :id AND customer_id = :customer"
                )->execute(['id' => $ticketId, 'customer' => $authorId]);
            }
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    /** Change priority; SLA deadlines follow automatically (see slaStatus). */
    public function changePriority(int $ticketId, string $priority): void
    {
        if (!isset(self::SLA_TARGETS[$priority])) {
            throw new InvalidArgumentException('Choose a valid priority.');
        }
        Database::connection()
            ->prepare('UPDATE tickets SET priority = :p WHERE id = :id')
            ->execute(['p' => $priority, 'id' => $ticketId]);
    }

    public function changeStatus(int $ticketId, string $status): void
    {
        if (!in_array($status, self::STATUSES, true)) {
            throw new InvalidArgumentException('Choose a valid status.');
        }
        Database::connection()->prepare(
            'UPDATE tickets
             SET status = :status,
                 resolved_at = CASE
                     WHEN :status2 IN (\'Resolved\', \'Closed\') THEN COALESCE(resolved_at, NOW())
                     ELSE NULL END
             WHERE id = :id'
        )->execute(['status' => $status, 'status2' => $status, 'id' => $ticketId]);
    }

    /**
     * Assign/reassign. Admins may assign anyone; agents may only
     * self-assign (or unassign), mirroring the demo's permission rules.
     */
    public function assign(int $ticketId, ?int $agentId, int $actorId, string $actorRole): void
    {
        if ($actorRole === 'Customer') {
            throw new InvalidArgumentException('Customers cannot assign tickets.');
        }
        if ($actorRole !== 'Admin' && $agentId !== null && $agentId !== $actorId) {
            throw new InvalidArgumentException('Agents can only self-assign. Ask an admin to reassign.');
        }
        Database::connection()
            ->prepare('UPDATE tickets SET agent_id = :agent WHERE id = :id')
            ->execute(['agent' => $agentId, 'id' => $ticketId]);
    }

    /** Route a ticket to the agent with the fewest active tickets. */
    public function autoAssign(int $ticketId): ?int
    {
        $stmt = Database::connection()->query(
            "SELECT u.id, COUNT(t.id) AS active
             FROM users u
             LEFT JOIN tickets t
               ON t.agent_id = u.id AND t.status IN ('Open', 'Pending')
             WHERE u.role IN ('Admin', 'Agent')
             GROUP BY u.id
             ORDER BY active ASC, u.id ASC
             LIMIT 1"
        );
        $agent = $stmt->fetch();
        if ($agent === false) {
            return null;
        }
        Database::connection()
            ->prepare('UPDATE tickets SET agent_id = :agent WHERE id = :id')
            ->execute(['agent' => (int) $agent['id'], 'id' => $ticketId]);
        return (int) $agent['id'];
    }

    /**
     * SLA deadlines and breach flags for a ticket row.
     * Deadlines are computed from created_at + the priority's targets,
     * so they always reflect the ticket's current priority.
     */
    public function slaStatus(array $ticket): array
    {
        $targets = self::SLA_TARGETS[$ticket['priority']] ?? self::SLA_TARGETS['Medium'];
        $created = strtotime((string) $ticket['created_at']);
        $result = [];

        foreach (['response' => 'first_response_at', 'resolution' => 'resolved_at'] as $type => $column) {
            $deadline = $created + $targets[$type] * 3600;
            $doneAt = !empty($ticket[$column]) ? strtotime((string) $ticket[$column]) : null;
            $result[$type] = [
                'deadline' => date('Y-m-d H:i:s', $deadline),
                'done'     => $doneAt !== null,
                'breached' => ($doneAt ?? time()) > $deadline,
                'seconds_left' => $deadline - ($doneAt ?? time()),
            ];
        }
        return $result;
    }

    /** Canned replies, with {customer}/{ticket}/{agent} placeholders. */
    public function cannedReplies(): array
    {
        return Database::connection()
            ->query('SELECT id, title, body FROM canned_replies ORDER BY title')
            ->fetchAll();
    }

    public function addCannedReply(string $title, string $body): void
    {
        if (mb_strlen(trim($title)) < 3 || mb_strlen(trim($body)) < 10) {
            throw new InvalidArgumentException('Give the template a title and at least 10 characters of text.');
        }
        Database::connection()
            ->prepare('INSERT INTO canned_replies (title, body) VALUES (:title, :body)')
            ->execute(['title' => trim($title), 'body' => trim($body)]);
    }

    public function renderCanned(string $body, string $customer, string $ticketCode, string $agent): string
    {
        return strtr($body, [
            '{customer}' => strtok($customer, ' '),
            '{ticket}'   => $ticketCode,
            '{agent}'    => $agent,
        ]);
    }

    /** Knowledge-base search; helpful votes are one per user. */
    public function searchArticles(string $query = '', string $category = ''): array
    {
        $sql = 'SELECT a.id, a.title, a.category, a.body,
                       (SELECT COUNT(*) FROM article_votes v
                         WHERE v.article_id = a.id AND v.helpful = 1) AS helpful_votes
                FROM kb_articles a WHERE 1 = 1';
        $params = [];
        if ($category !== '') {
            $sql .= ' AND a.category = :category';
            $params['category'] = $category;
        }
        if ($query !== '') {
            $sql .= ' AND (a.title LIKE :q1 OR a.body LIKE :q2)';
            $params['q1'] = $params['q2'] = "%{$query}%";
        }
        $stmt = Database::connection()->prepare($sql . ' ORDER BY helpful_votes DESC');
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function voteArticle(int $articleId, int $userId, bool $helpful): void
    {
        Database::connection()->prepare(
            'INSERT INTO article_votes (article_id, user_id, helpful)
             VALUES (:a, :u, :h)
             ON DUPLICATE KEY UPDATE helpful = VALUES(helpful)'
        )->execute(['a' => $articleId, 'u' => $userId, 'h' => $helpful ? 1 : 0]);
    }

    /** A customer's own tickets for the portal — never anyone else's. */
    public function customerTickets(int $customerId): array
    {
        $stmt = Database::connection()->prepare(
            'SELECT t.id, t.code, t.subject, t.category, t.priority, t.status,
                    t.created_at, a.name AS agent
             FROM tickets t
             LEFT JOIN users a ON a.id = t.agent_id
             WHERE t.customer_id = :customer
             ORDER BY t.created_at DESC'
        );
        $stmt->execute(['customer' => $customerId]);
        return $stmt->fetchAll();
    }

    /** Reports: volume by category/priority plus resolution performance. */
    public function reports(): array
    {
        $pdo = Database::connection();
        $byCategory = $pdo->query(
            'SELECT category, COUNT(*) AS total FROM tickets GROUP BY category'
        )->fetchAll();
        $byPriority = $pdo->query(
            "SELECT priority, COUNT(*) AS total FROM tickets
             GROUP BY priority
             ORDER BY FIELD(priority, 'Urgent', 'High', 'Medium', 'Low')"
        )->fetchAll();
        $summary = $pdo->query(
            "SELECT COUNT(*) AS total,
                    SUM(resolved_at IS NOT NULL) AS resolved,
                    AVG(TIMESTAMPDIFF(MINUTE, created_at, resolved_at)) AS avg_resolution_min
             FROM tickets"
        )->fetch();

        return [
            'by_category' => $byCategory,
            'by_priority' => $byPriority,
            'total'       => (int) $summary['total'],
            'resolved'    => (int) $summary['resolved'],
            'avg_resolution_min' => $summary['avg_resolution_min'] === null
                ? null
                : round((float) $summary['avg_resolution_min']),
        ];
    }

    /** Team list with active/resolved workload per agent. */
    public function teamWorkload(): array
    {
        return Database::connection()->query(
            "SELECT u.id, u.name, u.role,
                    SUM(t.status IN ('Open', 'Pending')) AS active_tickets,
                    SUM(t.resolved_at IS NOT NULL) AS resolved_tickets
             FROM users u
             LEFT JOIN tickets t ON t.agent_id = u.id
             WHERE u.role IN ('Admin', 'Agent')
             GROUP BY u.id, u.name, u.role
             ORDER BY active_tickets DESC"
        )->fetchAll();
    }
}
