<?php

namespace App\Models;

use CodeIgniter\Model;

class ServiceSubQuestionModel extends Model
{
    protected $table            = 'service_sub_questions';
    protected $primaryKey       = 'id';
    protected $returnType       = 'array';
    protected $allowedFields    = [
        'variant_id',
        'title',
        'description',
        'sort_order',
        'is_active',
        'created_at',
        'updated_at',
    ];
    protected $useTimestamps    = true;
    protected $createdField     = 'created_at';
    protected $updatedField     = 'updated_at';

    /**
     * Fetch active sub-questions with ordered images keyed by variant_id.
     *
     * @param int[] $variantIds
     * @return array<int, array<int, array<string, mixed>>>
     */
    public function getGroupedByVariantIds(array $variantIds, bool $includeInactive = false): array
    {
        $variantIds = array_values(array_unique(array_filter(array_map('intval', $variantIds))));
        if (empty($variantIds)) {
            return [];
        }

        $builder = $this->db->table('service_sub_questions')
            ->whereIn('variant_id', $variantIds);

        if (!$includeInactive) {
            $builder->where('is_active', 1);
        }

        $subQuestions = $builder
            ->orderBy('sort_order', 'ASC')
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        if (empty($subQuestions)) {
            return [];
        }

        $subQuestionIds = array_column($subQuestions, 'id');
        $imgBuilder = $this->db->table('service_sub_question_images')
            ->whereIn('sub_question_id', $subQuestionIds);

        if (!$includeInactive) {
            $imgBuilder->where('is_active', 1);
        }

        $images = $imgBuilder
            ->orderBy('sort_order', 'ASC')
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        $imagesBySubQ = [];
        foreach ($images as $img) {
            $sqId = (int) $img['sub_question_id'];
            $imagesBySubQ[$sqId][] = [
                'id'         => (int) $img['id'],
                'image'      => $img['image'],
                'image_url'  => validImg($img['image']),
                'caption'    => $img['caption'] ?? '',
                'alt_text'   => $img['alt_text'] ?? '',
                'sort_order' => (int) $img['sort_order'],
                'is_active'  => (int) $img['is_active'],
            ];
        }

        $grouped = [];
        foreach ($subQuestions as $sq) {
            $vId  = (int) $sq['variant_id'];
            $sqId = (int) $sq['id'];
            $grouped[$vId][] = [
                'id'          => $sqId,
                'variant_id'  => $vId,
                'title'       => $sq['title'],
                'description' => $sq['description'] ?? '',
                'sort_order'  => (int) $sq['sort_order'],
                'is_active'   => (int) $sq['is_active'],
                'images'      => $imagesBySubQ[$sqId] ?? [],
            ];
        }

        return $grouped;
    }
}
