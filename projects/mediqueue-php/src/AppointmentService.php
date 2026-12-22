<?php
declare(strict_types=1);

require_once __DIR__ . '/Database.php';

/**
 * Core booking logic for MediQueue.
 * Prevents double-booking with a UNIQUE(doctor_id, appt_date, slot) constraint
 * plus a transactional check, so two patients can never take the same slot.
 */
final class AppointmentService
{
    public function searchDoctors(string $query = '', string $specialty = ''): array
    {
        $sql = 'SELECT id, name, specialty, fee, rating, experience_years
                FROM doctors WHERE is_active = 1';
        $params = [];
        if ($specialty !== '') { $sql .= ' AND specialty = :specialty'; $params['specialty'] = $specialty; }
        if ($query !== '')     { $sql .= ' AND name LIKE :q';           $params['q'] = "%{$query}%"; }
        $sql .= ' ORDER BY rating DESC';

        $stmt = Database::connection()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /** Slots already taken for a doctor on a date. */
    public function takenSlots(int $doctorId, string $date): array
    {
        $stmt = Database::connection()->prepare(
            "SELECT slot FROM appointments
             WHERE doctor_id = :d AND appt_date = :date AND status = 'booked'"
        );
        $stmt->execute(['d' => $doctorId, 'date' => $date]);
        return array_column($stmt->fetchAll(), 'slot');
    }

    /**
     * @throws InvalidArgumentException on validation failure
     * @throws RuntimeException         when the slot was just taken
     */
    public function book(int $patientId, int $doctorId, string $date, string $slot, string $reason = ''): string
    {
        if (strtotime($date) < strtotime('today')) {
            throw new InvalidArgumentException('Date cannot be in the past.');
        }
        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            $check = $pdo->prepare(
                "SELECT id FROM appointments
                 WHERE doctor_id = :d AND appt_date = :date AND slot = :slot AND status = 'booked'
                 FOR UPDATE"
            );
            $check->execute(['d' => $doctorId, 'date' => $date, 'slot' => $slot]);
            if ($check->fetch()) {
                throw new RuntimeException('That slot was just booked. Please pick another.');
            }
            $token = 'MQ-' . random_int(1000, 9999);
            $insert = $pdo->prepare(
                'INSERT INTO appointments (patient_id, doctor_id, appt_date, slot, reason, token)
                 VALUES (:p, :d, :date, :slot, :reason, :token)'
            );
            $insert->execute([
                'p' => $patientId, 'd' => $doctorId, 'date' => $date,
                'slot' => $slot, 'reason' => $reason, 'token' => $token,
            ]);
            $pdo->commit();
            return $token;
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    public function cancel(int $appointmentId, int $patientId): bool
    {
        // Ownership check in the WHERE clause: patients can only cancel their own.
        $stmt = Database::connection()->prepare(
            "UPDATE appointments SET status = 'cancelled'
             WHERE id = :id AND patient_id = :p AND status = 'booked'"
        );
        $stmt->execute(['id' => $appointmentId, 'p' => $patientId]);
        return $stmt->rowCount() > 0;
    }

    /** Front-desk queue for today. */
    public function todaysQueue(): array
    {
        return Database::connection()->query(
            "SELECT a.token, u.name AS patient, d.name AS doctor, a.slot, a.status
             FROM appointments a
             JOIN users u   ON u.id = a.patient_id
             JOIN doctors d ON d.id = a.doctor_id
             WHERE a.appt_date = CURDATE()
             ORDER BY a.slot"
        )->fetchAll();
    }
}
