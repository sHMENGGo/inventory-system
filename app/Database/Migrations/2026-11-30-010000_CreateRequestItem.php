<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use CodeIgniter\Database\RawSql;

/**
 * A request can now carry several items: each line lives in request_item,
 * and the old request.item_id / request.quantity columns are dropped after
 * their values are copied over (one line per existing request).
 */
class CreateRequestItem extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => [
                'type'    => 'UUID',
                'default' => new RawSql('gen_random_uuid()'),
            ],
            'request_id' => [
                'type' => 'UUID',
            ],
            'item_id' => [
                'type' => 'UUID',
            ],
            'quantity' => [
                'type'       => 'INT',
                'constraint' => 11,
            ],
            'created_at' => [
                'type'    => 'DATETIME',
                'null'    => true,
            ],
            'updated_at' => [
                'type'    => 'DATETIME',
                'null'    => true,
            ],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addKey('request_id');
        $this->forge->addKey('item_id');
        $this->forge->addForeignKey('request_id', 'request', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('item_id', 'item', 'id');
        $this->forge->createTable('request_item');

        // Carry the existing single-item requests over as one-line requests.
        $this->db->query('
            INSERT INTO request_item (request_id, item_id, quantity, created_at, updated_at)
            SELECT id, item_id, quantity, created_at, updated_at FROM request
        ');

        $this->forge->dropColumn('request', ['item_id', 'quantity']);
    }

    public function down()
    {
        $this->forge->addColumn('request', [
            'item_id' => [
                'type' => 'UUID',
                'null' => true,
            ],
            'quantity' => [
                'type'       => 'INT',
                'constraint' => 11,
                'null'       => true,
            ],
        ]);

        // Only the first line of a request can survive the downgrade.
        $this->db->query('
            UPDATE request r
               SET item_id = sub.item_id,
                   quantity = sub.quantity
              FROM (
                    SELECT DISTINCT ON (request_id) request_id, item_id, quantity
                      FROM request_item
                     ORDER BY request_id, id
                   ) sub
             WHERE sub.request_id = r.id
        ');

        $this->db->query('DELETE FROM request WHERE item_id IS NULL');

        $this->db->query('ALTER TABLE request ALTER COLUMN item_id SET NOT NULL');
        $this->db->query('ALTER TABLE request ALTER COLUMN quantity SET NOT NULL');

        $this->forge->dropTable('request_item');
    }
}
