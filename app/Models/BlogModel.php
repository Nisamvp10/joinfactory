<?php 

namespace App\Models;
use CodeIgniter\Model;

class BlogModel extends Model {
    protected $table = 'blogs';
    protected $allowedFields = [
        'id',
        'title',
        'page_title',
        'meta_keywords',
        'meta_description',
        'disclaimer',
        'og_title',
        'og_description',
        'og_image',
        'canonical_url',
        'meta_robots',
        'short_note',
        'slug',
        'description',
        'type',
        'image',
        'status',
        'publish_status',
        'published_at',
        'created_at',
        'created_by',
        'updated_at',
        'updated_by',
    ];
    protected $primaryKey = 'id';

    protected $beforeInsert = ['generateSlug'];
    //protected $beforeUpdate = ['generateSlug'];

    /**
     * Ensure SEO & publishing columns exist if migration has not yet run via CLI.
     */
    public function ensureSeoColumnsExist(): void
    {
        if (!$this->db->tableExists($this->table)) {
            return;
        }

        $fields = [
            'page_title'       => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'meta_keywords'    => ['type' => 'TEXT', 'null' => true],
            'meta_description' => ['type' => 'TEXT', 'null' => true],
            'disclaimer'       => ['type' => 'TEXT', 'null' => true],
            'og_title'         => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'og_description'   => ['type' => 'TEXT', 'null' => true],
            'og_image'         => ['type' => 'VARCHAR', 'constraint' => 500, 'null' => true],
            'canonical_url'    => ['type' => 'VARCHAR', 'constraint' => 500, 'null' => true],
            'meta_robots'      => ['type' => 'VARCHAR', 'constraint' => 60, 'default' => 'index, follow', 'null' => false],
            'publish_status'   => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'published', 'null' => false],
            'published_at'     => ['type' => 'DATETIME', 'null' => true],
        ];

        $toAdd = [];
        foreach ($fields as $col => $def) {
            if (!$this->db->fieldExists($col, $this->table)) {
                $toAdd[$col] = $def;
            }
        }

        if (!empty($toAdd)) {
            $forge = \Config\Database::forge($this->db);
            $forge->addColumn($this->table, $toAdd);
        }
    }

    /**
     * Normalize a raw slug string into an SEO-friendly URL slug.
     */
    public function normalizeSlug(string $raw): string
    {
        helper('text');
        $slug = url_title($raw, '-', true);
        $slug = preg_replace('/-+/', '-', (string) $slug);
        return trim((string) $slug, '-');
    }

    /**
     * Check whether a slug is unique across blogs (excluding an optional ID).
     */
    public function isSlugUnique(string $slug, ?int $excludeId = null): bool
    {
        $builder = $this->db->table($this->table)->where('slug', $slug);
        if ($excludeId !== null && $excludeId > 0) {
            $builder->where('id !=', $excludeId);
        }
        return $builder->countAllResults() === 0;
    }

    /**
     * Generate a unique slug from a source string.
     */
    public function generateUniqueSlug(string $source, ?int $excludeId = null): string
    {
        $slug = $this->normalizeSlug($source);
        if ($slug === '') {
            $slug = 'blog-' . time();
        }

        $originalSlug = $slug;
        $i = 1;
        while (!$this->isSlugUnique($slug, $excludeId)) {
            $slug = $originalSlug . '-' . $i;
            $i++;
        }

        return $slug;
    }

    protected function generateSlug(array $data)
    {
        helper('text');

        if (!empty($data['data']['slug'])) {
            $data['data']['slug'] = $this->generateUniqueSlug((string) $data['data']['slug']);
        } elseif (isset($data['data']['title'])) {
            $data['data']['slug'] = $this->generateUniqueSlug((string) $data['data']['title']);
        }
        return $data;
    }

    public function getData($id = false,$search='',$orderBy ='',$condition=false) {
        $this->ensureSeoColumnsExist();

        $builder = $this->db->table('blogs as b')
            ->select('b.id,b.slug,b.title,b.page_title,b.meta_keywords,b.meta_description,b.disclaimer,b.og_title,b.og_description,b.og_image,b.canonical_url,b.meta_robots,b.publish_status,b.published_at,b.short_note,b.image,b.description,b.type,b.created_at,bh.points,bh.id as pointId,bg.image_url,bg.id as imgId')
            ->join('blog_highlights as bh','bh.blog_id = b.id','left')
            ->join('bloggallery as bg','b.id = bg.blog_id','left')
            ->where('b.status',1)
            ->orderBy('b.id','DESC');
            if($id){
                $builder->where(['b.id' => $id]);
            }
            if($search) {
                if (!empty($orderBy)) {
                    $builder->like($orderBy);
                } else {
                    $builder->groupStart()
                        ->like('b.title', $search)
                        ->orLike('b.short_note', $search)
                        ->orLike('b.slug', $search)
                        ->groupEnd();
                }
            }
            if($condition) {
                $builder->where($condition);
            }
            return $builder->get()->getResultArray();
    }

    function singleNews($id = false,$search='',$orderBy ='',$condition=false) {
        $this->ensureSeoColumnsExist();

        $builder = $this->db->table('blogs as b')
            ->select('b.id,b.slug,b.title,b.page_title,b.meta_keywords,b.meta_description,b.disclaimer,b.og_title,b.og_description,b.og_image,b.canonical_url,b.meta_robots,b.publish_status,b.published_at,b.short_note,b.image,b.description,b.type,b.created_at,b.updated_at,u.name as author_name,bh.points,bh.id as pointId,bg.image_url,bg.id as imgId')
            ->join('users as u','u.id = b.created_by','left')
            ->join('blog_highlights as bh','bh.blog_id = b.id','left')
            ->join('bloggallery as bg','bg.blog_id = b.id','left')
            ->where('b.status',1)
            ->orderBy('b.id','DESC');
            if($id){
                $builder->where(['b.id' => $id]);
            }
            if($search) {
                if (!empty($orderBy)) {
                    $builder->like($orderBy);
                } else {
                    $builder->groupStart()
                        ->like('b.title', $search)
                        ->orLike('b.short_note', $search)
                        ->groupEnd();
                }
            }
            if($condition) {
                $builder->where($condition);
            }
            return $builder->get()->getResult();
    }
}
