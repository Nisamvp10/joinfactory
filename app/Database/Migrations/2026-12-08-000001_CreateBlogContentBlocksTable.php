<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateBlogContentBlocksTable extends Migration
{
    public function up()
    {
        if ($this->db->tableExists('blog_content_blocks')) {
            return;
        }

        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'blog_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'null'       => false,
            ],
            'block_type' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'default'    => 'text',
                'null'       => false,
            ],
            'content' => [
                'type' => 'LONGTEXT',
                'null' => true,
            ],
            'image_path' => [
                'type'       => 'VARCHAR',
                'constraint' => 500,
                'null'       => true,
            ],
            'sort_order' => [
                'type'       => 'INT',
                'constraint' => 11,
                'default'    => 0,
                'null'       => false,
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
        $this->forge->addKey(['blog_id', 'sort_order'], false, false, 'idx_blog_sort');
        $this->forge->createTable('blog_content_blocks', true);
    }

    public function down()
    {
        $this->forge->dropTable('blog_content_blocks', true);
    }
}
