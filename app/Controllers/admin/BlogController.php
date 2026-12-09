<?php
namespace App\Controllers\admin;

use CodeIgniter\Controller;
use App\Models\BlogModel;
use App\Controllers\UploadImages;
use App\Models\BloghighlightsModel;
use App\Models\BloggalleryModel;
use App\Models\BlogContentBlockModel;

class BlogController extends Controller {
    protected $blogModel;
    protected $imgUploader;
    protected $bloghighlights;
    protected $blogimgModel;
    protected $blogContentBlockModel;

    private const MAX_IMAGE_BYTES = 5242880; // 5 MB
    private const ALLOWED_MIMES = [
        'image/jpeg',
        'image/pjpeg',
        'image/png',
        'image/webp',
    ];
    private const ALLOWED_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp'];

    function __construct() {
        $this->blogModel = new BlogModel();
        $this->imgUploader = new UploadImages();
        $this->bloghighlights = new BloghighlightsModel();
        $this->blogimgModel = new BloggalleryModel();
        $this->blogContentBlockModel = new BlogContentBlockModel();
    }

    public function index() {
        $page = (hasPermission('','blog') ?  ucwords(getappdata('blog')) : lang('Custom.permissionDenied'));
        $route = (hasPermission('','blog') ? 'admin/blog/index' :'admin/pages-error-404');
        return view($route,compact('page'));
    }

