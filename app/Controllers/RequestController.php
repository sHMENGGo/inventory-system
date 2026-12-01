<?php

namespace App\Controllers;

use App\Models\ItemModel;
use App\Models\RequestCommentModel;
use App\Models\RequestItemModel;
use App\Models\RequestModel;
use CodeIgniter\HTTP\ResponseInterface;

class RequestController extends BaseController
{
    private const STATUSES = ['pending', 'approved', 'received', 'rejected'];

    private RequestModel $requestModel;
    private RequestItemModel $lineModel;
    private ItemModel $itemModel;
    private RequestCommentModel $commentModel;

    public function __construct()
    {
        $this->requestModel = new RequestModel();
        $this->lineModel    = new RequestItemModel();
        $this->itemModel    = new ItemModel();
        $this->commentModel = new RequestCommentModel();
    }

    public function index(): ResponseInterface|string
    {
        $status = (string) ($this->request->getGet('status') ?? '');

        if ($status !== '' && ! in_array($status, self::STATUSES, true)) {
            return redirect()->to('/requests')->with('error', 'Invalid status filter.');
        }

        $scope = $this->isAdmin() ? 'admin' : 'u.' . $this->currentUser()['id'];
        $key   = 'requests.v' . $this->cacheVersion('requests') . '.index.' . md5($scope . '|' . $status);

        $requests = $this->rememberCache($key, 120, function () use ($status): array {
            $builder = $this->requestModel
                ->select('request.*, user.name AS user_name')
                ->join('user', 'user.id = request.user_id');

            if (! $this->isAdmin()) {
                $builder->where('request.user_id', $this->currentUser()['id']);
            }

            if ($status !== '') {
                $builder->where('request.status', $status);
            }

            return $this->attachLines(
                $builder->orderBy('request.created_at', 'DESC')->findAll()
            );
        });

        return view('requests/index', [
            'requests' => $requests,
            'status'   => $status,
            'statuses' => self::STATUSES,
        ]);
    }

    public function create(): string
    {
        return view('requests/form', [
            'request' => null,
            'lines'   => [],
            'items'   => $this->itemModel->orderBy('name', 'ASC')->findAll(),
            'action'  => site_url('requests'),
        ]);
    }

    public function store(): ResponseInterface
    {
        ['lines' => $lines, 'errors' => $errors] = $this->readRequestedLines();

        if ($errors !== []) {
            return redirect()->back()->withInput()->with('errors', $errors);
        }

        $requestId = $this->uuid();

        $db = db_connect();
        $db->transStart();

        $inserted = $this->requestModel->insert([
            'id'      => $requestId,
            'user_id' => $this->currentUser()['id'],
            'status'  => 'pending',
        ]);

        if ($inserted !== false) {
            foreach ($lines as $itemId => $quantity) {
                if ($this->lineModel->insert([
                    'request_id' => $requestId,
                    'item_id'    => $itemId,
                    'quantity'   => $quantity,
                ]) === false) {
                    $inserted = false;
                    break;
                }
            }
        }

        $db->transComplete();

        if ($inserted === false || $db->transStatus() === false) {
            return redirect()->back()->withInput()->with('error', 'Could not create the request.');
        }

        $count = count($lines);
        $this->invalidateRequestCaches();

        return redirect()
            ->to('/requests')
            ->with('message', 'Request submitted for ' . $count . ' ' . ($count === 1 ? 'item' : 'items') . '.');
    }

    public function show($id = null): ResponseInterface|string
    {
        if (! $this->isUuid($id)) {
            return redirect()->to('/requests')->with('error', 'Request not found.');
        }

        $cacheKey = 'requests.v' . $this->cacheVersion('requests') . '.show.' . $id;
        $cached   = $this->rememberCache($cacheKey, 120, function () use ($id): ?array {
            $request = $this->findDetailed($id);

            if ($request === null) {
                return null;
            }

            $comments = $this->commentModel
                ->select('request_comment.*, user.name AS user_name, user.is_admin AS user_is_admin')
                ->join('user', 'user.id = request_comment.user_id')
                ->where('request_comment.request_id', $request['id'])
                ->orderBy('request_comment.created_at', 'ASC')
                ->findAll();

            return ['request' => $request, 'comments' => $comments];
        });

        if ($cached === null) {
            return redirect()->to('/requests')->with('error', 'Request not found.');
        }

        if (! $this->canView($cached['request'])) {
            return redirect()->to('/requests')->with('error', 'You cannot view that request.');
        }

        return view('requests/show', $cached);
    }

    public function edit($id = null): ResponseInterface|string
    {
        $request = $this->findDetailed($id);

        if ($request === null) {
            return redirect()->to('/requests')->with('error', 'Request not found.');
        }

        if ($request['user_id'] !== $this->currentUser()['id']) {
            return redirect()->to('/requests/' . $request['id'])->with('error', 'Only the requester can edit quantities.');
        }

        if ($request['status'] !== 'pending') {
            return redirect()
                ->to('/requests/' . $request['id'])
                ->with('error', 'Only pending requests can be edited.');
        }

        return view('requests/form', [
            'request' => $request,
            'lines'   => $request['lines'],
            'items'   => null,
            'action'  => site_url('requests/' . $request['id']),
        ]);
    }

