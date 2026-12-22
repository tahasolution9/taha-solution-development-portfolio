<?php
declare(strict_types=1);

/**
 * HelpDesk Pro front controller — tiny router with session auth,
 * role guards and CSRF protection.
 *
 * Session auth note: a login endpoint (not shown in this sample) verifies
 * credentials with password_verify() against users.password_hash, then sets
 * $_SESSION['user_id'], $_SESSION['user_name'] and $_SESSION['role']
 * ('Admin' | 'Agent' | 'Customer'). Every route below requires that
 * session; staff-only routes additionally check the role. Customers are
 * always scoped to their own tickets in TicketService queries.
 */
session_start();
require_once __DIR__ . '/../src/TicketService.php';

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

function csrfField(): string
{
    return '<input type="hidden" name="csrf" value="' . htmlspecialchars($_SESSION['csrf']) . '">';
}

function requireCsrf(): void
{
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(419);
        exit('Session expired. Please reload and try again.');
    }
}

function currentUser(): array
{
    if (empty($_SESSION['user_id'])) {
        http_response_code(401);
        header('Content-Type: application/json');
        exit(json_encode(['ok' => false, 'error' => 'Please sign in.']));
    }
    return [
        'id'   => (int) $_SESSION['user_id'],
        'name' => (string) ($_SESSION['user_name'] ?? ''),
        'role' => (string) ($_SESSION['role'] ?? 'Customer'),
    ];
}

/** @param string[] $roles */
function requireRole(array $user, array $roles): void
{
    if (!in_array($user['role'], $roles, true)) {
        http_response_code(403);
        header('Content-Type: application/json');
        exit(json_encode(['ok' => false, 'error' => 'Your role cannot do that.']));
    }
}

function jsonOut(array $data): void
{
    header('Content-Type: application/json');
    echo json_encode($data);
}

$service = new TicketService();
$route   = $_GET['route'] ?? 'dashboard';
$user    = currentUser();

try {
    match ($route) {
        // 1. Agent dashboard KPIs (staff only)
        'dashboard' => (function () use ($service, $user) {
            requireRole($user, ['Admin', 'Agent']);
            jsonOut(['kpis' => $service->dashboardKpis()]);
        })(),

        // 2 + 6 + 7. Queue with search/filters/sorting, my-tickets, SLA flags
        'queue' => (function () use ($service, $user) {
            requireRole($user, ['Admin', 'Agent']);
            jsonOut(['tickets' => $service->queue(
                trim($_GET['q'] ?? ''),
                $_GET['status'] ?? '',
                $_GET['priority'] ?? '',
                isset($_GET['mine']) ? $user['id'] : null,
                $_GET['sort'] ?? 'sla'
            )]);
        })(),

        // 3. Create ticket (validated in the service)
        'create' => (function () use ($service, $user) {
            requireCsrf();
            $customerId = $user['role'] === 'Customer'
                ? $user['id']
                : (int) ($_POST['customer_id'] ?? 0);
            $code = $service->createTicket(
                $customerId,
                $_POST['subject'] ?? '',
                $_POST['category'] ?? '',
                $_POST['priority'] ?? 'Medium',
                $_POST['description'] ?? ''
            );
            jsonOut(['ok' => true, 'code' => $code]);
        })(),

        // 4. Ticket detail + conversation thread.
        // Customers may only open their own tickets; internal notes are
        // stripped for them inside the service query.
        'ticket' => (function () use ($service, $user) {
            $ticket = $service->ticketWithThread(
                (int) ($_GET['id'] ?? 0),
                $user['role'] !== 'Customer'
            );
            if ($ticket === null
                || ($user['role'] === 'Customer' && (int) $ticket['customer_id'] !== $user['id'])) {
                http_response_code(404);
                jsonOut(['ok' => false, 'error' => 'Ticket not found.']);
                return;
            }
            jsonOut(['ticket' => $ticket]);
        })(),

        // 4 + 8. Reply (canned text is inserted client-side before posting)
        'reply' => (function () use ($service, $user) {
            requireCsrf();
            $service->reply(
                (int) ($_POST['ticket_id'] ?? 0),
                $user['id'],
                $user['role'],
                $_POST['body'] ?? '',
                !empty($_POST['internal'])
            );
            jsonOut(['ok' => true]);
        })(),

        // 5. Priority management (staff; SLA deadlines follow priority)
        'priority' => (function () use ($service, $user) {
            requireRole($user, ['Admin', 'Agent']);
            requireCsrf();
            $service->changePriority((int) ($_POST['ticket_id'] ?? 0), $_POST['priority'] ?? '');
            jsonOut(['ok' => true]);
        })(),

        'status' => (function () use ($service, $user) {
            requireRole($user, ['Admin', 'Agent']);
            requireCsrf();
            $service->changeStatus((int) ($_POST['ticket_id'] ?? 0), $_POST['status'] ?? '');
            jsonOut(['ok' => true]);
        })(),

        // 6. Assignment — admins assign anyone, agents self-assign only
        'assign' => (function () use ($service, $user) {
            requireRole($user, ['Admin', 'Agent']);
            requireCsrf();
            $agentId = ($_POST['agent_id'] ?? '') === '' ? null : (int) $_POST['agent_id'];
            $service->assign((int) ($_POST['ticket_id'] ?? 0), $agentId, $user['id'], $user['role']);
            jsonOut(['ok' => true]);
        })(),

        // 8. Canned replies: list + add your own
        'canned' => (function () use ($service, $user) {
            requireRole($user, ['Admin', 'Agent']);
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                requireCsrf();
                $service->addCannedReply($_POST['title'] ?? '', $_POST['body'] ?? '');
                jsonOut(['ok' => true]);
                return;
            }
            jsonOut(['canned' => $service->cannedReplies()]);
        })(),

        // 9. Knowledge base search + helpful vote
        'kb' => (function () use ($service) {
            jsonOut(['articles' => $service->searchArticles(
                trim($_GET['q'] ?? ''),
                $_GET['category'] ?? ''
            )]);
        })(),

        'kb-vote' => (function () use ($service, $user) {
            requireCsrf();
            $service->voteArticle(
                (int) ($_POST['article_id'] ?? 0),
                $user['id'],
                ($_POST['helpful'] ?? '') === '1'
            );
            jsonOut(['ok' => true]);
        })(),

        // 10. Customer portal — always scoped to the signed-in customer
        'portal' => (function () use ($service, $user) {
            requireRole($user, ['Customer']);
            jsonOut(['tickets' => $service->customerTickets($user['id'])]);
        })(),

        // 11. Reports (staff only)
        'reports' => (function () use ($service, $user) {
            requireRole($user, ['Admin', 'Agent']);
            jsonOut(['reports' => $service->reports()]);
        })(),

        // 12. Team workload (staff only)
        'team' => (function () use ($service, $user) {
            requireRole($user, ['Admin', 'Agent']);
            jsonOut(['team' => $service->teamWorkload()]);
        })(),

        default => (function () {
            http_response_code(404);
            echo 'Not found';
        })(),
    };
} catch (InvalidArgumentException $e) {
    http_response_code(422);
    jsonOut(['ok' => false, 'error' => $e->getMessage()]);
}
