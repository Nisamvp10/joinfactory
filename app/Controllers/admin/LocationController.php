<?php

namespace App\Controllers\admin;

use CodeIgniter\Controller;
use App\Models\ClinicLocationModel;
use App\Models\StartingLocationModel;

class LocationController extends Controller
{
    protected $clinicModel;
    protected $hubModel;

    private const MAX_IMAGE_BYTES = 5242880; // 5 MB
    private const ALLOWED_MIMES = ['image/jpeg', 'image/pjpeg', 'image/png', 'image/webp'];
    private const ALLOWED_EXTS = ['jpg', 'jpeg', 'png', 'webp'];

    public function __construct()
    {
        $this->clinicModel = new ClinicLocationModel();
        $this->hubModel = new StartingLocationModel();
    }

    private function canManageLocations(): bool
    {
        $userData = session('user_data') ?? [];
        $role = (int) ($userData['role'] ?? 0);
        if ($role === 1) {
            return true;
        }
        return (bool) (hasPermission('', 'view_branches') || hasPermission('', 'locations') || hasPermission('', 'settings'));
    }

    public function index()
    {
        if (!$this->canManageLocations()) {
            $page = lang('Custom.permissionDenied');
            return view('admin/pages-error-404', compact('page'));
        }

        $this->clinicModel->ensureTableAndSeed();
        $this->hubModel->ensureTableAndSeed();

        $page = 'Locations & Directions';
        $hubCategories = StartingLocationModel::CATEGORIES;
        $hasGoogleMapsKey = !empty(env('GOOGLE_MAPS_API_KEY', ''));

        return view('admin/locations/index', compact('page', 'hubCategories', 'hasGoogleMapsKey'));
    }

    public function listClinics()
    {
        if (!$this->canManageLocations()) {
            return $this->response->setJSON(['success' => false, 'message' => lang('Custom.permissionDenied')]);
        }
        if (!$this->request->isAJAX()) {
            return $this->response->setJSON(['success' => false, 'message' => lang('Custom.invalidRequest')]);
        }

        $this->clinicModel->ensureTableAndSeed();
        $search = trim((string) $this->request->getPost('search'));

        $builder = $this->clinicModel->orderBy('sort_order', 'ASC')->orderBy('id', 'ASC');
        if ($search !== '') {
            $builder->groupStart()
                ->like('name', $search)
                ->orLike('city_label', $search)
                ->orLike('address', $search)
                ->groupEnd();
        }
        $rows = $builder->findAll();

        foreach ($rows as &$r) {
            $r['enc_id'] = encryptor((string) $r['id']);
            $r['image_url'] = !empty($r['image']) ? validImg($r['image']) : '';
        }
        unset($r);

        return $this->response->setJSON(['success' => true, 'result' => $rows]);
    }

    public function getClinic($encId = false)
    {
        if (!$this->canManageLocations()) {
            return $this->response->setJSON(['success' => false, 'message' => lang('Custom.permissionDenied')]);
        }

        $id = (int) decryptor((string) $encId);
        $clinic = $this->clinicModel->find($id);
        if (!$clinic) {
            return $this->response->setJSON(['success' => false, 'message' => 'Clinic location not found.']);
        }

        $clinic['enc_id'] = encryptor((string) $clinic['id']);
        $clinic['image_url'] = !empty($clinic['image']) ? validImg($clinic['image']) : '';

        return $this->response->setJSON(['success' => true, 'data' => $clinic]);
    }

