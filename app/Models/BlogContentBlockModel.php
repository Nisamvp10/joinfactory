<?php

namespace App\Models;

use CodeIgniter\Model;

class BlogContentBlockModel extends Model
{
    protected $table            = 'blog_content_blocks';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useTimestamps    = true;
    protected $createdField     = 'created_at';
    protected $updatedField     = 'updated_at';
    protected $allowedFields    = [
        'blog_id',
        'block_type',
        'content',
        'image_path',
        'sort_order',
        'created_at',
        'updated_at',
    ];

    /**
     * Ensure the blog_content_blocks table exists when migrations haven't been run via CLI.
     */
    public function ensureTableExists(): void
    {
        if ($this->db->tableExists($this->table)) {
            return;
        }

        $forge = \Config\Database::forge($this->db);
        $forge->addField([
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
        $forge->addKey('id', true);
        $forge->addKey(['blog_id', 'sort_order'], false, false, 'idx_blog_sort');
        $forge->createTable($this->table, true);
    }

    /**
     * Fetch ordered content and image blocks for a blog post.
     */
    public function getBlocksByBlogId(int $blogId): array
    {
        $this->ensureTableExists();

        return $this->where('blog_id', $blogId)
            ->orderBy('sort_order', 'ASC')
            ->orderBy('id', 'ASC')
            ->findAll();
    }
}
