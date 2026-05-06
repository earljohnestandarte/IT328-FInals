<?php

namespace Api\Models;

class TransactionModel
{
    private $db;

    public function __construct($connection)
    {
        $this->db = $connection;
    }

    public function createTransaction(array $data)
    {
        $sql = "INSERT INTO paypal_transactions (
            user_id,
            paypal_order_id,
            paypal_transaction_id,
            amount,
            currency,
            status,
            payer_email,
            created_at
        ) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())";

        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            return false;
        }

        $stmt->bind_param(
            'issdsss',
            $data['user_id'],
            $data['paypal_order_id'],
            $data['paypal_transaction_id'],
            $data['amount'],
            $data['currency'],
            $data['status'],
            $data['payer_email']
        );

        return $stmt->execute();
    }

    public function getLatestTransactionByUserId(int $userId)
    {
        $sql = "SELECT * FROM paypal_transactions WHERE user_id = ? ORDER BY id DESC LIMIT 1";
        $stmt = $this->db->prepare($sql);

        if (!$stmt) {
            return null;
        }

        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $result = $stmt->get_result();

        return $result->fetch_assoc() ?: null;
    }

    public function isUserPaid(int $userId): bool
    {
        $transaction = $this->getLatestTransactionByUserId($userId);
        return $transaction !== null && isset($transaction['status']) && $transaction['status'] === 'COMPLETED';
    }
}
