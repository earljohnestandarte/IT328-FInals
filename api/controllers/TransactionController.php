<?php

require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../models/TransactionModel.php';

function getPayPalAccessToken(string $paypalClientId, string $paypalSecret, string $paypalSandboxUrl): ?string
{
    $ch = curl_init($paypalSandboxUrl . '/v1/oauth2/token');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_USERPWD, $paypalClientId . ':' . $paypalSecret);
    curl_setopt($ch, CURLOPT_POSTFIELDS, 'grant_type=client_credentials');
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/x-www-form-urlencoded']);

    $response = curl_exec($ch);
    $tokenData = json_decode($response, true);

    return $tokenData['access_token'] ?? null;
}

function capturePayPalOrderRequest(string $orderId, string $accessToken, string $paypalSandboxUrl): array
{
    $ch = curl_init($paypalSandboxUrl . '/v2/checkout/orders/' . urlencode($orderId) . '/capture');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, '{}');
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Authorization: Bearer ' . $accessToken,
    ]);

    $response = curl_exec($ch);
    return json_decode($response, true) ?: [];
}

function extractPayPalPayerEmail(array $captureResponse): ?string
{
    return $captureResponse['payer']['email_address'] ?? null;
}

function extractPayPalAmount(array $captureResponse): float
{
    return floatval($captureResponse['purchase_units'][0]['payments']['captures'][0]['amount']['value'] ?? 0);
}

function extractPayPalCurrency(array $captureResponse): string
{
    return $captureResponse['purchase_units'][0]['payments']['captures'][0]['amount']['currency_code'] ?? 'PHP';
}

function capturePayPalTransaction(string $orderId, int $userId, $transactionModel, string $paypalClientId, string $paypalSecret, string $paypalSandboxUrl): array
{
    if (empty($orderId) || empty($userId)) {
        return ['success' => false, 'message' => 'Missing order ID or user ID'];
    }

    $accessToken = getPayPalAccessToken($paypalClientId, $paypalSecret, $paypalSandboxUrl);
    if (!$accessToken) {
        return ['success' => false, 'message' => 'Unable to retrieve PayPal access token'];
    }

    $captureResponse = capturePayPalOrderRequest($orderId, $accessToken, $paypalSandboxUrl);

    if (!isset($captureResponse['status']) || $captureResponse['status'] !== 'COMPLETED') {
        return [
            'success' => false,
            'message' => 'Payment capture failed: ' . ($captureResponse['message'] ?? 'Unknown PayPal error')
        ];
    }

    $payerEmail = extractPayPalPayerEmail($captureResponse);
    $amount = extractPayPalAmount($captureResponse);
    $currency = extractPayPalCurrency($captureResponse);
    $transactionId = $captureResponse['id'] ?? $orderId;

    $transactionData = [
        'user_id' => $userId,
        'paypal_order_id' => $orderId,
        'paypal_transaction_id' => $transactionId,
        'amount' => $amount,
        'currency' => $currency,
        'status' => $captureResponse['status'],
        'payer_email' => $payerEmail,
    ];

    $saved = $transactionModel->createTransaction($transactionData);
    if (!$saved) {
        return ['success' => false, 'message' => 'Payment was captured but failed to save transaction'];
    }

    return ['success' => true, 'capture' => $captureResponse, 'transaction' => $transactionData];
}
