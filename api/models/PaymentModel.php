<?php

namespace Api\Models;

class PaymentModel
{
    private $db;

    private $defaultDues = [
        ['due_type' => 'Prelim', 'amount' => 1500.00, 'month' => '06', 'day' => '15'],
        ['due_type' => 'Midterm', 'amount' => 1500.00, 'month' => '08', 'day' => '15'],
        ['due_type' => 'Finals', 'amount' => 1500.00, 'month' => '10', 'day' => '15'],
    ];

    public function __construct($connection)
    {
        $this->db = $connection;
    }

    public function ensureDefaultDues(int $userId): void
    {
        $year = date('Y');

        foreach ($this->defaultDues as $due) {
            $dueType = $due['due_type'];
            $amount = $due['amount'];
            $dueDate = $year . '-' . $due['month'] . '-' . $due['day'];
            $sql = "INSERT IGNORE INTO payment (user_id, due_type, amount, due_date, payment_status)
                    VALUES (?, ?, ?, ?, 'Pending')";
            $stmt = $this->db->prepare($sql);
            if (!$stmt) {
                throw new \Exception('Payment table is not available: ' . $this->db->error);
            }

            $stmt->bind_param('isds', $userId, $dueType, $amount, $dueDate);
            $stmt->execute();
        }
    }

    public function getPaymentsByUserId(int $userId): array
    {
        $this->ensureDefaultDues($userId);

        $sql = "SELECT id, user_id, due_type, amount, payment_status, transaction_id,
                       paypal_payer_id, paypal_payment_id, payment_date, due_date,
                       paid_date, notes, created_at, updated_at
                FROM payment
                WHERE user_id = ?
                ORDER BY FIELD(due_type, 'Prelim', 'Midterm', 'Finals')";
        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            throw new \Exception('Unable to load payments: ' . $this->db->error);
        }

        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $result = $stmt->get_result();

        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public function getPaymentById(int $paymentId, int $userId): ?array
    {
        $sql = "SELECT * FROM payment WHERE id = ? AND user_id = ? LIMIT 1";
        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            throw new \Exception('Unable to load payment: ' . $this->db->error);
        }

        $stmt->bind_param('ii', $paymentId, $userId);
        $stmt->execute();
        $result = $stmt->get_result();

        return $result->fetch_assoc() ?: null;
    }

    public function updatePaymentStatus(int $paymentId, int $userId, string $status, ?string $transactionId = null, ?string $payerId = null, ?string $paymentIdFromPayPal = null): bool
    {
        if ($status === 'Paid') {
            $sql = "UPDATE payment
                    SET payment_status = 'Paid',
                        paid_date = NOW(),
                        payment_date = NOW(),
                        transaction_id = ?,
                        paypal_payer_id = ?,
                        paypal_payment_id = ?
                    WHERE id = ? AND user_id = ?";
            $stmt = $this->db->prepare($sql);
            if (!$stmt) {
                throw new \Exception('Unable to update payment: ' . $this->db->error);
            }

            $stmt->bind_param('sssii', $transactionId, $payerId, $paymentIdFromPayPal, $paymentId, $userId);
            return $stmt->execute();
        }

        $sql = "UPDATE payment SET payment_status = ? WHERE id = ? AND user_id = ?";
        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            throw new \Exception('Unable to update payment: ' . $this->db->error);
        }

        $stmt->bind_param('sii', $status, $paymentId, $userId);
        return $stmt->execute();
    }

    public function addLog(int $paymentId, int $userId, string $action, ?string $statusBefore, ?string $statusAfter, ?string $paypalResponse): bool
    {
        $sql = "INSERT INTO payment_log (payment_id, user_id, action, status_before, status_after, paypal_response)
                VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            throw new \Exception('Unable to add payment log: ' . $this->db->error);
        }

        $stmt->bind_param('iissss', $paymentId, $userId, $action, $statusBefore, $statusAfter, $paypalResponse);
        return $stmt->execute();
    }

    public function updateNotes(int $paymentId, int $userId, ?string $notes): bool
    {
        $sql = "UPDATE payment SET notes = ? WHERE id = ? AND user_id = ?";
        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            throw new \Exception('Unable to update payment notes: ' . $this->db->error);
        }

        $stmt->bind_param('sii', $notes, $paymentId, $userId);
        return $stmt->execute();
    }

    public function getLogsByUserId(int $userId): array
    {
        $sql = "SELECT payment_log.id, payment_log.payment_id, payment_log.user_id,
                       payment_log.action, payment_log.status_before, payment_log.status_after,
                       payment_log.paypal_response, payment_log.created_at, payment.due_type
                FROM payment_log
                INNER JOIN payment ON payment.id = payment_log.payment_id
                WHERE payment_log.user_id = ?
                ORDER BY payment_log.created_at DESC, payment_log.id DESC";
        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            throw new \Exception('Unable to load payment history: ' . $this->db->error);
        }

        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $result = $stmt->get_result();

        return $result->fetch_all(MYSQLI_ASSOC);
    }
}
