<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddSeoFieldsToBlogsTable extends Migration
{
    public function up()
    {
        if (!$this->db->tableExists('blogs')) {
            return;
        }

        $fields = [
            'page_title' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
                'after'      => 'title',
            ],
            'meta_keywords' => [
                'type'  => 'TEXT',
                'null'  => true,
                'after' => 'page_title',
            ],
            'meta_description' => [
                'type'  => 'TEXT',
                'null'  => true,
                'after' => 'meta_keywords',
            ],
            'disclaimer' => [
                'type'  => 'TEXT',
                'null'  => true,
                'after' => 'meta_description',
            ],
            'og_title' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
                'after'      => 'disclaimer',
            ],
            'og_description' => [
                'type'  => 'TEXT',
                'null'  => true,
                'after' => 'og_title',
            ],
            'og_image' => [
                'type'       => 'VARCHAR',
                'constraint' => 500,
                'null'       => true,
                'after'      => 'og_description',
            ],
            'canonical_url' => [
                'type'       => 'VARCHAR',
                'constraint' => 500,
                'null'       => true,
                'after'      => 'og_image',
            ],
            'meta_robots' => [
                'type'       => 'VARCHAR',
                'constraint' => 60,
                'default'    => 'index, follow',
                'null'       => false,
                'after'      => 'canonical_url',
            ],
            'publish_status' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'default'    => 'published',
                'null'       => false,
                'after'      => 'status',
            ],
            'published_at' => [
                'type'  => 'DATETIME',
                'null'  => true,
                'after' => 'publish_status',
            ],
        ];

        $toAdd = [];
        foreach ($fields as $col => $def) {
            if (!$this->db->fieldExists($col, 'blogs')) {
                $toAdd[$col] = $def;
            }
        }

        if (!empty($toAdd)) {
            $this->forge->addColumn('blogs', $toAdd);
        }
    }

    public function down()
    {
        if (!$this->db->tableExists('blogs')) {
            return;
        }

        $cols = [
            'page_title',
            'meta_keywords',
            'meta_description',
            'disclaimer',
            'og_title',
            'og_description',
            'og_image',
            'canonical_url',
            'meta_robots',
            'publish_status',
            'published_at',
        ];

        foreach ($cols as $col) {
            if ($this->db->fieldExists($col, 'blogs')) {
                $this->forge->dropColumn('blogs', $col);
            }
        }
    }
}