    public function save () {
        if(!hasPermission('','create_blog')) {
            return $this->response->setJSON(['success' => false , 'message' => lang('Custom.permissionDenied')]);
        }
        if(!$this->request->isAJAX()) {
            return $this->response->setJSON(['success' => false , 'message' => lang('Custom.invalidRequest')]);
        }
        $rules = [
            'title'            => 'required|min_length[2]',
            'note'             => 'required|min_length[2]|max_length[800]',
            'type'             => 'required|min_length[2]',
            'page_title'       => 'permit_empty|max_length[255]',
            'meta_keywords'    => 'permit_empty|max_length[1000]',
            'meta_description' => 'permit_empty|max_length[500]',
            'disclaimer'       => 'permit_empty|max_length[2000]',
            'slug'             => 'permit_empty|max_length[255]',
            'og_title'         => 'permit_empty|max_length[255]',
            'og_description'   => 'permit_empty|max_length[500]',
            'og_image'         => 'permit_empty|max_length[500]',
            'canonical_url'    => 'permit_empty|valid_url|max_length[500]',
            'publish_status'   => 'permit_empty|in_list[draft,published]',
        ];
        if(!$this->validate($rules)) {
            return $this->response->setJSON(['success' => false , 'errors' => $this->validator->getErrors()]);
        }

        $this->blogModel->ensureSeoColumnsExist();

        $id = decryptor($this->request->getPost('itmId'));
        $id = is_numeric($id) ? (int) $id : 0;
        $existingBlog = $id > 0 ? $this->blogModel->find($id) : null;

        // Validate canonical URL scheme if provided
        $canonicalUrl = trim(strip_tags((string) $this->request->getPost('canonical_url')));
        if ($canonicalUrl !== '' && !preg_match('#^https?://#i', $canonicalUrl)) {
            return $this->response->setJSON([
                'success' => false,
                'errors'  => ['canonical_url' => 'Canonical URL must start with http:// or https://.'],
            ]);
        }

        // Slug normalization and duplicate validation
        $rawSlug = trim((string) $this->request->getPost('slug'));
        if ($rawSlug !== '') {
            $normalizedSlug = $this->blogModel->normalizeSlug($rawSlug);
            if ($normalizedSlug === '') {
                return $this->response->setJSON([
                    'success' => false,
                    'errors'  => ['slug' => 'Slug must contain valid alphanumeric characters or hyphens.'],
                ]);
            }
            if (!$this->blogModel->isSlugUnique($normalizedSlug, $id > 0 ? $id : null)) {
                return $this->response->setJSON([
                    'success' => false,
                    'errors'  => ['slug' => 'This URL slug is already in use. Please enter a unique slug.'],
                ]);
            }
            $finalSlug = $normalizedSlug;
        } elseif (!empty($existingBlog['slug'])) {
            $finalSlug = (string) $existingBlog['slug'];
        } else {
            $finalSlug = $this->blogModel->generateUniqueSlug((string) $this->request->getPost('title'), $id > 0 ? $id : null);
        }

        $publishStatus = ($this->request->getPost('publish_status') === 'draft') ? 'draft' : 'published';
        $robotsIndex = ($this->request->getPost('robots_index') === 'noindex') ? 'noindex' : 'index';
        $robotsFollow = ($this->request->getPost('robots_follow') === 'nofollow') ? 'nofollow' : 'follow';
        $metaRobots = $robotsIndex . ', ' . $robotsFollow;

        $pageTitle = trim(strip_tags((string) $this->request->getPost('page_title')));
        $metaKeywords = trim(strip_tags((string) $this->request->getPost('meta_keywords')));
        $metaDescription = trim(strip_tags((string) $this->request->getPost('meta_description')));
        $disclaimer = trim(strip_tags((string) $this->request->getPost('disclaimer')));
        $ogTitle = trim(strip_tags((string) $this->request->getPost('og_title')));
        $ogDescription = trim(strip_tags((string) $this->request->getPost('og_description')));
        $ogImage = trim(strip_tags((string) $this->request->getPost('og_image')));

        $pointsErrors = [];
        $points = $this->request->getPost('points');
        if (!is_array($points)) {
            $points = [];
        }
        foreach($points as $i => $point) {
            if(empty($point)) {
                $pointsErrors["points.$i"] = "Point is required.";
            }
        }

        if(!empty($pointsErrors)) {
            return $this->response->setJSON(['success' => false , 'pointsErrors' =>$pointsErrors]);
        }
        $pointsData = [];

        foreach($points as $i => $pnt) {
            $pointsData[] = [
                'points' => $pnt
            ];
        }

        // Parse and validate rich content & image blocks BEFORE mutating DB or disk
        $this->blogContentBlockModel->ensureTableExists();
        $rawBlocksJson = $this->request->getPost('content_blocks');
        $hasBlockPayload = ($rawBlocksJson !== null && $rawBlocksJson !== '');
        $submittedBlocks = [];
        if ($hasBlockPayload) {
            $decodedBlocks = json_decode((string) $rawBlocksJson, true);
            if (!is_array($decodedBlocks)) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Invalid content block format.',
                ]);
            }
            $submittedBlocks = $decodedBlocks;
        }

        $uploadedBlockFiles = $this->request->getFiles()['block_files'] ?? [];
        if (!is_array($uploadedBlockFiles)) {
            $uploadedBlockFiles = [];
        }

        // Validate every uploaded block image before moving anything
        $validatedFiles = [];
        foreach ($submittedBlocks as $idx => $blk) {
            if (($blk['type'] ?? '') !== 'image') {
                continue;
            }
            $fileKey = (string) ($blk['file_key'] ?? '');
            if ($fileKey !== '') {
                if (!isset($uploadedBlockFiles[$fileKey])) {
                    return $this->response->setJSON([
                        'success' => false,
                        'message' => 'Missing uploaded image file for block #' . ($idx + 1) . '.',
                    ]);
                }
                $uploadedFile = $uploadedBlockFiles[$fileKey];
                $validationError = $this->validateUploadedImage($uploadedFile);
                if ($validationError !== null) {
                    return $this->response->setJSON([
                        'success' => false,
                        'message' => $validationError,
                    ]);
                }
                $validatedFiles[$fileKey] = $uploadedFile;
            }
        }

        // Fetch existing blocks for edit cleanup & ownership checks
        $existingBlocks = $id ? $this->blogContentBlockModel->getBlocksByBlogId($id) : [];
        $existingById = [];
        $oldImagePaths = [];
        foreach ($existingBlocks as $eb) {
            $existingById[(int) $eb['id']] = $eb;
            if ($eb['block_type'] === 'image' && !empty($eb['image_path'])) {
                $oldImagePaths[] = $eb['image_path'];
            }
        }

        // Move validated block images to uploads/blogs/
        $uploadDir = FCPATH . 'uploads' . DIRECTORY_SEPARATOR . 'blogs';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $movedFilePaths = [];
        $blocksToSave = [];
        $retainedImagePaths = [];
        $combinedHtmlParts = [];
        $sortOrder = 0;

        if ($hasBlockPayload) {
            foreach ($submittedBlocks as $blk) {
                $type = $blk['type'] ?? '';
                if ($type === 'text') {
                    $cleanHtml = $this->sanitizeRichHtml((string) ($blk['html'] ?? ''));
                    $hasContent = trim(strip_tags($cleanHtml)) !== '' || preg_match('/<(img|table|hr|ul|ol|blockquote)/i', $cleanHtml);
                    if (!$hasContent) {
                        continue;
                    }
                    $blocksToSave[] = [
                        'block_type' => 'text',
                        'content'    => $cleanHtml,
                        'image_path' => null,
                        'sort_order' => $sortOrder++,
                    ];
                    $combinedHtmlParts[] = $cleanHtml;
                } elseif ($type === 'image') {
                    $fileKey = (string) ($blk['file_key'] ?? '');
                    $blockId = isset($blk['block_id']) && is_numeric($blk['block_id']) ? (int) $blk['block_id'] : 0;
                    $finalPath = '';

                    if ($fileKey !== '' && isset($validatedFiles[$fileKey])) {
                        $fileObj = $validatedFiles[$fileKey];
                        $rawBase = pathinfo((string) $fileObj->getClientName(), PATHINFO_FILENAME);
                        $safeBase = $this->blogModel->normalizeSlug($rawBase);
                        $ext = strtolower((string) ($fileObj->guessExtension() ?: $fileObj->getClientExtension() ?: 'jpg'));
                        $prefix = $safeBase !== '' ? substr($safeBase, 0, 50) . '-' : 'blog-img-';
                        $newName = $prefix . bin2hex(random_bytes(6)) . '.' . $ext;
                        $fileObj->move($uploadDir, $newName);
                        $finalPath = 'uploads/blogs/' . $newName;
                        $movedFilePaths[] = $finalPath;
                    } elseif ($blockId > 0 && isset($existingById[$blockId]) && $existingById[$blockId]['block_type'] === 'image') {
                        $finalPath = (string) $existingById[$blockId]['image_path'];
                    } elseif (!empty($blk['existing_path']) && in_array($blk['existing_path'], $oldImagePaths, true)) {
                        $finalPath = (string) $blk['existing_path'];
                    }

                    if ($finalPath === '') {
                        continue;
                    }

                    $altText = trim(strip_tags((string) ($blk['alt'] ?? '')));
                    if (mb_strlen($altText) > 255) {
                        $altText = mb_substr($altText, 0, 255);
                    }

                    $blocksToSave[] = [
                        'block_type' => 'image',
                        'content'    => $altText,
                        'image_path' => $finalPath,
                        'sort_order' => $sortOrder++,
                    ];
                    $retainedImagePaths[] = $finalPath;
                }
            }
        }

        $file = $this->request->getFile('file');
        $selectedImage = $this->request->getPost('selected_image');

        if ($file && $file->isValid() && !$file->hasMoved()) {
            // Upload new image
            $upload = json_decode($this->imgUploader->uploadimg($file, 'news'), true);
            $imagePath = ($upload['status'] == true ? $upload['file'] : '');
        } else {
            // Keep old image if no new upload
            $imagePath = str_replace(base_url(),'',$selectedImage);
        }

        // multiple Images (Step 3 gallery)
        $selectedImages = $this->request->getPost('selected_images')[0] ?? '[]';
        $selectedImages = html_entity_decode($selectedImages); // decode &quot;
        $selectedImages = json_decode($selectedImages, true);

        $uploadedPaths = [];
        if(!empty($selectedImages)){
            foreach ($selectedImages as $img) {
                if (strpos($img, 'data:image') === 0) {
                    // Handle base64 image
                    list($type, $data) = explode(';', $img);
                    list(, $data) = explode(',', $data);
                    $data = base64_decode($data);

                    if (strpos($type, 'image/jpeg') !== false) $ext = '.jpeg';
                    elseif (strpos($type, 'image/jpg') !== false) $ext = '.jpg';
                    elseif (strpos($type, 'image/png') !== false) $ext = '.png';
                    elseif (strpos($type, 'image/webp') !== false) $ext = '.webp';
                    elseif (strpos($type, 'image/gif') !== false) $ext = '.gif';
                    else $ext = '.jpg';

                    $fileName = time() . '_' . uniqid() . $ext;
                    $uploadPath =  './uploads/news/' . $fileName;

                    if (!is_dir(dirname($uploadPath))) {
                        mkdir(dirname($uploadPath), 0777, true);
                    }
                    file_put_contents($uploadPath, $data);
                    $uploadedPaths[] = './uploads/news/' . $fileName;
                } else {
                    $uploadedPaths[] = $img;
                }
            }
        }
        // close Multi section

        $descriptionValue = $hasBlockPayload
            ? implode("\n", $combinedHtmlParts)
            : $this->sanitizeRichHtml((string) $this->request->getPost('description'));

        $data = [
            'title'            => $this->request->getPost('title'),
            'slug'             => $finalSlug,
            'page_title'       => $pageTitle,
            'meta_keywords'    => $metaKeywords,
            'meta_description' => $metaDescription,
            'disclaimer'       => $disclaimer,
            'og_title'         => $ogTitle,
            'og_description'   => $ogDescription,
            'og_image'         => $ogImage,
            'canonical_url'    => $canonicalUrl,
            'meta_robots'      => $metaRobots,
            'publish_status'   => $publishStatus,
            'description'      => $descriptionValue,
            'short_note'       => $this->request->getPost('note'),
            'type'             => $this->request->getPost('type'),
        ];
        if ($publishStatus === 'published') {
            $data['published_at'] = !empty($existingBlog['published_at'])
                ? $existingBlog['published_at']
                : date('Y-m-d H:i:s');
        } elseif (!empty($existingBlog['published_at'])) {
            $data['published_at'] = $existingBlog['published_at'];
        }
        if(!empty($imagePath)) {
            $data['image'] = $imagePath;
        }
        $validStatus = false;
        $validMsg = '';

        $db = \Config\Database::connect();
        $db->transStart();

        if($id) {
            $data['updated_by'] = session('user_data')['id'];
            $data['updated_at'] = date('Y-m-d H:i:s');
            // check already exist points
            $this->bloghighlights->where('blog_id', $id)->delete();
            foreach($points as $point) {
                if(!empty($point)) {
                    $this->bloghighlights->insert(['blog_id' => $id,'points' => $point]);
                }
            }
            if(!empty($uploadedPaths)) {
                foreach ($uploadedPaths as $url) {
                    $this->blogimgModel->insert(['blog_id' => $id,'image_url' => $url]);
                }
            }

            if ($hasBlockPayload) {
                $this->blogContentBlockModel->where('blog_id', $id)->delete();
                if (!empty($blocksToSave)) {
                    foreach ($blocksToSave as &$b) {
                        $b['blog_id'] = $id;
                    }
                    unset($b);
                    $this->blogContentBlockModel->insertBatch($blocksToSave);
                }
            }

            $this->blogModel->update($id,$data);
            $db->transComplete();

            if ($db->transStatus()) {
                // Remove old block images that are no longer referenced
                $removedPaths = array_diff(array_unique($oldImagePaths), array_unique($retainedImagePaths));
                foreach ($removedPaths as $removedPath) {
                    $this->deleteBlogImageIfUnused($removedPath);
                }
                $validStatus = true;
                $validMsg   = ($publishStatus === 'draft')
                    ? 'Blog Saved as Draft Successfully'
                    : 'Blog Updated & Published Successfully';
            } else {
                foreach ($movedFilePaths as $newPath) {
                    $this->deleteLocalBlogFile($newPath);
                }
                $validMsg   = '!Oops Something went wrong Please try again later';
            }
        } else {
            $data['created_by'] = session('user_data')['id'];
            $insertId = $this->blogModel->insert($data);
            if ($insertId) {
                if(!empty($pointsData)) {
                    foreach($pointsData as &$key) {
                        $key['blog_id'] = $insertId;
                    }
                    unset($key);
                    $this->bloghighlights->insertBatch($pointsData);
                }
                if(!empty($uploadedPaths)) {
                    foreach ($uploadedPaths as $url) {
                        $this->blogimgModel->insert([
                            'blog_id'   => $insertId,
                            'image_url' => $url
                        ]);
                    }
                }
                if ($hasBlockPayload && !empty($blocksToSave)) {
                    foreach ($blocksToSave as &$b) {
                        $b['blog_id'] = $insertId;
                    }
                    unset($b);
                    $this->blogContentBlockModel->insertBatch($blocksToSave);
                }
            }
            $db->transComplete();

            if($insertId && $db->transStatus()) {
                $validStatus = true;
                $validMsg   = ($publishStatus === 'draft')
                    ? 'Blog Saved as Draft Successfully'
                    : 'Blog Published Successfully';
            }else{
                foreach ($movedFilePaths as $newPath) {
                    $this->deleteLocalBlogFile($newPath);
                }
                $validMsg   = '!Oops Something went wrong Please try again later';
            }
        }
        return $this->response->setJSON([
            'success'        => $validStatus,
            'message'        => $validMsg,
            'slug'           => $finalSlug,
            'publish_status' => $publishStatus,
        ]);
    }

    function list(){
        $validMsg = '';
        $status = false;
        if(!hasPermission('','create_blog')) {
            $validMsg = $message = lang('Custom.permissionDenied');
        }
        if(!$this->request->isAJAX()) {
          $validMsg = $message = lang('Custom.invalidRequest');
        }
        $status = false;
        $search = $this->request->getPost('search');
        $data = $this->blogModel->getData(false, $search);
        $dataPoints= [];
        if($data) {
            foreach($data as $news) {
                $newsId = $news['id'];
                if(!isset($dataPoints[$newsId])) {
                    $dataPoints[$newsId] = [
                        'careerId'       => encryptor($newsId),
                        'title'          => $news['title'],
                        'slug'           => $news['slug'] ?? '',
                        'publish_status' => $news['publish_status'] ?? 'published',
                        'shortnote'      => $news['short_note'],
                        'description'    => $news['description'],
                        'image'          => base_url($news['image']),
                        'type'           => $news['type'],
                        'highlights'     => [],
                    ];
                    if(!empty($news['pointId'])) {
                        $dataPoints[$newsId]['highlights'][] = [
                            'points'    => $news['points'],
                            'pointId'   => encryptor($news['pointId']),
                        ];
                    }

                }
                else{
                    if(!empty($news['pointId'])) {
                        $existingPoints = array_column($dataPoints[$newsId]['highlights'], 'pointId');
                        if(!in_array(encryptor($news['pointId']),$existingPoints)) {
                            $dataPoints[$newsId]['highlights'][] = [
                                'points'    => $news['points'],
                                'pointId'   => encryptor($news['pointId'])
                            ];
                        }
                    }

                }
            }
        }
        if($dataPoints) {
            $dataPoints = array_values($dataPoints);
            $status = true;
            $result = $dataPoints;
        }else{
            $result = 0;
        }
        return $this->response->setJSON(['success' => $status , 'result' => $result,'message' => $validMsg]);
    }

    public function getinfo($id=false) {
        $blogId = decryptor($id);
        $data = $this->blogModel->getData($blogId);
        $dataPoints= [];
        if($data) {
            $blocks = $this->blogContentBlockModel->getBlocksByBlogId((int) $blogId);
            $formattedBlocks = [];
            foreach ($blocks as $block) {
                $formattedBlocks[] = [
                    'id'         => (int) $block['id'],
                    'block_type' => $block['block_type'],
                    'content'    => $block['content'] ?? '',
                    'image_path' => validImg($block['image_path']) ?? '',
                    'image_url'  => !empty($block['image_path']) ? validImg($block['image_path']) : '',
                    'sort_order' => (int) $block['sort_order'],
                ];
            }

            foreach($data as $career) {
                $careerId = $career['id'];
                if(!isset($dataPoints[$careerId])) {
                    $dataPoints[$careerId] = [
                        'careerId'         => encryptor($careerId),
                        'title'            => $career['title'],
                        'slug'             => $career['slug'] ?? '',
                        'page_title'       => $career['page_title'] ?? '',
                        'meta_keywords'    => $career['meta_keywords'] ?? '',
                        'meta_description' => $career['meta_description'] ?? '',
                        'disclaimer'       => $career['disclaimer'] ?? '',
                        'og_title'         => $career['og_title'] ?? '',
                        'og_description'   => $career['og_description'] ?? '',
                        'og_image'         => $career['og_image'] ?? '',
                        'canonical_url'    => $career['canonical_url'] ?? '',
                        'meta_robots'      => $career['meta_robots'] ?? 'index, follow',
                        'publish_status'   => $career['publish_status'] ?? 'published',
                        'published_at'     => $career['published_at'] ?? '',
                        'shortnote'        => $career['short_note'],
                        'description'      => $career['description'],
                        'image'            => validImg($career['image']),
                        'type'             => $career['type'],
                        'highlights'       => [],
                        'gallery'          => [],
                        'content_blocks'   => $formattedBlocks,
                    ];
                    if(!empty($career['pointId'])) {
                        $dataPoints[$careerId]['highlights'][] = [
                            'points'    => $career['points'],
                            'pointId'   => encryptor($career['pointId']),
                        ];
                    }
                    if(!empty($career['imgId'])) { 
                        $dataPoints[$careerId]['gallery'][] = [
                            'img'      => $career['image_url'],
                            'imgId'  => encryptor($career['imgId']),
                        ];
                    }
                }
                else{
                    if (!empty($career['pointId'])) {
                        $existingPointIds = array_column($dataPoints[$careerId]['highlights'], 'pointId');
                        if (!in_array(encryptor($career['pointId']), $existingPointIds)) {
                            $dataPoints[$careerId]['highlights'][] = [
                                'points'  => $career['points'],
                                'pointId' => encryptor($career['pointId']),
                            ];
                        }
                    }
                    if(!empty($career['imgId'])) {
                        $exsitingGalleryId = array_column( $dataPoints[$careerId]['gallery'],'imgId');
                        if(!in_array( encryptor($career['imgId']),$exsitingGalleryId)) {
                            $dataPoints[$careerId]['gallery'][] = [
                                'img'      => $career['image_url'],
                                'imgId'  => encryptor($career['imgId'])
                            ];
                        }
                    }
                }
            }
            $data = array_values($dataPoints);
            return $this->response->setJSON($data);
        }
        return $this->response->setJSON(['error' => 'Feedback not found']);
    }

    public function delete($id) {
        if(!hasPermission('','delete_blog')) {
            return $this->response->setJSON(['success' => false , 'message' => lang('Custom.permissionDenied')]);
        }
        if(!$this->request->isAJAX()) {
            return $this->response->setJSON(['success' => false , 'message' => lang('Custom.invalidRequest')]);
        }

        $status = false;
        $msg = '';
        $blogId = (int) decryptor($id);
        $item = $this->blogModel->find($blogId);
        if($item) {
            $blocks = $this->blogContentBlockModel->getBlocksByBlogId($blogId);
            $blockImagePaths = [];
            foreach ($blocks as $block) {
                if ($block['block_type'] === 'image' && !empty($block['image_path'])) {
                    $blockImagePaths[] = $block['image_path'];
                }
            }

            $db = \Config\Database::connect();
            $db->transStart();
            $this->blogContentBlockModel->where('blog_id', $blogId)->delete();
            $this->bloghighlights->where('blog_id', $blogId)->delete();
            $this->blogimgModel->where('blog_id', $blogId)->delete();
            $this->blogModel->where(['id' => $blogId])->delete();
            $db->transComplete();

            if($db->transStatus()) {
                foreach (array_unique($blockImagePaths) as $imgPath) {
                    $this->deleteBlogImageIfUnused($imgPath);
                }
                $status  = true;
                $msg = 'Successfully Deleted';
            }else{
                $msg = '!Opps try agian';
            }
        }else{
            $msg = '!Opps try agian';
        }
        return $this->response->setJSON(['success' => $status , 'message' => $msg]);
    }

    public function glleryDelete($id) {
        if(!hasPermission('','delete_blog')) {
            return $this->response->setJSON(['success' => false , 'message' => lang('Custom.permissionDenied')]);
        }
        if(!$this->request->isAJAX()) {
            return $this->response->setJSON(['success' => false , 'message' => lang('Custom.invalidRequest')]);
        }

        if(empty($id)) {
            return $this->response->setJSON(['success' => false , 'message' => 'ddss d']);
        }
        $status = false;
        $msg = '';
        $item = $this->blogimgModel->find(decryptor($id));
        if($item) {
            if($this->blogimgModel->where(['id' => decryptor($id)])->delete()) {
                $status  = true;
                $msg = 'Successfully Deleted';
            }else{
                $msg = '!Opps try agian';
            }
        }else{
            $msg = '!Opps try agian';
        }
        return $this->response->setJSON(['success' => $status , 'message' => $msg]);
    }

    /**
     * Validate an uploaded block image (JPG, JPEG, PNG, WEBP, <= 5 MB, real image).
     */
    private function validateUploadedImage($file): ?string
    {
        if (!$file || !$file->isValid() || $file->hasMoved()) {
            return 'Invalid or failed image upload.';
        }

        if ($file->getSize() > self::MAX_IMAGE_BYTES) {
            return 'Image "' . $file->getClientName() . '" exceeds the 5 MB size limit.';
        }

        $mime = strtolower((string) $file->getMimeType());
        $ext = strtolower((string) ($file->guessExtension() ?: $file->getClientExtension()));
        $clientExt = strtolower((string) $file->getClientExtension());

        if (!in_array($mime, self::ALLOWED_MIMES, true)) {
            return 'Unsupported image format for "' . $file->getClientName() . '". Allowed: JPG, JPEG, PNG, WEBP.';
        }

        if (!in_array($ext, self::ALLOWED_EXTENSIONS, true) && !in_array($clientExt, self::ALLOWED_EXTENSIONS, true)) {
            return 'Unsupported file extension for "' . $file->getClientName() . '". Allowed: JPG, JPEG, PNG, WEBP.';
        }

        $tempPath = $file->getTempName();
        if (empty($tempPath) || @getimagesize($tempPath) === false) {
            return 'File "' . $file->getClientName() . '" is not a valid image.';
        }

        return null;
    }

    /**
     * Remove a blog content image file if no other block row still references it.
     */
    private function deleteBlogImageIfUnused(string $relativePath): void
    {
        if ($relativePath === '') {
            return;
        }
        $count = $this->blogContentBlockModel->where('image_path', $relativePath)->countAllResults();
        if ($count === 0) {
            $this->deleteLocalBlogFile($relativePath);
        }
    }

    /**
     * Safely delete a local file inside uploads/blogs/.
     */
    private function deleteLocalBlogFile(string $relativePath): void
    {
        $normalized = ltrim(str_replace('\\', '/', $relativePath), '/');
        if (strpos($normalized, 'uploads/blogs/') !== 0 || strpos($normalized, '..') !== false) {
            return;
        }
        $fullPath = FCPATH . str_replace('/', DIRECTORY_SEPARATOR, $normalized);
        if (is_file($fullPath)) {
            @unlink($fullPath);
        }
    }

    /**
     * Sanitize rich text HTML produced by TinyMCE while preserving headings, lists, links, and formatting.
     */
    private function sanitizeRichHtml(string $html): string
    {
        if ($html === '') {
            return '';
        }

        $allowedTags = '<p><br><h1><h2><h3><h4><h5><h6><strong><b><em><i><u><s><ul><ol><li><a><blockquote><table><thead><tbody><tr><th><td><span><div><hr>';
        $cleaned = strip_tags($html, $allowedTags);
        // Strip inline event handlers (onload, onclick, onerror, etc.)
        $cleaned = preg_replace('/\s+on[a-z]+\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]*)/i', '', $cleaned);
        // Neutralize javascript:/data: href/src attributes
        $cleaned = preg_replace('/\b(href|src)\s*=\s*(["\'])\s*(?:javascript|vbscript|data):[^"\']*\2/i', '$1=$2#$2', $cleaned);

        return trim((string) $cleaned);
    }
}
