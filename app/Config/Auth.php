<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * Application authentication policy.
 */
class Auth extends BaseConfig
{
    /**
     * Public self-registration is convenient during development but usually
     * undesirable for a private inventory system. It is disabled in production
     * unless explicitly enabled with auth.allowRegistration = true.
     */
    public bool $allowRegistration = false;

    /**
     * Login throttling. The throttle bucket is keyed by email address and IP.
     */
    public int $loginMaxAttempts = 5;
    public int $loginWindowSeconds = 900;

    public function __construct()
    {
        parent::__construct();

        // Keep local/testing development convenient, while defaulting to a
        // closed registration policy in production. Both the dotted CI4 name
        // and the Render-friendly underscore name are honoured.
        if (
            ENVIRONMENT !== 'production'
            && env('auth.allowRegistration') === null
            && env('auth_allowRegistration') === null
        ) {
            $this->allowRegistration = true;
        }
    }
}
