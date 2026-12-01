<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Cloudinary-backed item photos: the delivery URL plus the public id used
 * to destroy the asset when the item (or its photo) is deleted.
 */
class AddImageToItem extends Migration
{
    public function up()
    {
        $this->forge->addColumn('item', [
            'image_url' => [
                'type'       => 'VARCHAR',
                'constraint' => 500,
                'null'       => true,
            ],
            'image_public_id' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('item', ['image_url', 'image_public_id']);
    }
}
