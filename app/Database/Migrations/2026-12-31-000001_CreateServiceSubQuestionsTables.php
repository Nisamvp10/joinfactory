<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateServiceSubQuestionsTables extends Migration
{
    public function up()
    {
        if (!$this->db->fieldExists('sort_order', 'variants')) {
            $this->forge->addColumn('variants', [
                'sort_order' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'default'    => 0,
                    'null'       => false,
                    'after'      => 'image',
                ],
            ]);
        }

        if (!$this->db->tableExists('service_sub_questions')) {
            $this->forge->addField([
                'id' => [
                    'type'           => 'INT',
                    'constraint'     => 11,
                    'auto_increment' => true,
                ],
                'variant_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'null'       => false,
                ],
                'title' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 500,
                    'null'       => false,
                ],
                'description' => [
                    'type' => 'LONGTEXT',
                    'null' => true,
                ],
                'sort_order' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'default'    => 0,
                    'null'       => false,
                ],
                'is_active' => [
                    'type'       => 'TINYINT',
                    'constraint' => 1,
                    'default'    => 1,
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
            $this->forge->addKey(['variant_id', 'sort_order'], false, false, 'idx_variant_sort');
            $this->forge->addForeignKey('variant_id', 'variants', 'id', 'CASCADE', 'CASCADE', 'fk_subq_variant');
            $this->forge->createTable('service_sub_questions', true, [
                'ENGINE'  => 'InnoDB',
                'CHARSET' => 'utf8mb4',
                'COLLATE' => 'utf8mb4_general_ci',
            ]);
        }

        if (!$this->db->tableExists('service_sub_question_images')) {
            $this->forge->addField([
                'id' => [
                    'type'           => 'INT',
                    'constraint'     => 11,
                    'auto_increment' => true,
                ],
                'sub_question_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'null'       => false,
                ],
                'image' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 255,
                    'null'       => false,
                ],
                'caption' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 500,
                    'null'       => true,
                ],
                'alt_text' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 255,
                    'null'       => true,
                ],
                'sort_order' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'default'    => 0,
                    'null'       => false,
                ],
                'is_active' => [
                    'type'       => 'TINYINT',
                    'constraint' => 1,
                    'default'    => 1,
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
            $this->forge->addKey(['sub_question_id', 'sort_order'], false, false, 'idx_subq_img_sort');
            $this->forge->addForeignKey('sub_question_id', 'service_sub_questions', 'id', 'CASCADE', 'CASCADE', 'fk_subqimg_subq');
            $this->forge->createTable('service_sub_question_images', true, [
                'ENGINE'  => 'InnoDB',
                'CHARSET' => 'utf8mb4',
                'COLLATE' => 'utf8mb4_general_ci',
            ]);
        }
    }

    public function down()
    {
        if ($this->db->tableExists('service_sub_question_images')) {
            $this->forge->dropTable('service_sub_question_images', true);
        }

        if ($this->db->tableExists('service_sub_questions')) {
            $this->forge->dropTable('service_sub_questions', true);
        }

        if ($this->db->fieldExists('sort_order', 'variants')) {
            $this->forge->dropColumn('variants', 'sort_order');
        }
    }
}
