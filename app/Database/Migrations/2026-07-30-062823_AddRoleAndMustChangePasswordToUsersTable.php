<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddRoleAndMustChangePasswordToUsersTable extends Migration
{
    public function up()
    {
        $this->forge->addColumn('users', [
            'role' => [
                'type'       => 'VARCHAR',
                'constraint' => '20',
                'default'    => 'user', // 'superadmin', 'admin', 'user'
            ],
            'must_change_password' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 0,
            ]
        ]);
    }

    public function down()
    {
        if ($this->db->DBDriver !== 'SQLite3') {
            $this->forge->dropColumn('users', 'role');
            $this->forge->dropColumn('users', 'must_change_password');
        }
    }
}
