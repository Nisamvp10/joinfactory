<?= $this->extend('template/layout/main') ?>
<?= $this->section('content') ?>
<div class="flex items-center justify-between flex-wrap gap-3">
    <div>
        <h1 class="h3 mb-1"><?= esc($page ?? 'Locations & Directions') ?></h1>
        <p class="text-sm text-gray-500 mb-0">Manage consultation clinic destinations, GPS coordinates, and regional transport starting hubs.</p>
    </div>
    <div class="flex items-center gap-2">
        <a href="<?= base_url('locations') ?>" target="_blank" class="px-4 py-2 border border-gray-300 bg-white text-gray-700 rounded-lg hover:bg-gray-50 text-sm font-medium">
            <i class="bi bi-box-arrow-up-right me-1"></i> View Public Page
        </a>
    </div>
</div>

<?php if (empty($hasGoogleMapsKey)): ?>
<div class="bg-amber-50 border border-amber-200 text-amber-900 rounded-lg p-3 text-sm flex items-start gap-2">
    <i class="bi bi-info-circle-fill mt-0.5 text-amber-600"></i>
    <div>
        <strong>Google Maps API Key Not Configured:</strong> Set <code>GOOGLE_MAPS_API_KEY</code> (browser Maps JS + Places) and optionally <code>GOOGLE_ROUTES_API_KEY</code> (server-side Routes API) in <code>.env</code> to enable Google Maps &amp; Google Routes API. Until then, the public page automatically uses OpenStreetMap + OSRM real road-network routing for Driving and Walking.
    </div>
</div>
<?php endif; ?>

