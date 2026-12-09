<?php
namespace App\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\Exceptions\PageNotFoundException;
use App\Models\BlogModel;
use App\Models\ServiceModel;
use App\Models\BlogContentBlockModel;

class CasestudiesController extends BaseController {
    protected $blogModel;
    protected $serviceModel;
    protected $blogContentBlockModel;

    function __construct() {
        $this->blogModel = new BlogModel();
        $this->serviceModel = new ServiceModel();
        $this->blogContentBlockModel = new BlogContentBlockModel();
    }

    public function index() {
        $this->blogModel->ensureSeoColumnsExist();
        $page = "case studies";
        $blogs = $this->blogModel
            ->where(['status' => 1, 'publish_status' => 'published'])
            ->orderBy('id', 'DESC')
            ->get()
            ->getResult();

        $siteName = function_exists('getappdata') ? (string) getappdata('company_name') : '';
        $seo = [
            'title'       => $siteName !== '' ? 'Case Studies | ' . $siteName : 'Case Studies',
            'description' => function_exists('getappdata') ? (string) getappdata('meta_description') : '',
            'keywords'    => function_exists('getappdata') ? (string) getappdata('meta_keywords') : '',
            'robots'      => 'index, follow',
            'canonical'   => base_url('case-studies'),
            'og_type'     => 'website',
            'og_title'    => $siteName !== '' ? 'Case Studies | ' . $siteName : 'Case Studies',
            'og_url'      => base_url('case-studies'),
        ];

        return view('frontend/case-studies', compact('page', 'blogs', 'seo'));
    }

    public function details($slug = false) {
        if (!$slug) {
            return redirect()->to(base_url('case-studies'));
        }

        $this->blogModel->ensureSeoColumnsExist();
        $page = "case studies";
        $blogs = $this->blogModel->singleNews('', '', '', [
            'b.slug'           => $slug,
            'b.publish_status' => 'published',
        ]);

        if (empty($blogs)) {
            throw PageNotFoundException::forPageNotFound();
        }

        $recentBlog = $this->blogModel
            ->where(['status' => 1, 'publish_status' => 'published', 'slug !=' => $slug])
            ->orderBy('id', 'DESC')
            ->get()
            ->getResult();
        $services = $this->serviceModel->where('status', 1)->limit(10)->orderBy('id', 'DESC')->get()->getResult();

        $blogsData = [
            'id'               => 0,
            'slug'             => $slug,
            'title'            => '',
            'page_title'       => '',
            'meta_keywords'    => '',
            'meta_description' => '',
            'disclaimer'       => '',
            'og_title'         => '',
            'og_description'   => '',
            'og_image'         => '',
            'canonical_url'    => '',
            'meta_robots'      => 'index, follow',
            'publish_status'   => 'published',
            'published_at'     => '',
            'created_at'       => '',
            'updated_at'       => '',
            'author_name'      => '',
            'note'             => '',
            'description'      => '',
            'image'            => '',
            'type'             => '',
            'points'           => [],
            'bloggallery'      => [],
            'content_blocks'   => [],
        ];

        foreach ($blogs as $blog) {
            $blogsData['id'] = (int) $blog->id;
            $blogsData['slug'] = (string) ($blog->slug ?? $slug);
            $blogsData['title'] = (string) ($blog->title ?? '');
            $blogsData['page_title'] = (string) ($blog->page_title ?? '');
            $blogsData['meta_keywords'] = (string) ($blog->meta_keywords ?? '');
            $blogsData['meta_description'] = (string) ($blog->meta_description ?? '');
            $blogsData['disclaimer'] = (string) ($blog->disclaimer ?? '');
            $blogsData['og_title'] = (string) ($blog->og_title ?? '');
            $blogsData['og_description'] = (string) ($blog->og_description ?? '');
            $blogsData['og_image'] = (string) ($blog->og_image ?? '');
            $blogsData['canonical_url'] = (string) ($blog->canonical_url ?? '');
            $blogsData['meta_robots'] = !empty($blog->meta_robots) ? (string) $blog->meta_robots : 'index, follow';
            $blogsData['publish_status'] = (string) ($blog->publish_status ?? 'published');
            $blogsData['published_at'] = (string) ($blog->published_at ?? '');
            $blogsData['created_at'] = (string) ($blog->created_at ?? '');
            $blogsData['updated_at'] = (string) ($blog->updated_at ?? '');
            $blogsData['author_name'] = (string) ($blog->author_name ?? '');
            $blogsData['note'] = (string) ($blog->short_note ?? '');
            $blogsData['description'] = (string) ($blog->description ?? '');
            $blogsData['type'] = (string) ($blog->type ?? '');
            $blogsData['image'] = (string) ($blog->image ?? '');

            if (!empty($blog->pointId)) {
                $pointsExist = array_column($blogsData['points'], 'pointId');
                if (!in_array(encryptor($blog->pointId), $pointsExist, true)) {
                    $blogsData['points'][] = [
                        'point'   => $blog->points,
                        'pointId' => encryptor($blog->pointId),
                    ];
                }
            }

            if (!empty($blog->imgId)) {
                $galleryExist = array_column($blogsData['bloggallery'], 'imgId');
                if (!in_array(encryptor($blog->imgId), $galleryExist, true)) {
                    $blogsData['bloggallery'][] = [
                        'image' => $blog->image_url,
                        'imgId' => encryptor($blog->imgId),
                    ];
                }
            }
        }

        if ($blogsData['id'] > 0) {
            $blogsData['content_blocks'] = $this->blogContentBlockModel->getBlocksByBlogId($blogsData['id']);
        }

        $seo = $this->buildBlogSeoPayload($blogsData);

        return view('frontend/case-detail', compact('page', 'blogsData', 'recentBlog', 'services', 'seo'));
    }

