<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Applies a global rate limit to all read and write requests.
 */
class RateLimitFilter implements FilterInterface
{
    /**
     * @param list<string>|null $arguments
     */
    public function before(RequestInterface $request, $arguments = null)
    {
        if (! $request instanceof IncomingRequest) {
            return null;
        }

        $config = config('RateLimit');
        $method = strtoupper($request->getMethod());
        $isWrite = in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true);

        $bucket   = $isWrite ? 'write' : 'read';
        $capacity = $isWrite ? $config->writeMaxAttempts : $config->readMaxAttempts;
        $seconds  = $isWrite ? $config->writeWindowSeconds : $config->readWindowSeconds;

        // Cache keys reject reserved characters such as ":", so hash the key.
        $ip  = $request->getIPAddress() ?? 'unknown';
        $key = 'ratelimit_' . $bucket . '_' . md5($ip);

        $throttler = service('throttler');

        if ($throttler->check($key, $capacity, $seconds)) {
            return null;
        }

        $retryAfter = 1;
        if (method_exists($throttler, 'getTokenTime')) {
            $retryAfter = max(1, (int) ceil($throttler->getTokenTime()));
        }

        $message = 'Too many requests. Please wait before trying again.';

        if ($request->isAJAX() || $this->expectsJson($request)) {
            return service('response')
                ->setStatusCode(429)
                ->setHeader('Retry-After', (string) $retryAfter)
                ->setJSON([
                    'status'  => 429,
                    'error'   => 'Too Many Requests',
                    'message' => $message,
                ]);
        }

        return redirect()
            ->back()
            ->with('error', $message)
            ->with('rate_limit_retry_after', $retryAfter);
    }

    /**
     * @param list<string>|null $arguments
     */
    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }

    private function expectsJson(IncomingRequest $request): bool
    {
        $accept = strtolower((string) $request->getHeaderLine('Accept'));

        return str_contains($accept, 'application/json') || str_contains($accept, '+json');
    }
}
