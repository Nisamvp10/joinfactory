<?php
namespace App\Controllers\admin;

use CodeIgniter\Controller;
use App\Models\ServiceModel;
use App\Controllers\UploadImages;
use App\Models\ServicehighlightsModel;
use App\Models\ServicegalleryModel;
use App\Models\VariantsModel;
use App\Models\CategoryModel;
use App\Models\serviceSubImagesModel;
use App\Models\ServiceSubQuestionModel;
use App\Models\ServiceSubQuestionImageModel;

class ServiceController extends Controller {
    private const MAX_SUBQ_IMAGE_BYTES = 5242880; // 5 MB
    private const ALLOWED_SUBQ_IMAGE_MIMES = ['image/jpeg', 'image/pjpeg', 'image/png', 'image/webp'];
    private const ALLOWED_SUBQ_IMAGE_EXTS  = ['jpg', 'jpeg', 'png', 'webp'];

    protected $serviceModel;
    protected $imgUploader;
    protected $servicehighlightModel;
    protected $serviceimgModel;
    protected $variantModel;
    protected $categoryModel;
    protected $subImages;
    protected $subQuestionModel;
    protected $subQuestionImageModel;

    function __construct() {
        $this->serviceModel          = new ServiceModel();
        $this->imgUploader           = new UploadImages();
        $this->servicehighlightModel = new ServicehighlightsModel();
        $this->serviceimgModel       = new ServicegalleryModel();
        $this->variantModel          = new VariantsModel();
        $this->categoryModel         = new CategoryModel();
        $this->subImages             = new serviceSubImagesModel();
        $this->subQuestionModel      = new ServiceSubQuestionModel();
        $this->subQuestionImageModel = new ServiceSubQuestionImageModel();
    }
     public function index() {
        $page = (hasPermission('','service') ?  ucwords(string: getappdata('services')) : lang('Custom.permissionDenied'));
        $route = (hasPermission('','service') ? 'admin/services/index' :'admin/pages-error-404');
        $categories = $this->categoryModel->where(['is_active' => 1,'parent_id'=>0])->findAll();
        return view($route,compact('page','categories'));
    }

    public function subcategories($id) {
        $subcategories = $this->categoryModel->where(['is_active' => 1,'parent_id'=>$id])->findAll();
        return $this->response->setJSON(['success'=>true,'categories'=>$subcategories]);
    }

