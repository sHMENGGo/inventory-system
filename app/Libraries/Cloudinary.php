<?php

namespace App\Libraries;

use CodeIgniter\HTTP\Files\UploadedFile;

/**
 * Minimal Cloudinary client (signed uploads) built on cURL, so no SDK
 * dependency is needed. Every asset is filed under the configured folder,
 * i.e. Home > Inventory > ItemPhoto in the Media Library.
 */
class Cloudinary
{
    private string $cloudName;
    private string $apiKey;
    private string $apiSecret;
    private string $folder;
    private string $caBundle;

    public function __construct(?string $cloudName = null, ?string $apiKey = null, ?string $apiSecret = null, ?string $folder = null)
    {
        $config = config('Cloudinary');

        $this->cloudName = (string) ($cloudName ?? $config->cloudName);
        $this->apiKey    = (string) ($apiKey ?? $config->apiKey);
        $this->apiSecret = (string) ($apiSecret ?? $config->apiSecret);
        $this->folder    = trim((string) ($folder ?? $config->folder), '/');
        $this->caBundle  = (string) $config->caBundle;
    }

    /**
     * Is the package configured? Views/controller can use this to decide
     * whether an upload is possible at all.
     */
    public function isConfigured(): bool
    {
        return $this->cloudName !== '' && $this->apiKey !== '' && $this->apiSecret !== '';
    }

    /**
     * Upload an image into the configured folder.
     *
     * @return array{url: string, public_id: string}|null null on failure
     */
    public function upload(UploadedFile $file): ?array
    {
        if (! $this->isConfigured() || ! extension_loaded('curl')) {
            return null;
        }

        if ($file->getError() !== UPLOAD_ERR_OK || $file->getTempName() === '') {
            return null;
        }

        $params = [
            'folder'           => $this->folder,
            'timestamp'        => time(),
            'unique_filename'  => true,
        ];

        $response = $this->post('image/upload', array_merge($params, [
            'file'      => new \CURLFile($file->getTempName(), $file->getMimeType(), $file->getClientName()),
            'api_key'   => $this->apiKey,
            'signature' => $this->sign($params),
        ]));

        if (! is_array($response) || ! isset($response['secure_url'], $response['public_id'])) {
            log_message('error', 'Cloudinary upload failed: {msg}', [
                'msg' => is_array($response) ? json_encode($response) : (string) $response,
            ]);

            return null;
        }

        return [
            'url'       => (string) $response['secure_url'],
            'public_id' => (string) $response['public_id'],
        ];
    }

    /**
     * Remove a previously uploaded asset. Failures are logged, never thrown:
     * a stale image must not block deleting an item.
     */
    public function destroy(string $publicId): bool
    {
        if ($publicId === '' || ! $this->isConfigured()) {
            return false;
        }

        $params = [
            'public_id' => $publicId,
            'timestamp' => time(),
        ];

        $response = $this->post('destroy', array_merge($params, [
            'api_key'   => $this->apiKey,
            'signature' => $this->sign($params),
        ]));

        if (! is_array($response) || ($response['result'] ?? '') !== 'ok') {
            log_message('error', 'Cloudinary destroy failed for {id}: {msg}', [
                'id'  => $publicId,
                'msg' => is_array($response) ? json_encode($response) : (string) $response,
            ]);

            return false;
        }

        return true;
    }

    /**
     * Signature = sha1 of "key=value&key=value" (keys sorted, api_secret
     * appended), as required by Cloudinary's signed uploads.
     */
    private function sign(array $params): string
    {
        ksort($params);

        $pairs = [];
        foreach ($params as $key => $value) {
            $pairs[] = $key . '=' . $value;
        }

        return sha1(implode('&', $pairs) . $this->apiSecret);
    }

    /**
     * @param array<string, mixed> $fields
     *
     * @return array<string, mixed>|string Decoded JSON, or the raw/error text.
     */
    private function post(string $endpoint, array $fields)
    {
        $url = sprintf('https://api.cloudinary.com/v1_1/%s/%s', rawurlencode($this->cloudName), $endpoint);

        $ch = curl_init($url);

        $options = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $fields,
            CURLOPT_TIMEOUT        => 60,
            CURLOPT_CONNECTTIMEOUT => 15,
        ];

        // Fall back to our own CA bundle when PHP has none configured.
        if ($this->caBundle !== '' && is_file($this->caBundle)) {
            $options[CURLOPT_CAINFO] = $this->caBundle;
        }

        curl_setopt_array($ch, $options);

        $body   = curl_exec($ch);
        $errno  = curl_errno($ch);
        $error  = curl_error($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);

        if ($errno !== 0 || $body === false) {
            return 'cURL error ' . $errno . ': ' . $error;
        }

        $decoded = json_decode($body, true);

        if (! is_array($decoded)) {
            return $status >= 400 ? 'HTTP ' . $status . ': ' . mb_substr($body, 0, 500) : $body;
        }

        if ($status >= 400) {
            $decoded['http_status'] = $status;

            return $decoded;
        }

        return $decoded;
    }
}
