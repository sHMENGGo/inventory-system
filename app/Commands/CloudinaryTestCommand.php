<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use CodeIgniter\HTTP\Files\UploadedFile;

class CloudinaryTestCommand extends BaseCommand
{
    protected $group       = 'Test';
    protected $name        = 'cloudinary:test';
    protected $description = 'Uploads then deletes a tiny image on Cloudinary.';

    public function run(array $params)
    {
        $png     = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==');
        $path    = WRITEPATH . 'cloudinary-test.png';
        file_put_contents($path, $png);

        $file = new UploadedFile($path, 'cloudinary-test.png', 'image/png', strlen($png), UPLOAD_ERR_OK);

        $service = service('cloudinary');

        CLI::write('configured: ' . var_export($service->isConfigured(), true));

        $result = $service->upload($file);
        CLI::write('upload: ' . json_encode($result));

        if ($result !== null) {
            $headers = @get_headers($result['url']);
            CLI::write('fetch status: ' . (is_array($headers) ? (string) $headers[0] : 'unreachable'));
            CLI::write('destroy: ' . var_export($service->destroy($result['public_id']), true));
        }

        @unlink($path);
    }
}
