<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * Global request rate limiting.
 *
 * Applied to every web request so both read and write traffic are throttled.
 */
class RateLimit extends BaseConfig
{
    /**
     * Maximum read requests (GET, HEAD, OPTIONS) per IP within the window.
     */
    public int $readMaxAttempts = 120;

    /**
     * Read window in seconds.
     */
    public int $readWindowSeconds = 60;

    /**
     * Maximum write requests (POST, PUT, PATCH, DELETE) per IP within the window.
     */
    public int $writeMaxAttempts = 60;

    /**
     * Write window in seconds.
     */
    public int $writeWindowSeconds = 60;

    public function __construct()
    {
        parent::__construct();

        $this->readMaxAttempts = $this->envInt(
            ['rateLimit.readMaxAttempts', 'rateLimit_readMaxAttempts'],
            $this->readMaxAttempts,
        );
        $this->readWindowSeconds = $this->envInt(
            ['rateLimit.readWindowSeconds', 'rateLimit_readWindowSeconds'],
            $this->readWindowSeconds,
        );
        $this->writeMaxAttempts = $this->envInt(
            ['rateLimit.writeMaxAttempts', 'rateLimit_writeMaxAttempts'],
            $this->writeMaxAttempts,
        );
        $this->writeWindowSeconds = $this->envInt(
            ['rateLimit.writeWindowSeconds', 'rateLimit_writeWindowSeconds'],
            $this->writeWindowSeconds,
        );
    }

    /**
     * @param list<string> $keys
     */
    private function envInt(array $keys, int $default): int
    {
        foreach ($keys as $key) {
            $value = env($key);

            if ($value !== null && $value !== '' && is_numeric($value)) {
                return max(1, (int) $value);
            }
        }

        return $default;
    }
}