    public function saveClinic()
    {
        if (!$this->canManageLocations()) {
            return $this->response->setJSON(['success' => false, 'message' => lang('Custom.permissionDenied')]);
        }
        if (!$this->request->isAJAX()) {
            return $this->response->setJSON(['success' => false, 'message' => lang('Custom.invalidRequest')]);
        }

        $this->clinicModel->ensureTableAndSeed();

        $rules = [
            'name'            => 'required|min_length[2]|max_length[180]',
            'city_label'      => 'required|min_length[2]|max_length[120]',
            'address'         => 'required|min_length[5]|max_length[1000]',
            'phone'           => 'permit_empty|max_length[60]',
            'latitude'        => 'required|decimal|greater_than_equal_to[-90]|less_than_equal_to[90]',
            'longitude'       => 'required|decimal|greater_than_equal_to[-180]|less_than_equal_to[180]',
            'google_maps_url' => 'permit_empty|valid_url|max_length[500]',
            'sort_order'      => 'permit_empty|integer',
        ];
        if (!$this->validate($rules)) {
            return $this->response->setJSON(['success' => false, 'errors' => $this->validator->getErrors()]);
        }

        $id = (int) decryptor((string) $this->request->getPost('clinic_id'));
        $existing = $id > 0 ? $this->clinicModel->find($id) : null;

        $lat = (float) $this->request->getPost('latitude');
        $lng = (float) $this->request->getPost('longitude');
        $mapsUrl = trim(strip_tags((string) $this->request->getPost('google_maps_url')));
        if ($mapsUrl !== '' && !preg_match('#^https?://#i', $mapsUrl)) {
            return $this->response->setJSON([
                'success' => false,
                'errors'  => ['google_maps_url' => 'Google Maps URL must start with http:// or https://.'],
            ]);
        }
        if ($mapsUrl === '') {
            $mapsUrl = 'https://www.google.com/maps/search/?api=1&query=' . $lat . ',' . $lng;
        }

        $imagePath = $existing['image'] ?? null;
        $file = $this->request->getFile('image_file');
        if ($file && $file->getError() !== UPLOAD_ERR_NO_FILE) {
            if (!$file->isValid() || $file->hasMoved()) {
                return $this->response->setJSON(['success' => false, 'message' => 'Invalid image upload.']);
            }
            if ($file->getSize() > self::MAX_IMAGE_BYTES) {
                return $this->response->setJSON(['success' => false, 'message' => 'Clinic image exceeds 5 MB limit.']);
            }
            $mime = strtolower((string) $file->getMimeType());
            $ext = strtolower((string) ($file->guessExtension() ?: $file->getClientExtension()));
            if (!in_array($mime, self::ALLOWED_MIMES, true) || !in_array($ext, self::ALLOWED_EXTS, true) || @getimagesize($file->getTempName()) === false) {
                return $this->response->setJSON(['success' => false, 'message' => 'Unsupported clinic image format. Allowed: JPG, JPEG, PNG, WEBP.']);
            }

            $uploadDir = FCPATH . 'uploads' . DIRECTORY_SEPARATOR . 'clinics';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            $newName = 'clinic-' . bin2hex(random_bytes(6)) . '.' . $ext;
            $file->move($uploadDir, $newName);
            $imagePath = 'uploads/clinics/' . $newName;

            if (!empty($existing['image']) && strpos($existing['image'], 'uploads/clinics/') === 0) {
                $oldFull = FCPATH . str_replace('/', DIRECTORY_SEPARATOR, $existing['image']);
                if (is_file($oldFull)) {
                    @unlink($oldFull);
                }
            }
        }

        $payload = [
            'name'            => trim(strip_tags((string) $this->request->getPost('name'))),
            'city_label'      => trim(strip_tags((string) $this->request->getPost('city_label'))),
            'address'         => trim(strip_tags((string) $this->request->getPost('address'))),
            'description'     => trim(strip_tags((string) $this->request->getPost('description'))),
            'phone'           => trim(strip_tags((string) $this->request->getPost('phone'))),
            'latitude'        => $lat,
            'longitude'       => $lng,
            'google_maps_url' => $mapsUrl,
            'image'           => $imagePath,
            'is_active'       => $this->request->getPost('is_active') ? 1 : 0,
            'sort_order'      => (int) ($this->request->getPost('sort_order') ?: 0),
        ];

        if ($existing) {
            $ok = $this->clinicModel->update($id, $payload);
            $msg = $ok ? 'Clinic location updated successfully.' : 'Failed to update clinic location.';
        } else {
            $ok = (bool) $this->clinicModel->insert($payload);
            $msg = $ok ? 'Clinic location added successfully.' : 'Failed to add clinic location.';
        }

        return $this->response->setJSON(['success' => $ok, 'message' => $msg]);
    }

    public function toggleClinic($encId = false)
    {
        if (!$this->canManageLocations() || !$this->request->isAJAX()) {
            return $this->response->setJSON(['success' => false, 'message' => lang('Custom.permissionDenied')]);
        }

        $id = (int) decryptor((string) $encId);
        $clinic = $this->clinicModel->find($id);
        if (!$clinic) {
            return $this->response->setJSON(['success' => false, 'message' => 'Clinic location not found.']);
        }

        $newState = ((int) $clinic['is_active'] === 1) ? 0 : 1;
        $this->clinicModel->update($id, ['is_active' => $newState]);

        return $this->response->setJSON([
            'success'   => true,
            'is_active' => $newState,
            'message'   => $newState ? 'Clinic enabled.' : 'Clinic disabled.',
        ]);
    }

    public function deleteClinic($encId = false)
    {
        if (!$this->canManageLocations() || !$this->request->isAJAX()) {
            return $this->response->setJSON(['success' => false, 'message' => lang('Custom.permissionDenied')]);
        }

        $id = (int) decryptor((string) $encId);
        $clinic = $this->clinicModel->find($id);
        if (!$clinic) {
            return $this->response->setJSON(['success' => false, 'message' => 'Clinic location not found.']);
        }

        if ($this->clinicModel->delete($id)) {
            if (!empty($clinic['image']) && strpos($clinic['image'], 'uploads/clinics/') === 0) {
                $full = FCPATH . str_replace('/', DIRECTORY_SEPARATOR, $clinic['image']);
                if (is_file($full)) {
                    @unlink($full);
                }
            }
            return $this->response->setJSON(['success' => true, 'message' => 'Clinic location deleted.']);
        }

        return $this->response->setJSON(['success' => false, 'message' => 'Unable to delete clinic location.']);
    }