    public function update($id = null): ResponseInterface
    {
        $request = $this->findDetailed($id);

        if ($request === null) {
            return redirect()->to('/requests')->with('error', 'Request not found.');
        }

        if ($request['user_id'] !== $this->currentUser()['id']) {
            return redirect()->to('/requests/' . $request['id'])->with('error', 'Only the requester can edit quantities.');
        }

        if ($request['status'] !== 'pending') {
            return redirect()
                ->to('/requests/' . $request['id'])
                ->with('error', 'Only pending requests can be edited.');
        }

        $lineIds = $this->request->getPost('line_id');
        $quantities = $this->request->getPost('quantity');

        if (! is_array($lineIds) || $lineIds === [] || ! is_array($quantities)) {
            return redirect()
                ->to('/requests/' . $request['id'] . '/edit')
                ->with('error', 'Every item needs a quantity of at least 1.');
        }

        $errors = [];
        $updates = [];

        foreach ($lineIds as $index => $lineId) {
            $lineId = (string) $lineId;
            $quantity = (int) ($quantities[$index] ?? 0);

            if (! $this->isUuid($lineId) || $quantity < 1) {
                $errors['quantity'] = 'Every item needs a quantity of at least 1.';
                continue;
            }

            if (! in_array($lineId, array_column($request['lines'], 'line_id'), true)) {
                $errors['quantity'] = 'That item is not part of this request.';
                continue;
            }

            $updates[$lineId] = $quantity;
        }

        if ($errors !== []) {
            return redirect()
                ->to('/requests/' . $request['id'] . '/edit')
                ->with('errors', $errors);
        }

        $db = db_connect();
        $db->transStart();

        foreach ($updates as $lineId => $quantity) {
            $this->lineModel->update($lineId, ['quantity' => $quantity]);
        }

        $db->transComplete();

        if ($db->transStatus() === false) {
            return redirect()
                ->to('/requests/' . $request['id'] . '/edit')
                ->with('error', 'Could not update the request.');
        }

        $this->invalidateRequestCaches();

        return redirect()->to('/requests/' . $id)->with('message', 'Request updated.');
    }

    public function delete($id = null): ResponseInterface
    {
        $request = $this->findDetailed($id);

        if ($request === null) {
            return redirect()->to('/requests')->with('error', 'Request not found.');
        }

        if (! $this->canManage($request)) {
            return redirect()->to('/requests')->with('error', 'You cannot delete that request.');
        }

        if (! $this->isAdmin() && $request['status'] !== 'pending') {
            return redirect()
                ->to('/requests/' . $request['id'])
                ->with('error', 'Only pending requests can be deleted.');
        }

        if ($request['status'] === 'received') {
            return redirect()
                ->to('/requests/' . $request['id'])
                ->with('error', 'Received requests cannot be deleted because stock was already deducted.');
        }

        if (! $this->requestModel->delete($id)) {
            return redirect()->to('/requests')->with('error', 'Could not delete the request.');
        }

        $this->invalidateRequestCaches();

        return redirect()->to('/requests')->with('message', 'Request deleted.');
    }

    public function approve($id = null): ResponseInterface
    {
        return $this->transition($id, 'pending', 'approved', 'Request approved.');
    }

    public function reject($id = null): ResponseInterface
    {
        return $this->transition($id, 'pending', 'rejected', 'Request rejected.');
    }

    public function receive($id = null): ResponseInterface
    {
        $request = $this->findDetailed($id);

        if ($request === null) {
            return redirect()->to('/requests')->with('error', 'Request not found.');
        }

        if ($request['status'] !== 'approved') {
            return redirect()
                ->to('/requests/' . $request['id'])
                ->with('error', 'Request must be approved before it can be received.');
        }

        if ($request['lines'] === []) {
            return redirect()
                ->to('/requests/' . $request['id'])
                ->with('error', 'This request has no items.');
        }

        // Every line must still have enough stock before anything is deducted.
        foreach ($request['lines'] as $line) {
            if ((int) $line['item_stock'] < (int) $line['quantity']) {
                return redirect()
                    ->to('/requests/' . $request['id'])
                    ->with('error', 'Insufficient stock for ' . $line['item_name']
                        . ' (' . $line['item_stock'] . ' available, ' . $line['quantity'] . ' needed).');
            }
        }

        $db = db_connect();
        $db->transStart();

        foreach ($request['lines'] as $line) {
            $this->itemModel->update($line['item_id'], [
                'stock' => (int) $line['item_stock'] - (int) $line['quantity'],
            ]);
        }

        $this->requestModel->update($id, ['status' => 'received']);

        $db->transComplete();

        if ($db->transStatus() === false) {
            return redirect()
                ->to('/requests/' . $id)
                ->with('error', 'Could not receive the request.');
        }

        $this->invalidateItemCaches();

        return redirect()->to('/requests/' . $id)->with('message', 'Request received and stock updated.');
    }

