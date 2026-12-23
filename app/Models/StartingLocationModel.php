<?php

namespace App\Models;

use CodeIgniter\Model;

class StartingLocationModel extends Model
{
    protected $table            = 'starting_locations';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useTimestamps    = true;
    protected $createdField     = 'created_at';
    protected $updatedField     = 'updated_at';
    protected $allowedFields    = [
        'name',
        'category',
        'district',
        'highway_corridor',
        'latitude',
        'longitude',
        'is_active',
        'sort_order',
        'created_at',
        'updated_at',
    ];

    public const CATEGORIES = [
        'airport'         => 'Airports',
        'railway_station' => 'Railway Stations',
        'bus_stand'       => 'Bus Stands',
        'city_town'       => 'Cities & Towns',
    ];

    /**
     * Create starting_locations table and seed Kerala regional connectivity hubs if empty.
     */
    public function ensureTableAndSeed(): void
    {
        if (!$this->db->tableExists($this->table)) {
            $forge = \Config\Database::forge($this->db);
            $forge->addField([
                'id'               => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'name'             => ['type' => 'VARCHAR', 'constraint' => 180, 'null' => false],
                'category'         => ['type' => 'VARCHAR', 'constraint' => 40, 'default' => 'city_town', 'null' => false],
                'district'         => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
                'highway_corridor' => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
                'latitude'         => ['type' => 'DECIMAL', 'constraint' => '10,7', 'null' => false],
                'longitude'        => ['type' => 'DECIMAL', 'constraint' => '10,7', 'null' => false],
                'is_active'        => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1, 'null' => false],
                'sort_order'       => ['type' => 'INT', 'constraint' => 11, 'default' => 0, 'null' => false],
                'created_at'       => ['type' => 'DATETIME', 'null' => true],
                'updated_at'       => ['type' => 'DATETIME', 'null' => true],
            ]);
            $forge->addKey('id', true);
            $forge->addKey(['category', 'is_active'], false, false, 'idx_hub_cat_active');
            $forge->createTable($this->table, true);
        }

