<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateItemsTable extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'              => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'user_id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'title'           => ['type' => 'VARCHAR', 'constraint' => 150],
            'description'     => ['type' => 'TEXT'],
            'category'        => ['type' => 'VARCHAR', 'constraint' => 50],
            'type'            => ['type' => 'ENUM', 'constraint' => ['hibah', 'tukar'], 'default' => 'hibah'],
            'condition_label' => ['type' => 'VARCHAR', 'constraint' => 50, 'default' => 'Layak Pakai'],
            'photo_path'      => ['type' => 'VARCHAR', 'constraint' => 255],
            'area_name'       => ['type' => 'VARCHAR', 'constraint' => 100],
            'latitude'        => ['type' => 'DECIMAL', 'constraint' => '10,8'],
            'longitude'       => ['type' => 'DECIMAL', 'constraint' => '11,8'],
            'status'          => ['type' => 'ENUM', 'constraint' => ['available', 'reserved', 'completed', 'removed'], 'default' => 'available'],
            'created_at'      => ['type' => 'DATETIME', 'null' => true],
            'updated_at'      => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['status', 'latitude', 'longitude']);
        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('items');
    }

    public function down()
    {
        $this->forge->dropTable('items');
    }
}