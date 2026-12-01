<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateTransactionsTable extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'                    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'claim_id'              => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'item_id'               => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'donor_id'              => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'receiver_id'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'status'                => ['type' => 'ENUM', 'constraint' => ['completed', 'cancelled'], 'default' => 'completed'],
            'donor_confirmed_at'    => ['type' => 'DATETIME', 'null' => true],
            'receiver_confirmed_at' => ['type' => 'DATETIME', 'null' => true],
            'completed_at'          => ['type' => 'DATETIME', 'null' => true],
            'created_at'            => ['type' => 'DATETIME', 'null' => true],
            'updated_at'            => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('claim_id', 'claims', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('item_id', 'items', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('donor_id', 'users', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('receiver_id', 'users', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('transactions');
    }

    public function down()
    {
        $this->forge->dropTable('transactions');
    }
}