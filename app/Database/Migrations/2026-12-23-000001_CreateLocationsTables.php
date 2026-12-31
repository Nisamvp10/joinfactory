<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateLocationsTables extends Migration
{
    public function up()
    {
        if (!$this->db->tableExists('clinic_locations')) {
            $this->forge->addField([
                'id' => [
                    'type'           => 'INT',
                    'constraint'     => 11,
                    'unsigned'       => true,
                    'auto_increment' => true,
                ],
                'name' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 180,
                    'null'       => false,
                ],
                'city_label' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 120,
                    'null'       => false,
                ],
                'address' => [
                    'type' => 'TEXT',
                    'null' => false,
                ],
                'description' => [
                    'type' => 'TEXT',
                    'null' => true,
                ],
                'phone' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 60,
                    'null'       => true,
                ],
                'latitude' => [
                    'type'       => 'DECIMAL',
                    'constraint' => '10,7',
                    'null'       => false,
                ],
                'longitude' => [
                    'type'       => 'DECIMAL',
                    'constraint' => '10,7',
                    'null'       => false,
                ],
                'google_maps_url' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 500,
                    'null'       => true,
                ],
                'image' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 500,
                    'null'       => true,
                ],
                'is_active' => [
                    'type'       => 'TINYINT',
                    'constraint' => 1,
                    'default'    => 1,
                    'null'       => false,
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
            $this->forge->addKey(['is_active', 'sort_order'], false, false, 'idx_clinic_active_sort');
            $this->forge->createTable('clinic_locations', true);
        }

        if (!$this->db->tableExists('starting_locations')) {
            $this->forge->addField([
                'id' => [
                    'type'           => 'INT',
                    'constraint'     => 11,
                    'unsigned'       => true,
                    'auto_increment' => true,
                ],
                'name' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 180,
                    'null'       => false,
                ],
                'category' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 40,
                    'default'    => 'city_town',
                    'null'       => false,
                ],
                'district' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 100,
                    'null'       => true,
                ],
                'highway_corridor' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 120,
                    'null'       => true,
                ],
                'latitude' => [
                    'type'       => 'DECIMAL',
                    'constraint' => '10,7',
                    'null'       => false,
                ],
                'longitude' => [
                    'type'       => 'DECIMAL',
                    'constraint' => '10,7',
                    'null'       => false,
                ],
                'is_active' => [
                    'type'       => 'TINYINT',
                    'constraint' => 1,
                    'default'    => 1,
                    'null'       => false,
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
            $this->forge->addKey(['category', 'is_active'], false, false, 'idx_hub_cat_active');
            $this->forge->createTable('starting_locations', true);
        }
    }

    public function down()
    {
        $this->forge->dropTable('starting_locations', true);
        $this->forge->dropTable('clinic_locations', true);
    }
}
