<?php

namespace App\Models;

use CodeIgniter\Database\RawSql;
use CodeIgniter\Model;

/**
 * One line of a request: an item and the quantity asked for. A request
 * holds one row here per item.
 */
class RequestItemModel extends Model
{
    protected $table            = 'request_item';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = false;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = ['request_id', 'item_id', 'quantity'];

    protected bool $allowEmptyInserts = false;
    protected bool $updateOnlyChanged = true;

    protected $beforeInsert = ['generateUuid'];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    /**
     * Every requested item for the given requests, with the item row joined
     * in, keyed by request id. Used by lists, the detail page and the
     * dashboard alike.
     *
     * @param list<string> $requestIds
     *
     * @return array<string, list<array<string, mixed>>>
     */
    public function forRequests(array $requestIds): array
    {
        $requestIds = array_values(array_unique(array_filter($requestIds)));

        if ($requestIds === []) {
            return [];
        }

        $rows = $this->select('request_item.id AS line_id, request_item.request_id, request_item.item_id,
                               request_item.quantity, item.name AS item_name, item.stock AS item_stock,
                               item.image_url AS image_url')
            ->join('item', 'item.id = request_item.item_id')
            ->whereIn('request_item.request_id', $requestIds)
            ->orderBy('request_item.created_at', 'ASC')
            ->orderBy('request_item.id', 'ASC')
            ->findAll();

        $grouped = [];

        foreach ($rows as $row) {
            $grouped[$row['request_id']][] = $row;
        }

        return $grouped;
    }

    /**
     * @return array<string, mixed>
     */
    protected function generateUuid(array $eventData): array
    {
        if (empty($eventData['data']['id'])) {
            $eventData['data']['id'] = new RawSql('gen_random_uuid()');
        }

        return $eventData;
    }
}