    public function save () {
        if(!hasPermission('','create_service')) {
            return $this->response->setJSON(['success' => false , 'message' => lang('Custom.permissionDenied')]);
        }
        if(!$this->request->isAJAX()) {
            return $this->response->setJSON(['success' => false , 'message' => lang('Custom.invalidRequest')]);
        }
        $rules = [
            'title' => 'required|min_length[2]',
            'note'  => 'required|min_length[2]|max_length[800]',
            'category'  => 'required',
            //'variant_main_title'  => 'required|min_length[2]',
        ];
        if(!$this->validate($rules)) {
            return $this->response->setJSON(['success' => false , 'errors' => $this->validator->getErrors()]);
        }
        $pointsErrors = [];
        $points = $this->request->getPost('points');
        $remark = $this->request->getPost('remark');
        $subcategory = $this->request->getPost('subcategory');
        $mainCateno  = $this->request->getPost('mainCateno');
        // foreach($points as $i => $point) {
        //     if(empty($point)) {
        //         $pointsErrors["points.$i"] = "Point is required.";
        //     }
        //     if(empty($remark[$i])) {
        //         $pointsErrors["remark.$i"] = "Description is required.";
        //     }
        // }

        if(!empty($pointsErrors)) {
            return $this->response->setJSON(['success' => false , 'pointsErrors' =>$pointsErrors]);
        }
        // Variant / Main Question & Sub-Question validation
        $variantErrors        = [];
        $subQuestionErrors    = [];
        $varintTitle          = (array) ($this->request->getPost('variant_title') ?? []);
        $variant_notes        = (array) ($this->request->getPost('variant_notes') ?? []);
        $variantIds           = (array) ($this->request->getPost('variantId') ?? []);
        $variantKeys          = (array) ($this->request->getPost('variant_key') ?? []);
        $variantSortOrders    = (array) ($this->request->getPost('variant_sort_order') ?? []);
        $subQuestionsPost     = (array) ($this->request->getPost('sub_questions') ?? []);
        $subQuestionsPresent  = $this->request->getPost('sub_questions_present') === '1';
        $subqExistingPost     = (array) ($this->request->getPost('subq_existing') ?? []);
        $subqNewMetaPost      = (array) ($this->request->getPost('subq_new_meta') ?? []);
        $allFiles             = $this->request->getFiles();
        $variantFiles         = (array) ($allFiles['variant'] ?? []);
        $subqFiles            = (array) ($allFiles['subq_files'] ?? []);
        $subqReplaceFiles     = (array) ($allFiles['subq_replace'] ?? []);

        foreach ($varintTitle as $i => $varinats) {
            $vKey = (string) ($variantKeys[$i] ?? $i);
            $vSubQuestions = isset($subQuestionsPost[$vKey]) && is_array($subQuestionsPost[$vKey])
                ? $subQuestionsPost[$vKey]
                : [];
            $hasNonEmptySubQ = false;
            foreach ($vSubQuestions as $sqRow) {
                if (trim((string) ($sqRow['title'] ?? '')) !== '' || trim(strip_tags((string) ($sqRow['description'] ?? ''))) !== '') {
                    $hasNonEmptySubQ = true;
                    break;
                }
            }

            if (trim((string) $varinats) === '') {
                $variantErrors["variant_title.$i"] = "Main Question / Variant Title is required.";
            }
            if (trim((string) ($variant_notes[$i] ?? '')) === '' && !$hasNonEmptySubQ) {
                $variantErrors["variant_notes.$i"] = "Description is required unless Sub Questions are added.";
            }

            if ($subQuestionsPresent) {
                foreach ($vSubQuestions as $sqKey => $sqRow) {
                    $sqTitle = trim((string) ($sqRow['title'] ?? ''));
                    $sqDesc  = trim((string) ($sqRow['description'] ?? ''));
                    $hasExistingImgs = !empty($subqExistingPost[$vKey][$sqKey]);
                    $hasNewImgs      = !empty($subqFiles[$vKey][$sqKey]);

                    if ($sqTitle === '' && ($sqDesc !== '' || $hasExistingImgs || $hasNewImgs)) {
                        $subQuestionErrors[] = "Sub Question title is required under Main Question #" . ($i + 1) . ".";
                    }

                    if (!empty($subqFiles[$vKey][$sqKey]) && is_array($subqFiles[$vKey][$sqKey])) {
                        foreach ($subqFiles[$vKey][$sqKey] as $file) {
                            $err = $this->validateSubQuestionImage($file);
                            if ($err !== null) {
                                $subQuestionErrors[] = $err;
                            }
                        }
                    }

                    if (!empty($subqReplaceFiles[$vKey][$sqKey]) && is_array($subqReplaceFiles[$vKey][$sqKey])) {
                        foreach ($subqReplaceFiles[$vKey][$sqKey] as $file) {
                            if ($file && $file->getError() !== UPLOAD_ERR_NO_FILE) {
                                $err = $this->validateSubQuestionImage($file);
                                if ($err !== null) {
                                    $subQuestionErrors[] = $err;
                                }
                            }
                        }
                    }
                }
            }
        }

        if (!empty($variantErrors) || !empty($subQuestionErrors)) {
            return $this->response->setJSON([
                'success'           => false,
                'variantErrors'     => $variantErrors,
                'subQuestionErrors' => $subQuestionErrors,
                'message'           => !empty($subQuestionErrors) ? $subQuestionErrors[0] : 'Please check the required fields.',
            ]);
        }
        
        $pointsData = [];
        if(!empty($points)) {
            foreach($points as $i => $pnt) {
                $pointsData[] = [
                    'points' => $pnt,
                    'remarks' => $remark[$i]
                ];
            }
        }
       // print_r($pointsData);exit();
        $file = $this->request->getFile('file');
        $selectedImage = $this->request->getPost('selected_image');

        if ($file && $file->isValid() && !$file->hasMoved()) {
            // Upload new image
            $upload = json_decode($this->imgUploader->uploadimg($file, 'news'), true);
            $imagePath = ($upload['status'] == true ? base_url($upload['file']) : '');
        } else {
            // Keep old image if no new upload
            $imagePath = $selectedImage;
        }

        $fileIcon = $this->request->getFile('iconfile');
        $selectedImage = $this->request->getPost('selected_icons');

        if ($fileIcon && $fileIcon->isValid() && !$file->hasMoved()) {
            // Upload new image
            $upload = json_decode($this->imgUploader->uploadimg($fileIcon, 'icons'), true);
            $iconPath = ($upload['status'] == true ? base_url($upload['file']) : '');
        } else {
            // Keep old image if no new upload
            $iconPath = $selectedImage;
        }

        // multiple Images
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
                $uploadPath =  './uploads/products/' . $fileName;

                if (!is_dir(dirname($uploadPath))) {
                    mkdir(dirname($uploadPath), 0777, true);
                }
                file_put_contents($uploadPath, $data);
                $uploadedPaths[] = base_url('./uploads/products/' . $fileName);
                } else {
                    $uploadedPaths[] = $img;
                }
            }
        }
        // close Multi section
        $id = decryptor($this->request->getPost('itmId'));
        $id = is_numeric($id) ? (int) $id : 0;

        $data = [
            'title'          => $this->request->getPost('title'),
            'description'    => $this->request->getPost('description'),
            'short_note'     => $this->request->getPost('note'),
            'category_id'    => $this->request->getPost('category'),
            'sub_category'   => $subcategory,
            'maincate_order' => $mainCateno,
            'point_title'    => $this->request->getPost('pointtitle'),
            'variant_title'  => 'DR',
        ];

        if (!empty($imagePath)) {
            $data['image'] = $imagePath;
        }
        if (!empty($iconPath)) {
            $data['icon'] = $iconPath;
        }

        $validStatus = false;
        $validMsg    = '';
        $filesToDeleteAfterCommit = [];

        $db = \Config\Database::connect();
        $db->transStart();

        if ($id > 0) {
            $data['updated_by'] = session('user_data')['id'] ?? 0;
            $data['updated_at'] = date('Y-m-d H:i:s');

            if (!$this->serviceModel->update($id, $data)) {
                $db->transRollback();
                return $this->response->setJSON([
                    'success' => false,
                    'message' => '!Oops Something went wrong Please try again later',
                ]);
            }

            if (!empty($points)) {
                $this->servicehighlightModel->where('service_id', $id)->delete();
                foreach ($points as $i => $point) {
                    if (!empty($point)) {
                        $this->servicehighlightModel->insert([
                            'service_id' => $id,
                            'points'     => $point,
                            'remarks'    => $remark[$i] ?? '',
                        ]);
                    }
                }
            }

            if (!empty($uploadedPaths)) {
                foreach ($uploadedPaths as $url) {
                    $this->serviceimgModel->insert([
                        'service_id' => $id,
                        'image_url'  => $url,
                    ]);
                }
            }

            $filesToDeleteAfterCommit = $this->syncVariantsAndSubQuestions(
                $id,
                $varintTitle,
                $variant_notes,
                $variantIds,
                $variantKeys,
                $variantSortOrders,
                $variantFiles,
                $subQuestionsPresent,
                $subQuestionsPost,
                $subqExistingPost,
                $subqFiles,
                $subqNewMetaPost,
                $subqReplaceFiles
            );

            $validMsg = getappdata('services') . ' Updated Successfully';
        } else {
            $data['created_by'] = session('user_data')['id'] ?? 0;
            $insertId = $this->serviceModel->insert($data, true);

            if (!$insertId) {
                $db->transRollback();
                return $this->response->setJSON([
                    'success' => false,
                    'message' => '!Oops Something went wrong Please try again later',
                ]);
            }

            if (!empty($pointsData)) {
                foreach ($pointsData as &$key) {
                    $key['service_id'] = $insertId;
                }
                unset($key);
                $this->servicehighlightModel->insertBatch($pointsData);
            }

            if (!empty($uploadedPaths)) {
                foreach ($uploadedPaths as $url) {
                    $this->serviceimgModel->insert([
                        'service_id' => $insertId,
                        'image_url'  => $url,
                    ]);
                }
            }

            $filesToDeleteAfterCommit = $this->syncVariantsAndSubQuestions(
                (int) $insertId,
                $varintTitle,
                $variant_notes,
                $variantIds,
                $variantKeys,
                $variantSortOrders,
                $variantFiles,
                $subQuestionsPresent,
                $subQuestionsPost,
                $subqExistingPost,
                $subqFiles,
                $subqNewMetaPost,
                $subqReplaceFiles
            );

            $validMsg = 'New ' . getappdata('services') . ' Added Successfully';
        }

        $db->transComplete();

        if ($db->transStatus() === false) {
            return $this->response->setJSON([
                'success' => false,
                'message' => '!Oops Something went wrong while saving service content.',
            ]);
        }

        $this->cleanupRemovedSubQuestionFiles($filesToDeleteAfterCommit);
        $validStatus = true;

        return $this->response->setJSON(['success' => $validStatus, 'message' => $validMsg]);
    }

    function list(){
        $validMsg = '';
        $status = false;
        if(!hasPermission('','create_service')) {
            $validMsg = $message = lang('Custom.permissionDenied');
        }
        if(!$this->request->isAJAX()) {
          $validMsg = $message = lang('Custom.invalidRequest');
        }
        $status = false;
        $search = $this->request->getPost('search');
        $data = $this->serviceModel->getData('',$search);
        $dataPoints= [];
        if($data) {
            foreach($data as $news) {
                $newsId = $news['id'];
                if(!isset($dataPoints[$newsId])) {
                    $dataPoints[$newsId] = [
                        'careerId'    => encryptor($newsId),
                        'title'       => $news['title'],
                        'shortnote'  =>  $news['short_note'],
                        'description' => $news['description'],
                        'image'       => $news['image'],
                        'type'        => $news['category_id'],
                        'icon'        => $news['icon'],
                        'highlights'  => [],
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
   public function getinfo($id = false)
{
    $data = $this->serviceModel->getData(decryptor($id));

    $dataPoints = [];

    if ($data) {

        foreach ($data as $row) {

            $rowId = $row['id'];

            /* ===============================
               SERVICE INIT
            =============================== */
            if (!isset($dataPoints[$rowId])) {

                $dataPoints[$rowId] = [
                    'careerId'      => encryptor($rowId),
                    'title'         => $row['title'],
                    'shortnote'     => $row['short_note'],
                    'description'   => $row['description'],
                    'image'         => $row['image'],
                    'type'          => $row['category_id'],
                    'subcategoryId' => $row['sub_category'],
                    'variant_title' => $row['variant_title'],
                    'point_title'   => $row['point_title'],
                    'icon'          => $row['icon'],
                    'maincate_order' => $row['maincate_order'],
                    'highlights'    => [],
                    'gallery'       => [],
                    'variants'      => []
                ];
            }

            /* ===============================
               HIGHLIGHTS
            =============================== */
            if (!empty($row['pointId'])) {

                $existingPointIds = array_column($dataPoints[$rowId]['highlights'],'pointId');

                if (!in_array(encryptor($row['pointId']), $existingPointIds)) {

                    $dataPoints[$rowId]['highlights'][] = [
                        'points'  => $row['points'],
                        'remark'  => $row['remarks'],
                        'pointId' => encryptor($row['pointId'])
                    ];
                }
            }

            /* ===============================
               GALLERY
            =============================== */
            if (!empty($row['imgId'])) {

                $existingGalleryIds = array_column(
                    $dataPoints[$rowId]['gallery'],
                    'imgId'
                );

                if (!in_array(encryptor($row['imgId']), $existingGalleryIds)) {

                    $dataPoints[$rowId]['gallery'][] = [
                        'img'   => $row['image_url'],
                        'imgId' => encryptor($row['imgId'])
                    ];
                }
            }

            /* ===============================
               VARIANTS + SUB IMAGES
            =============================== */
            if (!empty($row['varintId'])) {

                // find variant index
                $variantIndex = null;

                foreach ($dataPoints[$rowId]['variants'] as $k => $v) {
                    if ($v['varintId'] == $row['varintId']) {
                        $variantIndex = $k;
                        break;
                    }
                }

                /* ---------- CREATE VARIANT ---------- */
                if ($variantIndex === null) {

                    $dataPoints[$rowId]['variants'][] = [
                        'varintId'           => $row['varintId'],
                        'varintTitle'        => $row['varinttitle'],
                        'varintdescription'  => $row['variantdesc'],
                        'sortOrder'          => (int) ($row['variant_sort_order'] ?? 0),
                        'image'              => $row['varintImg']
                            ? base_url($row['varintImg'])
                            : base_url('uploads/default.png'),
                        'subImages'          => [],
                        'subQuestions'       => [],
                    ];

                    $variantIndex = array_key_last(
                        $dataPoints[$rowId]['variants']
                    );
                }

                /* ---------- ADD SUB IMAGES ---------- */
                if (!empty($row['subimgId'])) {

                    $existingSubIds = array_column($dataPoints[$rowId]['variants'][$variantIndex]['subImages'],'id');

                    if (!in_array($row['subimgId'], $existingSubIds)) {

                        $dataPoints[$rowId]['variants'][$variantIndex]['subImages'][] = [
                            'id'    => $row['subimgId'],
                            'image' => validImg($row['subImage'])
                        ];
                    }
                }
            }
        }

        $variantIds = [];
        foreach ($dataPoints as $dp) {
            foreach ($dp['variants'] as $v) {
                $variantIds[] = (int) $v['varintId'];
            }
        }
        $subQGrouped = $this->subQuestionModel->getGroupedByVariantIds($variantIds, true);
        foreach ($dataPoints as $dpKey => $dp) {
            foreach ($dp['variants'] as $vIdx => $v) {
                $vId = (int) $v['varintId'];
                $dataPoints[$dpKey]['variants'][$vIdx]['subQuestions'] = $subQGrouped[$vId] ?? [];
            }
        }

        return $this->response->setJSON(array_values($dataPoints));
    }

    return $this->response->setJSON(['error' => 'Feedback not found']);
}

    public function delete($id) {
        if(!hasPermission('','delete_service')) {
            return $this->response->setJSON(['success' => false , 'message' => lang('Custom.permissionDenied')]);
        }
        if(!$this->request->isAJAX()) {
            return $this->response->setJSON(['success' => false , 'message' => lang('Custom.invalidRequest')]);
        }
      
        $status = false;
        $msg = '';
        $item = $this->serviceModel->find(decryptor($id));
        if($item) {
            if($this->serviceModel->where(['id' => decryptor($id)])->delete()) {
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
        if(!hasPermission('','delete_service')) {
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
        $item = $this->serviceimgModel->find(decryptor($id));
        if($item) {
            if($this->serviceimgModel->where(['id' => decryptor($id)])->delete()) {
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
    public function deleteVariantGallery($id) {
        if(!hasPermission('','delete_service')) {
            return $this->response->setJSON(['success' => false , 'message' => lang('Custom.permissionDenied')]);
        }
        if(!$this->request->isAJAX()) {
            return $this->response->setJSON(['success' => false , 'message' => lang('Custom.invalidRequest')]);
        }
       
        if(empty($id)) {
            return $this->response->setJSON(['success' => false , 'message' => 'Invalid image ID']);
        }
        $status = false;
        $msg = '';
        $decoded = decryptor($id);
        $targetId = (is_numeric($decoded) && (int) $decoded > 0)
            ? (int) $decoded
            : (is_numeric($id) ? (int) $id : 0);

        $item = $targetId > 0 ? $this->subImages->find($targetId) : null;
        if($item) {
            if($this->subImages->where(['id' => $targetId])->delete()) {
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
     * Validate an uploaded Sub Question image (JPG, JPEG, PNG, WEBP, <= 5 MB).
     */
    private function validateSubQuestionImage($file): ?string
    {
        if (!$file || !$file->isValid() || $file->hasMoved()) {
            return 'Invalid uploaded image file.';
        }

        if ($file->getSize() > self::MAX_SUBQ_IMAGE_BYTES) {
            return 'Image "' . $file->getClientName() . '" exceeds the 5 MB size limit.';
        }

        $mime      = strtolower((string) $file->getMimeType());
        $ext       = strtolower((string) ($file->guessExtension() ?: $file->getClientExtension()));
        $clientExt = strtolower((string) $file->getClientExtension());

        if (!in_array($mime, self::ALLOWED_SUBQ_IMAGE_MIMES, true)) {
            return 'Unsupported image format for "' . $file->getClientName() . '". Allowed: JPG, JPEG, PNG, WEBP.';
        }

        if (!in_array($ext, self::ALLOWED_SUBQ_IMAGE_EXTS, true) && !in_array($clientExt, self::ALLOWED_SUBQ_IMAGE_EXTS, true)) {
            return 'Unsupported file extension for "' . $file->getClientName() . '". Allowed: JPG, JPEG, PNG, WEBP.';
        }

        if (@getimagesize($file->getTempName()) === false) {
            return 'File "' . $file->getClientName() . '" is not a valid image.';
        }

        return null;
    }

    /**
     * Move a validated Sub Question image into uploads/services/sub_questions.
     */
    private function moveSubQuestionImage($file): ?string
    {
        if (!$file || !$file->isValid() || $file->hasMoved()) {
            return null;
        }

        $relDir  = 'uploads/services/sub_questions';
        $absDir  = FCPATH . $relDir;
        if (!is_dir($absDir)) {
            mkdir($absDir, 0777, true);
        }

        $newName = $file->getRandomName();
        $file->move($absDir, $newName);

        return $relDir . '/' . $newName;
    }

    /**
     * Sync Main Questions (variants), legacy variant images, and Sub Questions with their images.
     *
     * @return string[] Relative file paths eligible for post-commit cleanup
     */
    private function syncVariantsAndSubQuestions(
        int $serviceId,
        array $varintTitle,
        array $variantNotes,
        array $variantIds,
        array $variantKeys,
        array $variantSortOrders,
        array $variantFiles,
        bool $subQuestionsPresent,
        array $subQuestionsPost,
        array $subqExistingPost,
        array $subqFiles,
        array $subqNewMetaPost,
        array $subqReplaceFiles
    ): array {
        $existing       = $this->variantModel->where('service_id', $serviceId)->findAll();
        $existingIds    = array_map('intval', array_column($existing, 'id'));
        $keepVariantIds = [];
        $filesToDelete  = [];
        $userId         = (int) (session('user_data')['id'] ?? 0);

        foreach ($varintTitle as $i => $title) {
            $vKey      = (string) ($variantKeys[$i] ?? $i);
            $variantId = isset($variantIds[$i]) && is_numeric($variantIds[$i]) ? (int) $variantIds[$i] : 0;
            $note      = (string) ($variantNotes[$i] ?? '');
            $sortOrder = isset($variantSortOrders[$i]) && is_numeric($variantSortOrders[$i]) ? (int) $variantSortOrders[$i] : (int) $i;

            if ($variantId > 0 && in_array($variantId, $existingIds, true)) {
                $this->variantModel->update($variantId, [
                    'title'      => $title,
                    'short_note' => $note,
                    'sort_order' => $sortOrder,
                ]);
            } else {
                $variantId = (int) $this->variantModel->insert([
                    'service_id' => $serviceId,
                    'title'      => $title,
                    'short_note' => $note,
                    'image'      => null,
                    'sort_order' => $sortOrder,
                    'created_by' => $userId,
                ], true);
            }

            if ($variantId <= 0) {
                continue;
            }

            $keepVariantIds[] = $variantId;

            // Preserve legacy variant image upload support (keyed by $vKey or numeric index $i)
            $legacyFilesForVariant = $variantFiles[$vKey] ?? ($variantFiles[$i] ?? []);
            if (is_array($legacyFilesForVariant)) {
                foreach ($legacyFilesForVariant as $file) {
                    if ($file && $file->isValid() && !$file->hasMoved()) {
                        $newName = $file->getRandomName();
                        $path    = FCPATH . 'uploads/variants/';
                        if (!is_dir($path)) {
                            mkdir($path, 0777, true);
                        }
                        $file->move($path, $newName);
                        $this->subImages->insert([
                            'service_id' => $variantId,
                            'image'      => 'uploads/variants/' . $newName,
                        ]);
                    }
                }
            }

            if ($subQuestionsPresent) {
                $vSubQs      = isset($subQuestionsPost[$vKey]) && is_array($subQuestionsPost[$vKey]) ? $subQuestionsPost[$vKey] : [];
                $vExisting   = isset($subqExistingPost[$vKey]) && is_array($subqExistingPost[$vKey]) ? $subqExistingPost[$vKey] : [];
                $vNewFiles   = isset($subqFiles[$vKey]) && is_array($subqFiles[$vKey]) ? $subqFiles[$vKey] : [];
                $vNewMeta    = isset($subqNewMetaPost[$vKey]) && is_array($subqNewMetaPost[$vKey]) ? $subqNewMetaPost[$vKey] : [];
                $vRepFiles   = isset($subqReplaceFiles[$vKey]) && is_array($subqReplaceFiles[$vKey]) ? $subqReplaceFiles[$vKey] : [];

                $removed = $this->syncSubQuestionsForVariant($variantId, $vSubQs, $vExisting, $vNewFiles, $vNewMeta, $vRepFiles);
                if (!empty($removed)) {
                    $filesToDelete = array_merge($filesToDelete, $removed);
                }
            }
        }

        // Delete removed Main Questions and gather any sub-question image files for post-commit cleanup
        if (!empty($existingIds)) {
            $deleteIds = array_values(array_diff($existingIds, $keepVariantIds));
            if (!empty($deleteIds)) {
                $db = \Config\Database::connect();
                $orphanImgs = $db->table('service_sub_question_images as sqi')
                    ->select('sqi.image')
                    ->join('service_sub_questions as sq', 'sq.id = sqi.sub_question_id')
                    ->whereIn('sq.variant_id', $deleteIds)
                    ->get()
                    ->getResultArray();
                foreach ($orphanImgs as $imgRow) {
                    if (!empty($imgRow['image'])) {
                        $filesToDelete[] = $imgRow['image'];
                    }
                }
                $this->variantModel->whereIn('id', $deleteIds)->delete();
            }
        }

        return $filesToDelete;
    }

    /**
     * Sync Sub Questions and their preserved/new/replaced images for one Main Question (variant).
     *
     * @return string[]
     */
    private function syncSubQuestionsForVariant(
        int $variantId,
        array $subQuestions,
        array $existingImgsByKey,
        array $newFilesByKey,
        array $newMetaByKey,
        array $replaceFilesByKey
    ): array {
        $existingSubQs    = $this->subQuestionModel->where('variant_id', $variantId)->findAll();
        $existingSubQIds  = array_map('intval', array_column($existingSubQs, 'id'));
        $keepSubQIds      = [];
        $filesToDelete    = [];

        $orderCounter = 0;
        foreach ($subQuestions as $sqKey => $sqRow) {
            if (!is_array($sqRow)) {
                continue;
            }
            $title = trim((string) ($sqRow['title'] ?? ''));
            $desc  = (string) ($sqRow['description'] ?? '');
            if ($title === '' && trim(strip_tags($desc)) === '' && empty($existingImgsByKey[$sqKey]) && empty($newFilesByKey[$sqKey])) {
                continue;
            }

            $sqId      = isset($sqRow['id']) && is_numeric($sqRow['id']) ? (int) $sqRow['id'] : 0;
            $sortOrder = isset($sqRow['sort_order']) && is_numeric($sqRow['sort_order']) ? (int) $sqRow['sort_order'] : $orderCounter;
            $orderCounter++;

            if ($sqId > 0 && in_array($sqId, $existingSubQIds, true)) {
                $this->subQuestionModel->update($sqId, [
                    'title'       => $title,
                    'description' => $desc,
                    'sort_order'  => $sortOrder,
                    'is_active'   => 1,
                ]);
            } else {
                $sqId = (int) $this->subQuestionModel->insert([
                    'variant_id'  => $variantId,
                    'title'       => $title,
                    'description' => $desc,
                    'sort_order'  => $sortOrder,
                    'is_active'   => 1,
                ], true);
            }

            if ($sqId <= 0) {
                continue;
            }
            $keepSubQIds[] = $sqId;

            // 1. Preserve & update existing images unless explicitly removed
            $dbExistingImgs   = $this->subQuestionImageModel->where('sub_question_id', $sqId)->findAll();
            $dbExistingById   = [];
            foreach ($dbExistingImgs as $row) {
                $dbExistingById[(int) $row['id']] = $row;
            }

            $keepImgIds      = [];
            $submittedImgs   = isset($existingImgsByKey[$sqKey]) && is_array($existingImgsByKey[$sqKey]) ? $existingImgsByKey[$sqKey] : [];
            $repForSubQ      = isset($replaceFilesByKey[$sqKey]) && is_array($replaceFilesByKey[$sqKey]) ? $replaceFilesByKey[$sqKey] : [];

            foreach ($submittedImgs as $imgRow) {
                if (!is_array($imgRow) || empty($imgRow['id']) || !is_numeric($imgRow['id'])) {
                    continue;
                }
                $imgId = (int) $imgRow['id'];
                if (!isset($dbExistingById[$imgId])) {
                    continue;
                }
                $keepImgIds[] = $imgId;
                $updateImg = [
                    'caption'    => trim((string) ($imgRow['caption'] ?? '')),
                    'alt_text'   => trim((string) ($imgRow['alt_text'] ?? '')),
                    'sort_order' => isset($imgRow['sort_order']) && is_numeric($imgRow['sort_order']) ? (int) $imgRow['sort_order'] : 0,
                ];

                if (!empty($repForSubQ[$imgId]) && $repForSubQ[$imgId]->isValid() && !$repForSubQ[$imgId]->hasMoved()) {
                    $movedPath = $this->moveSubQuestionImage($repForSubQ[$imgId]);
                    if ($movedPath !== null) {
                        $filesToDelete[]   = $dbExistingById[$imgId]['image'];
                        $updateImg['image'] = $movedPath;
                    }
                }

                $this->subQuestionImageModel->update($imgId, $updateImg);
            }

            // Delete only explicitly removed existing images
            $deleteImgIds = array_values(array_diff(array_keys($dbExistingById), $keepImgIds));
            if (!empty($deleteImgIds)) {
                foreach ($deleteImgIds as $delImgId) {
                    $filesToDelete[] = $dbExistingById[$delImgId]['image'];
                }
                $this->subQuestionImageModel->whereIn('id', $deleteImgIds)->delete();
            }

            // 2. Append newly uploaded images without touching kept existing images
            $uploadedList = isset($newFilesByKey[$sqKey]) && is_array($newFilesByKey[$sqKey]) ? $newFilesByKey[$sqKey] : [];
            $metaList     = isset($newMetaByKey[$sqKey]) && is_array($newMetaByKey[$sqKey]) ? $newMetaByKey[$sqKey] : [];
            foreach ($uploadedList as $fIdx => $file) {
                $movedPath = $this->moveSubQuestionImage($file);
                if ($movedPath === null) {
                    continue;
                }
                $meta = isset($metaList[$fIdx]) && is_array($metaList[$fIdx]) ? $metaList[$fIdx] : [];
                $this->subQuestionImageModel->insert([
                    'sub_question_id' => $sqId,
                    'image'           => $movedPath,
                    'caption'         => trim((string) ($meta['caption'] ?? '')),
                    'alt_text'        => trim((string) ($meta['alt_text'] ?? '')),
                    'sort_order'      => isset($meta['sort_order']) && is_numeric($meta['sort_order']) ? (int) $meta['sort_order'] : $fIdx,
                    'is_active'       => 1,
                ]);
            }
        }

        // Remove deleted Sub Questions and record their image paths for cleanup
        $deleteSubQIds = array_values(array_diff($existingSubQIds, $keepSubQIds));
        if (!empty($deleteSubQIds)) {
            $delImgs = $this->subQuestionImageModel->whereIn('sub_question_id', $deleteSubQIds)->findAll();
            foreach ($delImgs as $imgRow) {
                if (!empty($imgRow['image'])) {
                    $filesToDelete[] = $imgRow['image'];
                }
            }
            $this->subQuestionModel->whereIn('id', $deleteSubQIds)->delete();
        }

        return $filesToDelete;
    }

    /**
     * Unlink unreferenced sub-question images from disk after DB commit.
     */
    private function cleanupRemovedSubQuestionFiles(array $paths): void
    {
        $paths = array_unique(array_filter($paths));
        foreach ($paths as $relPath) {
            $normalized = ltrim(str_replace('\\', '/', $relPath), '/');
            if (strpos($normalized, 'uploads/services/sub_questions/') !== 0) {
                continue;
            }
            $stillReferenced = $this->subQuestionImageModel->where('image', $normalized)->countAllResults();
            if ($stillReferenced === 0) {
                $absPath = FCPATH . $normalized;
                if (is_file($absPath)) {
                    @unlink($absPath);
                }
            }
        }
    }
}