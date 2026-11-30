<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddConversationIdToChatsTable extends Migration
{
    public function up()
    {
        $this->forge->addColumn('chats', [
            'conversation_id' => [
                'type'       => 'VARCHAR',
                'constraint' => 64,
                'null'       => true,
                'after'      => 'user_id',
            ],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('chats', 'conversation_id');
    }
}