    public function listHubs()
    {
        if (!$this->canManageLocations() || !$this->request->isAJAX()) {
            return $this->response->setJSON(['success' => false, 'message' => lang('Custom.permissionDenied')]);
        }

        $this->hubModel->ensureTableAndSeed();
        $search = trim((string) $this->request->getPost('search'));
        $category = trim((string) $this->request->getPost('category'));

        $builder = $this->hubModel->orderBy('category', 'ASC')->orderBy('sort_order', 'ASC')->orderBy('name', 'ASC');
        if ($category !== '' && $category !== 'all') {
            $builder->where('category', $category);
        }
        if ($search !== '') {
            $builder->groupStart()
                ->like('name', $search)
                ->orLike('district', $search)
                ->orLike('highway_corridor', $search)
                ->groupEnd();
        }
        $rows = $builder->findAll();

        foreach ($rows as &$r) {
            $r['enc_id'] = encryptor((string) $r['id']);
            $r['category_label'] = StartingLocationModel::CATEGORIES[$r['category']] ?? ucfirst($r['category']);
        }
        unset($r);

        return $this->response->setJSON(['success' => true, 'result' => $rows]);
    }

    public function getHub($encId = false)
    {
        if (!$this->canManageLocations()) {
            return $this->response->setJSON(['success' => false, 'message' => lang('Custom.permissionDenied')]);
        }

        $id = (int) decryptor((string) $encId);
        $hub = $this->hubModel->find($id);
        if (!$hub) {
            return $this->response->setJSON(['success' => false, 'message' => 'Starting location not found.']);
        }

        $hub['enc_id'] = encryptor((string) $hub['id']);
        return $this->response->setJSON(['success' => true, 'data' => $hub]);
    }

    public function saveHub()
    {
        if (!$this->canManageLocations() || !$this->request->isAJAX()) {
            return $this->response->setJSON(['success' => false, 'message' => lang('Custom.permissionDenied')]);
        }

        $this->hubModel->ensureTableAndSeed();

        $allowedCats = implode(',', array_keys(StartingLocationModel::CATEGORIES));
        $rules = [
            'name'             => 'required|min_length[2]|max_length[180]',
            'category'         => "required|in_list[{$allowedCats}]",
            'district'         => 'permit_empty|max_length[100]',
            'highway_corridor' => 'permit_empty|max_length[120]',
            'latitude'         => 'required|decimal|greater_than_equal_to[-90]|less_than_equal_to[90]',
            'longitude'        => 'required|decimal|greater_than_equal_to[-180]|less_than_equal_to[180]',
            'sort_order'       => 'permit_empty|integer',
        ];
        if (!$this->validate($rules)) {
            return $this->response->setJSON(['success' => false, 'errors' => $this->validator->getErrors()]);
        }

        $id = (int) decryptor((string) $this->request->getPost('hub_id'));
        $existing = $id > 0 ? $this->hubModel->find($id) : null;

        $payload = [
            'name'             => trim(strip_tags((string) $this->request->getPost('name'))),
            'category'         => trim((string) $this->request->getPost('category')),
            'district'         => trim(strip_tags((string) $this->request->getPost('district'))),
            'highway_corridor' => trim(strip_tags((string) $this->request->getPost('highway_corridor'))),
            'latitude'         => (float) $this->request->getPost('latitude'),
            'longitude'        => (float) $this->request->getPost('longitude'),
            'is_active'        => $this->request->getPost('is_active') ? 1 : 0,
            'sort_order'       => (int) ($this->request->getPost('sort_order') ?: 0),
        ];

        if ($existing) {
            $ok = $this->hubModel->update($id, $payload);
            $msg = $ok ? 'Starting hub updated successfully.' : 'Failed to update starting hub.';
        } else {
            $ok = (bool) $this->hubModel->insert($payload);
            $msg = $ok ? 'Starting hub added successfully.' : 'Failed to add starting hub.';
        }

        return $this->response->setJSON(['success' => $ok, 'message' => $msg]);
    }

    public function toggleHub($encId = false)
    {
        if (!$this->canManageLocations() || !$this->request->isAJAX()) {
            return $this->response->setJSON(['success' => false, 'message' => lang('Custom.permissionDenied')]);
        }

        $id = (int) decryptor((string) $encId);
        $hub = $this->hubModel->find($id);
        if (!$hub) {
            return $this->response->setJSON(['success' => false, 'message' => 'Starting location not found.']);
        }

        $newState = ((int) $hub['is_active'] === 1) ? 0 : 1;
        $this->hubModel->update($id, ['is_active' => $newState]);

        return $this->response->setJSON([
            'success'   => true,
            'is_active' => $newState,
            'message'   => $newState ? 'Location enabled.' : 'Location disabled.',
        ]);
    }

    public function deleteHub($encId = false)
    {
        if (!$this->canManageLocations() || !$this->request->isAJAX()) {
            return $this->response->setJSON(['success' => false, 'message' => lang('Custom.permissionDenied')]);
        }

        $id = (int) decryptor((string) $encId);
        if ($this->hubModel->delete($id)) {
            return $this->response->setJSON(['success' => true, 'message' => 'Starting hub deleted.']);
        }

        return $this->response->setJSON(['success' => false, 'message' => 'Unable to delete starting hub.']);
    }
}
