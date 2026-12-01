<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateClaimsTable extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'                 => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'item_id'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'claimer_id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'claim_type'         => ['type' => 'ENUM', 'constraint' => ['hibah', 'tukar'], 'default' => 'hibah'],
            'barter_offer_title' => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'barter_offer_photo' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'notes'              => ['type' => 'TEXT', 'null' => true],
            'status'             => ['type' => 'ENUM', 'constraint' => ['pending', 'accepted', 'rejected', 'cancelled'], 'default' => 'pending'],
            'created_at'         => ['type' => 'DATETIME', 'null' => true],
            'updated_at'         => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('item_id', 'items', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('claimer_id', 'users', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('claims');
    }

    public function down()
    {
        $this->forge->dropTable('claims');
    }
}