<!-- Tabs -->
<div class="bg-white rounded-lg shadow-sm overflow-hidden p-4">
    <ul class="nav nav-tabs mb-4" id="locationAdminTabs" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link active font-semibold" id="clinics-tab" data-bs-toggle="tab" data-bs-target="#clinicsPane" type="button" role="tab">
                <i class="bi bi-hospital me-1"></i> Consultation Clinics
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link font-semibold" id="hubs-tab" data-bs-toggle="tab" data-bs-target="#hubsPane" type="button" role="tab">
                <i class="bi bi-signpost-split me-1"></i> Regional Hubs &amp; Cities
            </button>
        </li>
    </ul>

    <div class="tab-content">
        <!-- Clinics Pane -->
        <div class="tab-pane fade show active" id="clinicsPane" role="tabpanel">
            <div class="flex flex-col md:flex-row justify-between gap-3 mb-4">
                <input type="text" id="clinicSearchInput" placeholder="Search clinic name, city, or address..." class="px-3 py-2 w-full md:w-96 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                <button type="button" onclick="openClinicModal()" class="btn btn-primary">
                    <i class="bi bi-plus-circle me-1"></i> Add Clinic Location
                </button>
            </div>
            <div class="overflow-x-auto" id="clinicsTableWrap"></div>
        </div>

        <!-- Hubs Pane -->
        <div class="tab-pane fade" id="hubsPane" role="tabpanel">
            <div class="flex flex-col md:flex-row justify-between gap-3 mb-4">
                <div class="flex flex-col sm:flex-row gap-2 flex-1">
                    <input type="text" id="hubSearchInput" placeholder="Search airport, railway station, bus stand, or town..." class="px-3 py-2 w-full md:w-80 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                    <select id="hubCategoryFilter" class="px-3 py-2 border border-gray-300 rounded-lg bg-white">
                        <option value="all">All Categories</option>
                        <?php foreach ($hubCategories as $k => $label): ?>
                            <option value="<?= esc($k) ?>"><?= esc($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="button" onclick="openHubModal()" class="btn btn-primary">
                    <i class="bi bi-plus-circle me-1"></i> Add Starting Hub
                </button>
            </div>
            <div class="overflow-x-auto" id="hubsTableWrap"></div>
        </div>
    </div>
</div>

<!-- Clinic Modal -->
<div id="clinicModal" class="hidden fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center p-4 wrapModal">
    <div class="bg-white rounded-lg shadow-xl w-full max-w-2xl max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between p-5 border-b border-gray-200">
            <h2 class="text-xl font-bold text-gray-900" id="clinicModalTitle">Add Clinic Location</h2>
            <button type="button" data-close="clinicModal" class="p-2 text-gray-400 hover:text-gray-600 rounded-lg">✕</button>
        </div>
        <form id="clinicForm" class="p-5 space-y-4" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <input type="hidden" name="clinic_id" id="clinic_id" value="">

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Clinic Name *</label>
                    <input type="text" name="name" id="clinic_name" class="w-full px-3 py-2 border border-gray-300 rounded-lg" required>
                    <div class="invalid-feedback" id="clinic_name_error"></div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">City / Region Label *</label>
                    <input type="text" name="city_label" id="clinic_city_label" class="w-full px-3 py-2 border border-gray-300 rounded-lg" placeholder="e.g. Thrissur" required>
                    <div class="invalid-feedback" id="clinic_city_label_error"></div>
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Full Verified Address *</label>
                <textarea name="address" id="clinic_address" rows="2" class="w-full px-3 py-2 border border-gray-300 rounded-lg" required></textarea>
                <div class="invalid-feedback" id="clinic_address_error"></div>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Location Description</label>
                <textarea name="description" id="clinic_description" rows="2" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></textarea>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Contact Phone</label>
                    <input type="text" name="phone" id="clinic_phone" class="w-full px-3 py-2 border border-gray-300 rounded-lg" placeholder="+91 812 939 4980">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Latitude *</label>
                    <input type="text" name="latitude" id="clinic_latitude" class="w-full px-3 py-2 border border-gray-300 rounded-lg" placeholder="10.5285547" required>
                    <div class="invalid-feedback" id="clinic_latitude_error"></div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Longitude *</label>
                    <input type="text" name="longitude" id="clinic_longitude" class="w-full px-3 py-2 border border-gray-300 rounded-lg" placeholder="76.2264061" required>
                    <div class="invalid-feedback" id="clinic_longitude_error"></div>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Google Maps URL (auto-generated if blank)</label>
                    <input type="url" name="google_maps_url" id="clinic_google_maps_url" class="w-full px-3 py-2 border border-gray-300 rounded-lg" placeholder="https://www.google.com/maps/...">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Display Order</label>
                    <input type="number" name="sort_order" id="clinic_sort_order" class="w-full px-3 py-2 border border-gray-300 rounded-lg" value="0">
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 items-center">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Clinic Photo (JPG/PNG/WEBP)</label>
                    <input type="file" name="image_file" id="clinic_image_file" accept=".jpg,.jpeg,.png,.webp" class="w-full text-sm border border-gray-300 rounded-lg p-1.5">
                </div>
                <div class="pt-4">
                    <label class="inline-flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="is_active" id="clinic_is_active" value="1" checked class="w-4 h-4">
                        <span class="text-sm font-medium text-gray-700">Active / Visible on Public Page</span>
                    </label>
                </div>
            </div>

            <div id="clinicImgPreviewWrap" class="hidden">
                <img id="clinicImgPreview" src="" alt="Preview" class="h-24 rounded border object-cover">
            </div>

            <div class="flex justify-end gap-2 pt-4 border-t border-gray-200">
                <button type="button" data-close="clinicModal" class="px-4 py-2 border border-gray-300 rounded-lg text-gray-700">Cancel</button>
                <button type="submit" id="saveClinicBtn" class="px-5 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">Save Clinic</button>
            </div>
        </form>
    </div>
</div>

<!-- Starting Hub Modal -->
<div id="hubModal" class="hidden fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center p-4 wrapModal">
    <div class="bg-white rounded-lg shadow-xl w-full max-w-xl max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between p-5 border-b border-gray-200">
            <h2 class="text-xl font-bold text-gray-900" id="hubModalTitle">Add Starting Hub</h2>
            <button type="button" data-close="hubModal" class="p-2 text-gray-400 hover:text-gray-600 rounded-lg">✕</button>
        </div>
        <form id="hubForm" class="p-5 space-y-4">
            <?= csrf_field() ?>
            <input type="hidden" name="hub_id" id="hub_id" value="">

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Location Name *</label>
                    <input type="text" name="name" id="hub_name" class="w-full px-3 py-2 border border-gray-300 rounded-lg" required>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Category *</label>
                    <select name="category" id="hub_category" class="w-full px-3 py-2 border border-gray-300 rounded-lg bg-white" required>
                        <?php foreach ($hubCategories as $k => $label): ?>
                            <option value="<?= esc($k) ?>"><?= esc($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">District</label>
                    <input type="text" name="district" id="hub_district" class="w-full px-3 py-2 border border-gray-300 rounded-lg" placeholder="e.g. Thrissur">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Highway / Corridor</label>
                    <input type="text" name="highway_corridor" id="hub_highway_corridor" class="w-full px-3 py-2 border border-gray-300 rounded-lg" placeholder="e.g. NH 66 / NH 544">
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Latitude *</label>
                    <input type="text" name="latitude" id="hub_latitude" class="w-full px-3 py-2 border border-gray-300 rounded-lg" required>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Longitude *</label>
                    <input type="text" name="longitude" id="hub_longitude" class="w-full px-3 py-2 border border-gray-300 rounded-lg" required>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Sort Order</label>
                    <input type="number" name="sort_order" id="hub_sort_order" class="w-full px-3 py-2 border border-gray-300 rounded-lg" value="0">
                </div>
            </div>

            <div>
                <label class="inline-flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" name="is_active" id="hub_is_active" value="1" checked class="w-4 h-4">
                    <span class="text-sm font-medium text-gray-700">Active / Searchable by Patients</span>
                </label>
            </div>

            <div class="flex justify-end gap-2 pt-4 border-t border-gray-200">
                <button type="button" data-close="hubModal" class="px-4 py-2 border border-gray-300 rounded-lg text-gray-700">Cancel</button>
                <button type="submit" id="saveHubBtn" class="px-5 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">Save Location</button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
    App.init({
        siteUrl: '<?= base_url(); ?>',
        cust: '<?= base_url('admin/locations'); ?>'
    });
</script>
<script src="<?= base_url('public/assets/js/locations-admin.js') ?>"></script>
<?= $this->endSection() ?>