    public function comment($id = null): ResponseInterface
    {
        $request = $this->findDetailed($id);

        if ($request === null) {
            return redirect()->to('/requests')->with('error', 'Request not found.');
        }

        if (! $this->canView($request)) {
            return redirect()->to('/requests')->with('error', 'You cannot comment on that request.');
        }

        $rules = [
            'body' => 'required|max_length[2000]',
        ];

        if (! $this->validate($rules)) {
            return redirect()
                ->to('/requests/' . $request['id'] . '#comments')
                ->withInput()
                ->with('errors', $this->validator->getErrors());
        }

        $body = trim((string) $this->request->getPost('body'));

        if ($body === '') {
            return redirect()
                ->to('/requests/' . $request['id'] . '#comments')
                ->withInput()
                ->with('error', 'Comment cannot be empty.');
        }

        $inserted = $this->commentModel->insert([
            'request_id' => $request['id'],
            'user_id'    => $this->currentUser()['id'],
            'body'       => $body,
        ]);

        if ($inserted === false) {
            return redirect()
                ->to('/requests/' . $request['id'] . '#comments')
                ->withInput()
                ->with('error', 'Could not add comment.');
        }

        $this->invalidateRequestCaches();

        return redirect()->to('/requests/' . $request['id'] . '#comments')->with('message', 'Comment added.');
    }

    /**
     * Read item_id[] + quantity[] from the create form, merge repeated picks
     * and report anything wrong with them.
     *
     * @return array{lines: array<string, int>, errors: array<string, string>}
     */
    private function readRequestedLines(): array
    {
        $errors = [];
        $itemIds = $this->request->getPost('item_id');
        $quantities = $this->request->getPost('quantity');

        if (! is_array($itemIds)) {
            $itemIds = [];
        }
        if (! is_array($quantities)) {
            $quantities = [];
        }

        $lines = [];

        foreach ($itemIds as $index => $itemId) {
            $itemId = trim((string) $itemId);

            // Empty rows come from the picker before anything is chosen.
            if ($itemId === '') {
                continue;
            }

            if (! $this->isUuid($itemId)) {
                $errors['item_id'] = 'One of the selected items is not valid.';

                continue;
            }

            $quantity = (int) ($quantities[$index] ?? 0);

            if ($quantity < 1) {
                $errors['quantity'] = 'Every item needs a quantity of at least 1.';

                continue;
            }

            // Asking twice for the same item becomes a single, larger line.
            $lines[$itemId] = ($lines[$itemId] ?? 0) + $quantity;
        }

        if ($lines === [] && $errors === []) {
            $errors['item_id'] = 'Choose at least one item to request.';
        }

        if ($errors === []) {
            $found = $this->itemModel
                ->select('id')
                ->whereIn('id', array_keys($lines))
                ->findAll();

            if (count($found) !== count($lines)) {
                $errors['item_id'] = 'One of the selected items no longer exists.';
            }
        }

        return ['lines' => $lines, 'errors' => $errors];
    }

    /**
     * @param array<int, array<string, mixed>> $requests
     *
     * @return array<int, array<string, mixed>>
     */
    private function attachLines(array $requests): array
    {
        if ($requests === []) {
            return [];
        }

        $lines = $this->lineModel->forRequests(array_column($requests, 'id'));

        foreach ($requests as $index => $row) {
            $row['lines'] = $lines[$row['id']] ?? [];
            $requests[$index] = $row;
        }

        return $requests;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function findDetailed(mixed $id): ?array
    {
        if (! $this->isUuid($id)) {
            return null;
        }

        $request = $this->requestModel
            ->select('request.*, user.name AS user_name, user.email AS user_email')
            ->join('user', 'user.id = request.user_id')
            ->where('request.id', $id)
            ->first();

        if ($request === null) {
            return null;
        }

        $request['lines'] = $this->lineModel->forRequests([$request['id']])[$request['id']] ?? [];

        return $request;
    }

    /**
     * @param array<string, mixed> $request
     */
    private function canView(array $request): bool
    {
        return $this->isAdmin() || $request['user_id'] === $this->currentUser()['id'];
    }

    /**
     * Owners and administrators may change a request.
     *
     * @param array<string, mixed> $request
     */
    private function canManage(array $request): bool
    {
        return $this->canView($request);
    }

    private function transition(mixed $id, string $from, string $to, string $message): ResponseInterface
    {
        $request = $this->findDetailed($id);

        if ($request === null) {
            return redirect()->to('/requests')->with('error', 'Request not found.');
        }

        if ($request['status'] !== $from) {
            return redirect()
                ->to('/requests/' . $request['id'])
                ->with('error', "Request must be {$from} to become {$to}.");
        }

        if (! $this->requestModel->update($id, ['status' => $to])) {
            return redirect()
                ->to('/requests/' . $request['id'])
                ->with('error', 'Could not update the request status.');
        }

        $this->invalidateRequestCaches();

        return redirect()->to('/requests/' . $request['id'])->with('message', $message);
    }
}
