<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * Cloudinary credentials, read from the CLOUDINARY block in .env.
 *
 * The folder is the Media Library path where every item photo lands:
 * Home > Inventory > ItemPhoto.
 */
class Cloudinary extends BaseConfig
{
    public string $cloudName = '';
    public string $apiKey = '';
    public string $apiSecret = '';

    /**
     * Media Library path under "Home".
     */
    public string $folder = 'Inventory/ItemPhoto';

    /**
     * Uploads larger than this (in KB) are rejected before they leave PHP.
     */
    public int $maxSizeKilobytes = 2048;

    /**
     * CA bundle used to verify Cloudinary's certificate. Many local PHP
     * builds ship without a CA list (curl.cainfo/openssl.cafile empty),
     * which makes signed uploads fail with "cURL error 60".
     * Point cloudinary.caBundle somewhere else to override.
     */
    public string $caBundle = '';

    public function __construct()
    {
        parent::__construct();

        // Support both CI4-style keys (cloudinary.apiKey) and the upper-case
        // names that are convenient to manage in Render/hosting dashboards.
        $this->cloudName        = (string) env('CLOUDINARY_CLOUD_NAME', env('cloudinary.cloudName', $this->cloudName));
        $this->apiKey           = (string) env('CLOUDINARY_API_KEY', env('cloudinary.apiKey', $this->apiKey));
        $this->apiSecret        = (string) env('CLOUDINARY_API_SECRET', env('cloudinary.apiSecret', $this->apiSecret));
        $this->folder           = (string) env('CLOUDINARY_FOLDER', env('cloudinary.folder', $this->folder));
        $this->maxSizeKilobytes = (int) env('CLOUDINARY_MAX_SIZE_KB', env('cloudinary.maxSizeKilobytes', $this->maxSizeKilobytes));
        $this->caBundle         = (string) env('CLOUDINARY_CA_BUNDLE', env('cloudinary.caBundle', $this->caBundle));

        if ($this->caBundle === '' && is_file(ROOTPATH . 'writable/cacert.pem')) {
            $this->caBundle = ROOTPATH . 'writable/cacert.pem';
        }
    }
}
