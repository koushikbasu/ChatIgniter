<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateUsageLogsTable extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'identifier' => [
                'type'       => 'VARCHAR',
                'constraint' => '255',
            ],
            'is_guest' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 1,
            ],
            'query_count' => [
                'type'       => 'INT',
                'constraint' => 11,
                'default'    => 0,
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'updated_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('identifier');
        $this->forge->createTable('usage_logs');
    }

    public function down()
    {
        $this->forge->dropTable('usage_logs');
    }
}
