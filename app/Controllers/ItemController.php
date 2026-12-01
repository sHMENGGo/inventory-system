<?php

namespace App\Controllers;

use App\Models\ItemModel;
use App\Models\RequestItemModel;
use CodeIgniter\HTTP\Files\UploadedFile;
use CodeIgniter\HTTP\ResponseInterface;

class ItemController extends BaseController
{
    /**
     * Only raster formats are accepted. SVG is deliberately excluded because
     * it can carry active content.
     */
    private const ALLOWED_IMAGE_TYPES = [
        IMAGETYPE_JPEG => 'image/jpeg',
        IMAGETYPE_PNG  => 'image/png',
        IMAGETYPE_GIF  => 'image/gif',
        IMAGETYPE_WEBP => 'image/webp',
    ];

    private ItemModel $itemModel;

    public function __construct()
    {
        $this->itemModel = new ItemModel();
    }

    public function index(): string
    {
        $q     = trim((string) ($this->request->getGet('q') ?? ''));
        $v     = $this->cacheVersion('items');
        $role  = $this->isAdmin() ? 'a' : 'u';
        $key   = 'items.v' . $v . '.index.' . $role . '.' . md5($q);

        $items = $this->rememberCache($key, 120, function () use ($q): array {
            $builder = $this->itemModel->orderBy('name', 'ASC');

            if ($q !== '') {
                $builder->groupStart()
                    ->like('name', $q, 'both', null, true)
                    ->orLike('description', $q, 'both', null, true)
                    ->groupEnd();
            }

            return $builder->findAll();
        });

        $data = [
            'items' => $items,
            'q'     => $q,
        ];

        // The search box asks for just the results card, so the page
        // itself never has to reload.
        if ($this->request->getGet('ajax') !== null) {
            return view('items/_results', $data);
        }

        return view('items/index', $data);
    }

    /**
     * Single item page, with the photo shown large.
     */
    public function show($id = null): ResponseInterface|string
    {
        if (! $this->isUuid($id)) {
            return redirect()->to('/items')->with('error', 'Item not found.');
        }

        $key  = 'items.v' . $this->cacheVersion('items') . '.show.' . $id;
        $item = $this->rememberCache($key, 120, fn (): ?array => $this->itemModel->find($id));

        if ($item === null) {
            return redirect()->to('/items')->with('error', 'Item not found.');
        }

        return view('items/show', [
            'item' => $item,
        ]);
    }

    public function create(): string
    {
        return view('items/form', [
            'item'   => null,
            'action' => site_url('items'),
        ]);
    }

    public function store(): ResponseInterface
    {
        $rules = [
            'name'        => 'required|max_length[100]',
            'stock'       => 'required|integer|greater_than_equal_to[0]',
            'description' => 'permit_empty|max_length[1000]',
        ];

        $errors = $this->validate($rules) ? [] : $this->validator->getErrors();

        if (($imageError = $this->imageValidationError()) !== null) {
            $errors['image'] = $imageError;
        }

        if ($errors !== []) {
            return redirect()->back()->withInput()->with('errors', $errors);
        }

        $image = $this->uploadItemImage();

        if ($image === null && $this->imageFile() !== null) {
            return redirect()->back()->withInput()->with('error', 'The photo could not be uploaded. Please try again.');
        }

        $data = [
            'id'          => $this->uuid(),
            'name'        => trim((string) $this->request->getPost('name')),
            'stock'       => (int) $this->request->getPost('stock'),
            'description' => trim((string) $this->request->getPost('description')),
        ];

        if ($image !== null) {
            $data['image_url']        = $image['url'];
            $data['image_public_id']  = $image['public_id'];
        }

        $inserted = $this->itemModel->insert($data);

        if ($inserted === false) {
            if ($image !== null) {
                service('cloudinary')->destroy($image['public_id']);
            }

            return redirect()->back()->withInput()->with('error', 'Could not create the item.');
        }

        $this->invalidateItemCaches();

        return redirect()->to('/items')->with('message', 'Item created.');
    }

    public function edit($id = null): ResponseInterface|string
    {
        if (! $this->isUuid($id)) {
            return redirect()->to('/items')->with('error', 'Item not found.');
        }

        $item = $this->itemModel->find($id);

        if ($item === null) {
            return redirect()->to('/items')->with('error', 'Item not found.');
        }

        return view('items/form', [
            'item'   => $item,
            'action' => site_url('items/' . $item['id']),
        ]);
    }

