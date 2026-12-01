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

        $this->cloudName        = (string) env('cloudinary.cloudName', $this->cloudName);
        $this->apiKey           = (string) env('cloudinary.apiKey', $this->apiKey);
        $this->apiSecret        = (string) env('cloudinary.apiSecret', $this->apiSecret);
        $this->folder           = (string) env('cloudinary.folder', $this->folder);
        $this->maxSizeKilobytes = (int) env('cloudinary.maxSizeKilobytes', $this->maxSizeKilobytes);
        $this->caBundle         = (string) env('cloudinary.caBundle', $this->caBundle);

        if ($this->caBundle === '' && is_file(ROOTPATH . 'writable/cacert.pem')) {
            $this->caBundle = ROOTPATH . 'writable/cacert.pem';
        }
    }
}