        if ($this->countAllResults() === 0) {
            $now = date('Y-m-d H:i:s');
            $seed = [
                // Airports
                ['name' => 'Cochin International Airport (COK)', 'category' => 'airport', 'district' => 'Ernakulam', 'highway_corridor' => 'NH 544', 'latitude' => 10.1518400, 'longitude' => 76.3929580, 'sort_order' => 1],
                ['name' => 'Calicut International Airport (CCJ)', 'category' => 'airport', 'district' => 'Malappuram', 'highway_corridor' => 'NH 66', 'latitude' => 11.1368390, 'longitude' => 75.9553000, 'sort_order' => 2],

                // Railway Stations
                ['name' => 'Thrissur Railway Station (TCR)', 'category' => 'railway_station', 'district' => 'Thrissur', 'highway_corridor' => 'NH 544 / City Centre', 'latitude' => 10.5143460, 'longitude' => 76.2081070, 'sort_order' => 1],
                ['name' => 'Irinjalakuda Railway Station (IJK)', 'category' => 'railway_station', 'district' => 'Thrissur', 'highway_corridor' => 'Kallettumkara / SH 22', 'latitude' => 10.3358300, 'longitude' => 76.2650000, 'sort_order' => 2],
                ['name' => 'Chalakudy Railway Station (CKI)', 'category' => 'railway_station', 'district' => 'Thrissur', 'highway_corridor' => 'NH 544', 'latitude' => 10.3005600, 'longitude' => 76.3361100, 'sort_order' => 3],
                ['name' => 'Angamaly Railway Station (AFK)', 'category' => 'railway_station', 'district' => 'Ernakulam', 'highway_corridor' => 'NH 544', 'latitude' => 10.1945000, 'longitude' => 76.3868000, 'sort_order' => 4],
                ['name' => 'Shoranur Junction Railway Station (SRR)', 'category' => 'railway_station', 'district' => 'Palakkad', 'highway_corridor' => 'SH 22 / Thrissur Rd', 'latitude' => 10.7611000, 'longitude' => 76.2712000, 'sort_order' => 5],
                ['name' => 'Ernakulam Junction South (ERS)', 'category' => 'railway_station', 'district' => 'Ernakulam', 'highway_corridor' => 'NH 66 / NH 544', 'latitude' => 9.9693000, 'longitude' => 76.2908000, 'sort_order' => 6],

                // Bus Stands
                ['name' => 'Thrissur KSRTC Bus Stand', 'category' => 'bus_stand', 'district' => 'Thrissur', 'highway_corridor' => 'NH 544 / City Centre', 'latitude' => 10.5149000, 'longitude' => 76.2098000, 'sort_order' => 1],
                ['name' => 'Irinjalakuda KSRTC / Private Bus Stand', 'category' => 'bus_stand', 'district' => 'Thrissur', 'highway_corridor' => 'SH 22', 'latitude' => 10.3457000, 'longitude' => 76.2124000, 'sort_order' => 2],
                ['name' => 'Kodungallur Private & KSRTC Bus Stand', 'category' => 'bus_stand', 'district' => 'Thrissur', 'highway_corridor' => 'NH 66', 'latitude' => 10.2248000, 'longitude' => 76.1995000, 'sort_order' => 3],
                ['name' => 'Chalakudy KSRTC Bus Stand', 'category' => 'bus_stand', 'district' => 'Thrissur', 'highway_corridor' => 'NH 544', 'latitude' => 10.3075000, 'longitude' => 76.3324000, 'sort_order' => 4],
                ['name' => 'Angamaly KSRTC Bus Stand', 'category' => 'bus_stand', 'district' => 'Ernakulam', 'highway_corridor' => 'NH 544', 'latitude' => 10.1966000, 'longitude' => 76.3860000, 'sort_order' => 5],
                ['name' => 'Guruvayur KSRTC / Municipal Bus Stand', 'category' => 'bus_stand', 'district' => 'Thrissur', 'highway_corridor' => 'NH 66 / Chavakkad', 'latitude' => 10.5945000, 'longitude' => 76.0385000, 'sort_order' => 6],

                // Major Cities, Towns & Highway Corridors
                ['name' => 'Kozhikode City', 'category' => 'city_town', 'district' => 'Kozhikode', 'highway_corridor' => 'NH 66', 'latitude' => 11.2587530, 'longitude' => 75.7804100, 'sort_order' => 1],
                ['name' => 'Tirur', 'category' => 'city_town', 'district' => 'Malappuram', 'highway_corridor' => 'NH 66', 'latitude' => 10.9167000, 'longitude' => 75.9244000, 'sort_order' => 2],
                ['name' => 'Kunnamkulam', 'category' => 'city_town', 'district' => 'Thrissur', 'highway_corridor' => 'NH 66 / SH 50', 'latitude' => 10.6503000, 'longitude' => 76.0695000, 'sort_order' => 3],
                ['name' => 'Guruvayur', 'category' => 'city_town', 'district' => 'Thrissur', 'highway_corridor' => 'NH 66', 'latitude' => 10.5949000, 'longitude' => 76.0364000, 'sort_order' => 4],
                ['name' => 'Thrissur Swaraj Round', 'category' => 'city_town', 'district' => 'Thrissur', 'highway_corridor' => 'NH 544', 'latitude' => 10.5276420, 'longitude' => 76.2144350, 'sort_order' => 5],
                ['name' => 'Aluva', 'category' => 'city_town', 'district' => 'Ernakulam', 'highway_corridor' => 'NH 544', 'latitude' => 10.1004000, 'longitude' => 76.3570000, 'sort_order' => 6],
                ['name' => 'Ernakulam / Kochi', 'category' => 'city_town', 'district' => 'Ernakulam', 'highway_corridor' => 'NH 66 / NH 544', 'latitude' => 9.9816360, 'longitude' => 76.2998840, 'sort_order' => 7],
                ['name' => 'Palakkad Town', 'category' => 'city_town', 'district' => 'Palakkad', 'highway_corridor' => 'NH 544', 'latitude' => 10.7867300, 'longitude' => 76.6547930, 'sort_order' => 8],
            ];

            foreach ($seed as &$row) {
                $row['is_active'] = 1;
                $row['created_at'] = $now;
                $row['updated_at'] = $now;
            }
            unset($row);

            $this->insertBatch($seed);
        }
    }

    public function getActiveHubs(): array
    {
        $this->ensureTableAndSeed();

        return $this->where('is_active', 1)
            ->orderBy('category', 'ASC')
            ->orderBy('sort_order', 'ASC')
            ->orderBy('name', 'ASC')
            ->findAll();
    }
}
