<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateMeetupSchedulesTable extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'                    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'claim_id'              => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'meeting_point_name'    => ['type' => 'VARCHAR', 'constraint' => 150],
            'meeting_point_address' => ['type' => 'TEXT', 'null' => true],
            'latitude'              => ['type' => 'DECIMAL', 'constraint' => '10,8', 'null' => true],
            'longitude'             => ['type' => 'DECIMAL', 'constraint' => '11,8', 'null' => true],
            'scheduled_at'          => ['type' => 'DATETIME'],
            'status'                => ['type' => 'ENUM', 'constraint' => ['proposed', 'confirmed', 'rescheduled'], 'default' => 'proposed'],
            'created_at'            => ['type' => 'DATETIME', 'null' => true],
            'updated_at'            => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('claim_id', 'claims', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('meetup_schedules');
    }

    public function down()
    {
        $this->forge->dropTable('meetup_schedules');
    }
}