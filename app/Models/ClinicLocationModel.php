<?php

namespace App\Models;

use CodeIgniter\Model;

class ClinicLocationModel extends Model
{
    protected $table            = 'clinic_locations';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useTimestamps    = true;
    protected $createdField     = 'created_at';
    protected $updatedField     = 'updated_at';
    protected $allowedFields    = [
        'name',
        'city_label',
        'address',
        'description',
        'phone',
        'latitude',
        'longitude',
        'google_maps_url',
        'image',
        'is_active',
        'sort_order',
        'created_at',
        'updated_at',
    ];

    /**
     * Create clinic_locations table and seed the 5 verified consultation clinics if empty.
     */
    public function ensureTableAndSeed(): void
    {
        if (!$this->db->tableExists($this->table)) {
            $forge = \Config\Database::forge($this->db);
            $forge->addField([
                'id'              => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'name'            => ['type' => 'VARCHAR', 'constraint' => 180, 'null' => false],
                'city_label'      => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => false],
                'address'         => ['type' => 'TEXT', 'null' => false],
                'description'     => ['type' => 'TEXT', 'null' => true],
                'phone'           => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true],
                'latitude'        => ['type' => 'DECIMAL', 'constraint' => '10,7', 'null' => false],
                'longitude'       => ['type' => 'DECIMAL', 'constraint' => '10,7', 'null' => false],
                'google_maps_url' => ['type' => 'VARCHAR', 'constraint' => 500, 'null' => true],
                'image'           => ['type' => 'VARCHAR', 'constraint' => 500, 'null' => true],
                'is_active'       => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1, 'null' => false],
                'sort_order'      => ['type' => 'INT', 'constraint' => 11, 'default' => 0, 'null' => false],
                'created_at'      => ['type' => 'DATETIME', 'null' => true],
                'updated_at'      => ['type' => 'DATETIME', 'null' => true],
            ]);
            $forge->addKey('id', true);
            $forge->addKey(['is_active', 'sort_order'], false, false, 'idx_clinic_active_sort');
            $forge->createTable($this->table, true);
        }

        if ($this->countAllResults() === 0) {
            $now = date('Y-m-d H:i:s');
            $seed = [
                [
                    'name'            => 'Atreya Hospital',
                    'city_label'      => 'Thrissur',
                    'address'         => "Door No. 13/356/1, Near St. Clare's School, East Fort, Thrissur, Kerala 680005",
                    'description'     => 'Multispeciality orthopaedic, trauma, and joint replacement consultation facility in central Thrissur.',
                    'phone'           => '+91 812 939 4980',
                    'latitude'        => 10.5285547,
                    'longitude'       => 76.2264061,
                    'google_maps_url' => 'https://www.google.com/maps/search/?api=1&query=10.5285547,76.2264061',
                    'image'           => null,
                    'is_active'       => 1,
                    'sort_order'      => 1,
                    'created_at'      => $now,
                    'updated_at'      => $now,
                ],
                [
                    'name'            => 'MAcare Polyclinic & Diagnostic Centre',
                    'city_label'      => 'Vadanappally / Valapad',
                    'address'         => 'Door No. V/537, High School Junction, Valapad P.O., Thrissur, Kerala 680567',
                    'description'     => 'Diagnostic and orthopaedic outpatient consultation centre serving Valapad, Vadanappally, and the NH 66 coastal corridor.',
                    'phone'           => '+91 759 481 0870',
                    'latitude'        => 10.3983736,
                    'longitude'       => 76.1148999,
                    'google_maps_url' => 'https://www.google.com/maps/search/?api=1&query=10.3983736,76.1148999',
                    'image'           => null,
                    'is_active'       => 1,
                    'sort_order'      => 2,
                    'created_at'      => $now,
                    'updated_at'      => $now,
                ],
                [
                    'name'            => 'Sports Injury & Joint Preservation Clinic',
                    'city_label'      => 'Irinjalakuda',
                    'address'         => '9/38, Pulinchode P.O., Potta - Moonupeedika Rd, Near Pulinchode Bus Stop, Pullur, Irinjalakuda, Kerala 680683',
                    'description'     => 'Flagship Sports Injury & Joint Preservation Clinic led by Dr. Ram Sudhan Subramaniyan.',
                    'phone'           => '+91 812 939 4980',
                    'latitude'        => 10.3450922,
                    'longitude'       => 76.2456258,
                    'google_maps_url' => 'https://www.google.com/maps/search/?api=1&query=10.3450922,76.2456258',
                    'image'           => null,
                    'is_active'       => 1,
                    'sort_order'      => 3,
                    'created_at'      => $now,
                    'updated_at'      => $now,
                ],
                [
                    'name'            => 'Rohini Hospital',
                    'city_label'      => 'Cherpu, Thrissur',
                    'address'         => 'Thriprayar Road, Cherpu P.O., Thrissur, Kerala 680561',
                    'description'     => 'Multispeciality orthopaedic consultation facility along the Cherpu-Thriprayar corridor, 12 km south of Thrissur.',
                    'phone'           => '+91 918 844 0506',
                    'latitude'        => 10.4422220,
                    'longitude'       => 76.2100000,
                    'google_maps_url' => 'https://www.google.com/maps/search/?api=1&query=10.4422220,76.2100000',
                    'image'           => null,
                    'is_active'       => 1,
                    'sort_order'      => 4,
                    'created_at'      => $now,
                    'updated_at'      => $now,
                ],
                [
                    'name'            => 'Apollo Adlux Hospital',
                    'city_label'      => 'Karukutty, Angamaly',
                    'address'         => 'NH 544, Cable Junction, Karukutty, Angamaly, Ernakulam, Kerala 683576',
                    'description'     => 'Tertiary arthroscopy, sports surgery, and joint preservation referral hospital on NH 544 near Cochin International Airport.',
                    'phone'           => '+91 859 388 2299',
                    'latitude'        => 10.2359000,
                    'longitude'       => 76.3721000,
                    'google_maps_url' => 'https://www.google.com/maps/search/?api=1&query=10.2359000,76.3721000',
                    'image'           => null,
                    'is_active'       => 1,
                    'sort_order'      => 5,
                    'created_at'      => $now,
                    'updated_at'      => $now,
                ],
            ];
            $this->insertBatch($seed);
        }
    }

    public function getActiveClinics(): array
    {
        $this->ensureTableAndSeed();

        return $this->where('is_active', 1)
            ->orderBy('sort_order', 'ASC')
            ->orderBy('id', 'ASC')
            ->findAll();
    }
}
