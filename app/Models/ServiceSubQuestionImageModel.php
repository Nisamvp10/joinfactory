<?php

namespace App\Models;

use CodeIgniter\Model;

class ServiceSubQuestionImageModel extends Model
{
    protected $table            = 'service_sub_question_images';
    protected $primaryKey       = 'id';
    protected $returnType       = 'array';
    protected $allowedFields    = [
        'sub_question_id',
        'image',
        'caption',
        'alt_text',
        'sort_order',
        'is_active',
        'created_at',
        'updated_at',
    ];
    protected $useTimestamps    = true;
    protected $createdField     = 'created_at';
    protected $updatedField     = 'updated_at';
}
