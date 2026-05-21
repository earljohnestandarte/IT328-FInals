<?php

namespace Api\Services;

class LoginAttemptService
{
    private $storePath;
    private $maxAttempts;
    private $lockSeconds;

    public function __construct(?string $storePath = null, int $maxAttempts = 5, int $lockSeconds = 900)
    {
        $this->storePath = $storePath ?: sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'oauth_login_attempts.json';
        $this->maxAttempts = $maxAttempts;
        $this->lockSeconds = $lockSeconds;
    }

    public function getLockMessage(string $email): ?string
    {
        $attempts = $this->readAttempts();
        $key = $this->getKey($email);
        $record = $attempts[$key] ?? null;

        if (!$record || empty($record['locked_until'])) {
            return null;
        }

        if ($record['locked_until'] <= time()) {
            unset($attempts[$key]);
            $this->writeAttempts($attempts);
            return null;
        }

        $minutes = (int)ceil(($record['locked_until'] - time()) / 60);
        return 'Too many failed login attempts. Please try again in ' . $minutes . ' minute(s).';
    }

    public function recordFailure(string $email): void
    {
        $attempts = $this->readAttempts();
        $key = $this->getKey($email);
        $record = $attempts[$key] ?? ['count' => 0, 'locked_until' => null];
        $record['count'] = (int)$record['count'] + 1;

        if ($record['count'] >= $this->maxAttempts) {
            $record['locked_until'] = time() + $this->lockSeconds;
        }

        $attempts[$key] = $record;
        $this->writeAttempts($attempts);
    }

    public function clear(string $email): void
    {
        $attempts = $this->readAttempts();
        unset($attempts[$this->getKey($email)]);
        $this->writeAttempts($attempts);
    }

    private function getKey(string $email): string
    {
        $ipAddress = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        return hash('sha256', strtolower(trim($email)) . '|' . $ipAddress);
    }

    private function readAttempts(): array
    {
        if (!is_file($this->storePath)) {
            return [];
        }

        $data = json_decode((string)file_get_contents($this->storePath), true);
        return is_array($data) ? $data : [];
    }

    private function writeAttempts(array $attempts): void
    {
        file_put_contents($this->storePath, json_encode($attempts));
    }
}