    public function update($id = null): ResponseInterface
    {
        if (! $this->isUuid($id)) {
            return redirect()->to('/items')->with('error', 'Item not found.');
        }

        $item = $this->itemModel->find($id);

        if ($item === null) {
            return redirect()->to('/items')->with('error', 'Item not found.');
        }

        $rules = [
            'name'        => 'required|max_length[100]',
            'stock'       => 'required|integer|greater_than_equal_to[0]',
            'description' => 'permit_empty|max_length[1000]',
        ];

        $errors = $this->validate($rules) ? [] : $this->validator->getErrors();

        if (($imageError = $this->imageValidationError()) !== null) {
            $errors['image'] = $imageError;
        }

        if ($errors !== []) {
            return redirect()->back()->withInput()->with('errors', $errors);
        }

        $removeImage = $this->request->getPost('remove_image') !== null;

        $image = $removeImage ? null : $this->uploadItemImage();

        if (! $removeImage && $image === null && $this->imageFile() !== null) {
            return redirect()->back()->withInput()->with('error', 'The photo could not be uploaded. Please try again.');
        }

        $data = [
            'name'        => trim((string) $this->request->getPost('name')),
            'stock'       => (int) $this->request->getPost('stock'),
            'description' => trim((string) $this->request->getPost('description')),
        ];

        if ($removeImage) {
            $data['image_url']       = null;
            $data['image_public_id'] = null;
        } elseif ($image !== null) {
            $data['image_url']       = $image['url'];
            $data['image_public_id'] = $image['public_id'];
        }

        $updated = $this->itemModel->update($id, $data);

        if (! $updated) {
            if ($image !== null) {
                service('cloudinary')->destroy($image['public_id']);
            }

            return redirect()->back()->withInput()->with('error', 'Could not update the item.');
        }

        // The stored photo was replaced or removed: drop the old asset last,
        // so a failure here never loses the new one.
        $oldPublicId = (string) ($item['image_public_id'] ?? '');

        if ($oldPublicId !== '' && ($removeImage || $image !== null)) {
            service('cloudinary')->destroy($oldPublicId);
        }

        $this->invalidateItemCaches();

        return redirect()->to('/items')->with('message', 'Item updated.');
    }

    public function delete($id = null): ResponseInterface
    {
        if (! $this->isUuid($id)) {
            return redirect()->to('/items')->with('error', 'Item not found.');
        }

        $item = $this->itemModel->find($id);

        if ($item === null) {
            return redirect()->to('/items')->with('error', 'Item not found.');
        }

        $requestCount = (new RequestItemModel())->where('item_id', $id)->countAllResults();

        if ($requestCount > 0) {
            return redirect()
                ->to('/items')
                ->with('error', 'This item has requests and cannot be deleted.');
        }

        if (! $this->itemModel->delete($id)) {
            return redirect()->to('/items')->with('error', 'Could not delete the item.');
        }

        $publicId = (string) ($item['image_public_id'] ?? '');

        if ($publicId !== '') {
            service('cloudinary')->destroy($publicId);
        }

        $this->invalidateItemCaches();

        return redirect()->to('/items')->with('message', 'Item deleted.');
    }

    /**
     * The photo field, or null when the visitor did not pick a file.
     */
    private function imageFile(): ?UploadedFile
    {
        $file = $this->request->getFile('image');

        if ($file === null || $file->getError() === UPLOAD_ERR_NO_FILE) {
            return null;
        }

        return $file;
    }

    /**
     * File rules cannot come from $this->validate(): CI4's validator only
     * sees POST/GET variables, never $_FILES, so the image is checked here.
     * Null means "no file, or the file is fine".
     */
    private function imageValidationError(): ?string
    {
        $file = $this->imageFile();

        if ($file === null) {
            return null;
        }

        if ($file->getError() !== UPLOAD_ERR_OK || ! $file->isValid()) {
            return 'The photo could not be uploaded. Check the server upload limits and try again.';
        }

        $mime = strtolower((string) $file->getMimeType());

        if (! in_array($mime, self::ALLOWED_IMAGE_TYPES, true)) {
            return 'The photo must be a JPG, PNG, GIF or WEBP image.';
        }

        $imageInfo = @getimagesize($file->getTempName());

        if ($imageInfo === false || ! array_key_exists($imageInfo[2], self::ALLOWED_IMAGE_TYPES)) {
            return 'The photo does not appear to be a valid image.';
        }

        $maxKilobytes = config('Cloudinary')->maxSizeKilobytes;

        if ($file->getSize() > $maxKilobytes * 1024) {
            return 'The photo must be ' . number_format($maxKilobytes / 1024, 1) . ' MB or smaller.';
        }

        return null;
    }

    /**
     * Push the photo to Cloudinary, or null when there is nothing to upload.
     *
     * @return array{url: string, public_id: string}|null
     */
    private function uploadItemImage(): ?array
    {
        $file = $this->imageFile();

        if ($file === null) {
            return null;
        }

        return service('cloudinary')->upload($file);
    }
}
