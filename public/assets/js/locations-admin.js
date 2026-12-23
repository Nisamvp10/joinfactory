(function ($) {
    function esc(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function loadClinics(search = '') {
        $.post(App.cust('clinics/list'), { search }, function (res) {
            if (!res.success || !res.result || res.result.length === 0) {
                $('#clinicsTableWrap').html('<div class="text-center py-8 text-gray-500">No clinic locations found.</div>');
                return;
            }
            let html = `<table class="min-w-full border border-gray-200 divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-100 text-gray-600 uppercase text-xs">
                    <tr>
                        <th class="px-3 py-2 text-left">Order</th>
                        <th class="px-3 py-2 text-left">Clinic &amp; City</th>
                        <th class="px-3 py-2 text-left">Address &amp; Phone</th>
                        <th class="px-3 py-2 text-left">Coordinates</th>
                        <th class="px-3 py-2 text-center">Status</th>
                        <th class="px-3 py-2 text-center">Actions</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">`;
            res.result.forEach(item => {
                const active = parseInt(item.is_active, 10) === 1;
                const badge = active
                    ? '<span class="px-2 py-0.5 text-xs rounded bg-emerald-100 text-emerald-800 font-semibold">Active</span>'
                    : '<span class="px-2 py-0.5 text-xs rounded bg-gray-200 text-gray-700 font-semibold">Hidden</span>';
                html += `<tr>
                    <td class="px-3 py-2">${item.sort_order}</td>
                    <td class="px-3 py-2">
                        <div class="font-semibold text-gray-900">${esc(item.name)}</div>
                        <div class="text-xs text-gray-500">${esc(item.city_label)}</div>
                    </td>
                    <td class="px-3 py-2 max-w-xs">
                        <div class="text-xs text-gray-700">${esc(item.address)}</div>
                        ${item.phone ? `<div class="text-xs text-blue-700 mt-0.5">${esc(item.phone)}</div>` : ''}
                    </td>
                    <td class="px-3 py-2 text-xs font-mono text-gray-600">${esc(item.latitude)}, ${esc(item.longitude)}</td>
                    <td class="px-3 py-2 text-center">
                        <button type="button" onclick="toggleClinicStatus('${item.enc_id}')">${badge}</button>
                    </td>
                    <td class="px-3 py-2 text-center whitespace-nowrap">
                        <button type="button" class="btn btn-sm btn-primary" onclick="openClinicModal('${item.enc_id}')">Edit</button>
                        <button type="button" class="btn btn-sm btn-danger" onclick="deleteClinic('${item.enc_id}')">Delete</button>
                    </td>
                </tr>`;
            });
            html += '</tbody></table>';
            $('#clinicsTableWrap').html(html);
        }, 'json');
    }

    function loadHubs(search = '', category = 'all') {
        $.post(App.cust('hubs/list'), { search, category }, function (res) {
            if (!res.success || !res.result || res.result.length === 0) {
                $('#hubsTableWrap').html('<div class="text-center py-8 text-gray-500">No regional starting hubs found.</div>');
                return;
            }
            let html = `<table class="min-w-full border border-gray-200 divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-100 text-gray-600 uppercase text-xs">
                    <tr>
                        <th class="px-3 py-2 text-left">Location Name</th>
                        <th class="px-3 py-2 text-left">Category</th>
                        <th class="px-3 py-2 text-left">District &amp; Corridor</th>
                        <th class="px-3 py-2 text-left">Coordinates</th>
                        <th class="px-3 py-2 text-center">Status</th>
                        <th class="px-3 py-2 text-center">Actions</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">`;
            res.result.forEach(item => {
                const active = parseInt(item.is_active, 10) === 1;
                const badge = active
                    ? '<span class="px-2 py-0.5 text-xs rounded bg-emerald-100 text-emerald-800 font-semibold">Active</span>'
                    : '<span class="px-2 py-0.5 text-xs rounded bg-gray-200 text-gray-700 font-semibold">Hidden</span>';
                html += `<tr>
                    <td class="px-3 py-2 font-medium text-gray-900">${esc(item.name)}</td>
                    <td class="px-3 py-2 text-xs"><span class="px-2 py-0.5 bg-blue-50 text-blue-700 rounded">${esc(item.category_label)}</span></td>
                    <td class="px-3 py-2 text-xs text-gray-700">${esc(item.district || '')}${item.highway_corridor ? ` • ${esc(item.highway_corridor)}` : ''}</td>
                    <td class="px-3 py-2 text-xs font-mono text-gray-600">${esc(item.latitude)}, ${esc(item.longitude)}</td>
                    <td class="px-3 py-2 text-center">
                        <button type="button" onclick="toggleHubStatus('${item.enc_id}')">${badge}</button>
                    </td>
                    <td class="px-3 py-2 text-center whitespace-nowrap">
                        <button type="button" class="btn btn-sm btn-primary" onclick="openHubModal('${item.enc_id}')">Edit</button>
                        <button type="button" class="btn btn-sm btn-danger" onclick="deleteHub('${item.enc_id}')">Delete</button>
                    </td>
                </tr>`;
            });
            html += '</tbody></table>';
            $('#hubsTableWrap').html(html);
        }, 'json');
    }

    window.openClinicModal = function (encId = '') {
        $('#clinicForm')[0].reset();
        $('#clinic_id').val('');
        $('#clinic_is_active').prop('checked', true);
        $('#clinicImgPreviewWrap').addClass('hidden');
        $('#clinicImgPreview').attr('src', '');
        $('#clinicModalTitle').text(encId ? 'Edit Clinic Location' : 'Add Clinic Location');
        toggleModal('clinicModal', true);

        if (encId) {
            $.getJSON(App.cust('clinics/edit/' + encId), function (res) {
                if (res.success && res.data) {
                    const d = res.data;
                    $('#clinic_id').val(d.enc_id);
                    $('#clinic_name').val(d.name);
                    $('#clinic_city_label').val(d.city_label);
                    $('#clinic_address').val(d.address);
                    $('#clinic_description').val(d.description || '');
                    $('#clinic_phone').val(d.phone || '');
                    $('#clinic_latitude').val(d.latitude);
                    $('#clinic_longitude').val(d.longitude);
                    $('#clinic_google_maps_url').val(d.google_maps_url || '');
                    $('#clinic_sort_order').val(d.sort_order || 0);
                    $('#clinic_is_active').prop('checked', parseInt(d.is_active, 10) === 1);
                    if (d.image_url) {
                        $('#clinicImgPreview').attr('src', d.image_url);
                        $('#clinicImgPreviewWrap').removeClass('hidden');
                    }
                }
            });
        }
    };

    window.openHubModal = function (encId = '') {
        $('#hubForm')[0].reset();
        $('#hub_id').val('');
        $('#hub_is_active').prop('checked', true);
        $('#hubModalTitle').text(encId ? 'Edit Starting Hub' : 'Add Starting Hub');
        toggleModal('hubModal', true);

        if (encId) {
            $.getJSON(App.cust('hubs/edit/' + encId), function (res) {
                if (res.success && res.data) {
                    const d = res.data;
                    $('#hub_id').val(d.enc_id);
                    $('#hub_name').val(d.name);
                    $('#hub_category').val(d.category);
                    $('#hub_district').val(d.district || '');
                    $('#hub_highway_corridor').val(d.highway_corridor || '');
                    $('#hub_latitude').val(d.latitude);
                    $('#hub_longitude').val(d.longitude);
                    $('#hub_sort_order').val(d.sort_order || 0);
                    $('#hub_is_active').prop('checked', parseInt(d.is_active, 10) === 1);
                }
            });
        }
    };

    window.toggleClinicStatus = function (encId) {
        $.post(App.cust('clinics/toggle/' + encId), {}, function (res) {
            if (res.success) {
                toastr.success(res.message);
                loadClinics($('#clinicSearchInput').val());
            } else {
                toastr.error(res.message || 'Update failed');
            }
        }, 'json');
    };

    window.deleteClinic = function (encId) {
        if (!confirm('Are you sure you want to delete this clinic location?')) return;
        $.ajax({
            url: App.cust('clinics/delete/' + encId),
            type: 'DELETE',
            dataType: 'json',
            success: function (res) {
                if (res.success) {
                    toastr.success(res.message);
                    loadClinics($('#clinicSearchInput').val());
                } else {
                    toastr.error(res.message || 'Delete failed');
                }
            }
        });
    };

    window.toggleHubStatus = function (encId) {
        $.post(App.cust('hubs/toggle/' + encId), {}, function (res) {
            if (res.success) {
                toastr.success(res.message);
                loadHubs($('#hubSearchInput').val(), $('#hubCategoryFilter').val());
            } else {
                toastr.error(res.message || 'Update failed');
            }
        }, 'json');
    };

    window.deleteHub = function (encId) {
        if (!confirm('Are you sure you want to delete this starting hub?')) return;
        $.ajax({
            url: App.cust('hubs/delete/' + encId),
            type: 'DELETE',
            dataType: 'json',
            success: function (res) {
                if (res.success) {
                    toastr.success(res.message);
                    loadHubs($('#hubSearchInput').val(), $('#hubCategoryFilter').val());
                } else {
                    toastr.error(res.message || 'Delete failed');
                }
            }
        });
    };

    $(document).ready(function () {
        loadClinics();
        loadHubs();

        let clinicTimer = null;
        $('#clinicSearchInput').on('input', function () {
            clearTimeout(clinicTimer);
            const v = $(this).val();
            clinicTimer = setTimeout(() => loadClinics(v), 250);
        });

        let hubTimer = null;
        $('#hubSearchInput').on('input', function () {
            clearTimeout(hubTimer);
            const v = $(this).val();
            hubTimer = setTimeout(() => loadHubs(v, $('#hubCategoryFilter').val()), 250);
        });
        $('#hubCategoryFilter').on('change', function () {
            loadHubs($('#hubSearchInput').val(), $(this).val());
        });

        $('#clinicForm').on('submit', function (e) {
            e.preventDefault();
            const fd = new FormData(this);
            $('#saveClinicBtn').prop('disabled', true).text('Saving...');
            $.ajax({
                url: App.cust('clinics/save'),
                method: 'POST',
                data: fd,
                contentType: false,
                processData: false,
                dataType: 'json',
                success: function (res) {
                    if (res.success) {
                        toastr.success(res.message);
                        toggleModal('clinicModal', false);
                        loadClinics($('#clinicSearchInput').val());
                    } else if (res.errors) {
                        $.each(res.errors, (f, m) => toastr.error(m));
                    } else {
                        toastr.error(res.message || 'Save failed.');
                    }
                },
                error: () => toastr.error('Network error while saving clinic.'),
                complete: () => $('#saveClinicBtn').prop('disabled', false).text('Save Clinic')
            });
        });

        $('#hubForm').on('submit', function (e) {
            e.preventDefault();
            $('#saveHubBtn').prop('disabled', true).text('Saving...');
            $.ajax({
                url: App.cust('hubs/save'),
                method: 'POST',
                data: $(this).serialize(),
                dataType: 'json',
                success: function (res) {
                    if (res.success) {
                        toastr.success(res.message);
                        toggleModal('hubModal', false);
                        loadHubs($('#hubSearchInput').val(), $('#hubCategoryFilter').val());
                    } else if (res.errors) {
                        $.each(res.errors, (f, m) => toastr.error(m));
                    } else {
                        toastr.error(res.message || 'Save failed.');
                    }
                },
                error: () => toastr.error('Network error while saving location.'),
                complete: () => $('#saveHubBtn').prop('disabled', false).text('Save Location')
            });
        });
    });
})(jQuery);
