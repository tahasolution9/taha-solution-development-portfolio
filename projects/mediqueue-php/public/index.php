<?php
declare(strict_types=1);

/** MediQueue front controller — tiny router with CSRF protection. */
session_start();
require_once __DIR__ . '/../src/AppointmentService.php';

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

$service = new AppointmentService();
$route   = $_GET['route'] ?? 'doctors';

match ($route) {
    'doctors' => (function () use ($service) {
        $doctors = $service->searchDoctors($_GET['q'] ?? '', $_GET['specialty'] ?? '');
        header('Content-Type: application/json');
        echo json_encode(['doctors' => $doctors]);
    })(),

    'book' => (function () use ($service) {
        requireCsrf();
        header('Content-Type: application/json');
        try {
            $token = $service->book(
                (int) $_SESSION['patient_id'],
                (int) $_POST['doctor_id'],
                $_POST['date'],
                $_POST['slot'],
                trim($_POST['reason'] ?? '')
            );
            echo json_encode(['ok' => true, 'token' => $token]);
        } catch (Throwable $e) {
            http_response_code(422);
            echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
        }
    })(),

    'cancel' => (function () use ($service) {
        requireCsrf();
        header('Content-Type: application/json');
        $ok = $service->cancel((int) $_POST['id'], (int) $_SESSION['patient_id']);
        echo json_encode(['ok' => $ok]);
    })(),

    'queue' => (function () use ($service) {
        header('Content-Type: application/json');
        echo json_encode(['queue' => $service->todaysQueue()]);
    })(),

    default => (function () {
        http_response_code(404);
        echo 'Not found';
    })(),
};