    /**
     * Build dynamic server-side SEO, Open Graph, Twitter Card, and JSON-LD metadata from blog DB data.
     */
    private function buildBlogSeoPayload(array $blogsData): array
    {
        $publicUrl = base_url('case-study/' . $blogsData['slug']);
        $canonical = $blogsData['canonical_url'] !== '' ? $blogsData['canonical_url'] : $publicUrl;

        $pageTitle = $blogsData['page_title'] !== '' ? $blogsData['page_title'] : $blogsData['title'];
        $metaDescription = $blogsData['meta_description'] !== ''
            ? $blogsData['meta_description']
            : trim(strip_tags($blogsData['note']));

        $ogTitle = $blogsData['og_title'] !== '' ? $blogsData['og_title'] : $pageTitle;
        $ogDescription = $blogsData['og_description'] !== '' ? $blogsData['og_description'] : $metaDescription;

        $ogImage = '';
        if ($blogsData['og_image'] !== '') {
            $ogImage = preg_match('#^https?://#i', $blogsData['og_image'])
                ? $blogsData['og_image']
                : validImg($blogsData['og_image']);
        } elseif ($blogsData['image'] !== '') {
            $ogImage = validImg($blogsData['image']);
        } else {
            foreach ($blogsData['content_blocks'] as $blk) {
                if (($blk['block_type'] ?? '') === 'image' && !empty($blk['image_path'])) {
                    $ogImage = validImg($blk['image_path']);
                    break;
                }
            }
        }

        $siteName = function_exists('getappdata') ? trim((string) getappdata('company_name')) : '';

        $jsonLd = [
            '@context'         => 'https://schema.org',
            '@type'            => 'BlogPosting',
            'headline'         => $blogsData['title'] !== '' ? $blogsData['title'] : $pageTitle,
            'mainEntityOfPage' => [
                '@type' => 'WebPage',
                '@id'   => $canonical,
            ],
            'url'              => $canonical,
        ];

        if ($metaDescription !== '') {
            $jsonLd['description'] = $metaDescription;
        }
        if ($ogImage !== '') {
            $jsonLd['image'] = $ogImage;
        }
        if ($blogsData['author_name'] !== '') {
            $jsonLd['author'] = [
                '@type' => 'Person',
                'name'  => $blogsData['author_name'],
            ];
        }
        if ($siteName !== '') {
            $jsonLd['publisher'] = [
                '@type' => 'Organization',
                'name'  => $siteName,
            ];
        }

        $publishedRaw = $blogsData['published_at'] !== '' ? $blogsData['published_at'] : $blogsData['created_at'];
        if ($publishedRaw !== '' && strtotime($publishedRaw) !== false) {
            $jsonLd['datePublished'] = date('c', strtotime($publishedRaw));
        }
        if ($blogsData['updated_at'] !== '' && strtotime($blogsData['updated_at']) !== false) {
            $jsonLd['dateModified'] = date('c', strtotime($blogsData['updated_at']));
        }

        return [
            'title'               => $pageTitle,
            'description'         => $metaDescription,
            'keywords'            => $blogsData['meta_keywords'],
            'robots'              => $blogsData['meta_robots'],
            'canonical'           => $canonical,
            'og_type'             => 'article',
            'og_title'            => $ogTitle,
            'og_description'      => $ogDescription,
            'og_image'            => $ogImage,
            'og_url'              => $canonical,
            'og_site_name'        => $siteName,
            'twitter_card'        => $ogImage !== '' ? 'summary_large_image' : 'summary',
            'twitter_title'       => $ogTitle,
            'twitter_description' => $ogDescription,
            'twitter_image'       => $ogImage,
            'json_ld'             => $jsonLd,
        ];
    }
}
