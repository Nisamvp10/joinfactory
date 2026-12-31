tinymce.init({
    selector: '#description',
    plugins: 'lists link image table code',
    toolbar: 'undo redo | styles | bold italic underline | alignleft aligncenter alignright | bullist numlist | link image | code',
    height: 300,
    menubar: false,
    branding: false,

    style_formats: [
        { title: 'Paragraph', block: 'p' },
        { title: 'Heading 3', block: 'h3' },
        { title: 'Heading 4', block: 'h4' },
        { title: 'Heading 5', block: 'h5' },
        { title: 'Heading 6', block: 'h6' }
    ],

    toolbar_mode: 'wrap',
    menubar: 'format',
});
const SUBQ_MAX_BYTES = 5 * 1024 * 1024;
const SUBQ_ALLOWED_TYPES = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'];
let variantKeySeq = 0;
let subQKeySeq = 0;

function escapeServiceHtml(text) {
    if (text === null || text === undefined) return "";
    return String(text)
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#039;");
}

function nextVariantKey() {
    variantKeySeq += 1;
    return 'v_' + Date.now() + '_' + variantKeySeq;
}

function nextSubQKey() {
    subQKeySeq += 1;
    return 'sq_' + Date.now() + '_' + subQKeySeq;
}

function destroyDynamicEditors() {
    if (typeof tinymce === 'undefined') return;
    tinymce.get().slice().forEach(editor => {
        if (editor.id !== 'description') {
            tinymce.remove(editor);
        }
    });
}

function openModal(id = false) {
    let modal = $('#serviceModal');
    toggleModal('serviceModal', true);
    modal.find('.head').text('Add ');
    destroyDynamicEditors();
    let webForm = document.getElementById('serviceForm');
    webForm.querySelector('#title').value = '';
    webForm.querySelector('#category').value = '';
    webForm.querySelector('#note').value = '';
    webForm.querySelector('#variant_main_title').value = '';
    webForm.querySelector('#pointtitle').value = '';
    webForm.querySelector('#mainCateno').value = '';
    if (tinymce.get('description')) {
        tinymce.get('description').setContent('');
    }
    $('#selectedPreview').addClass('hidden');
    webForm.querySelector('#previewImg').src = '';
    $('#selectedIconsPreview').addClass('hidden');
    webForm.querySelector('#iconPreviewImg').src = '';
    const preview = $('#selectedMultiPreview');
    $('.is-invalid').removeClass('is-invalid');
    $('.invalid-feedback').empty();
    $('.error-text').remove();
    prevStep(1);
    let html = '';
    preview.html(html);
    $('#edit_id').val('');
    if (id) {
        $('#edit_id').val(id);
        modal.find('.head').text('Edit');
        fetch(App.cust() + '/edit/' + `${id}`)
            .then(res => res.json())
            .then(result => {
                if (result && result[0]) {
                    const svc = result[0];
                    webForm.querySelector('#title').value = svc.title ?? '';
                    webForm.querySelector('#note').value = svc.shortnote ?? '';
                    webForm.querySelector('#description').value = svc.description ?? '';
                    if (tinymce.get('description')) {
                        tinymce.get('description').setContent(svc.description ?? '');
                    }
                    webForm.querySelector('#edit_id').value = svc.careerId;
                    webForm.querySelector('#variant_main_title').value = svc.variant_title ?? '';
                    webForm.querySelector('#pointtitle').value = svc.point_title ?? '';
                    webForm.querySelector('#mainCateno').value = svc.maincate_order ?? '';
                    let subCategoryId = svc.subcategoryId ?? '';
                    $('#category').val(svc.type ?? '').trigger('change', [subCategoryId]);

                    if (svc.image) {
                        $('#selectedPreview').removeClass('hidden');
                        webForm.querySelector('#previewImg').src = svc.image;
                    }
                    if (svc.icon) {
                        $('#selectedIconsPreview').removeClass('hidden');
                        webForm.querySelector('#iconPreviewImg').src = svc.icon;
                    }
                    if (svc.gallery && svc.gallery.length > 0) {
                        $('#selectedMultiPreview').removeClass('hidden');
                        svc.gallery.forEach(rs => {
                            html += `
                        <div class="relative group inline-block m-1">
                        <img src="${rs.img}" class="w-100 h-24 object-cover border rounded">
                        <span class="absolute delete-btn top-1 right-1 bg-red-500 text-white rounded-full p-1 text-xs hidden group-hover:block" data-id="${rs.imgId}">✕</span>
                        </div>`;
                        });
                        preview.html(html);
                    }
                    $("#productWrapper").empty();
                    $("#productWrapper").append(`<div class="border border-gray-200 rounded-lg p-2 text-right">
                                <div>
                                    <label class="block mb-2 text-sm font-semibold">New Points</label>
                                    <button type="button" onclick="addPoint()" class="text-blue-600 text-sm">+ Add Point</button>
                                </div>
                            </div>`);
                    if (svc.highlights && svc.highlights.length > 0) {
                        svc.highlights.forEach(carpoin => {
                            const safeValue = escapeServiceHtml(carpoin.points);
                            const remarki = escapeServiceHtml(carpoin.remark);

                            let newRow = `
                            <div class="border border-gray-200 rounded-lg py-2 px-2 new-row mt-2">
                                <div class="grid grid-cols-1 md:grid-cols-4 lg:grid-cols-4 gap-4">
                                    <div class="md:col-span-3">
                                        <div>
                                            <label>Highlights Points *</label>
                                              <input type="hidden" name="pointId[]" value="${carpoin.pointId}" />
                                                <textarea  name="points[]" rows="3" class="w-full border p-2 rounded mb-2 mt-2" placeholder="Another highlight">${safeValue}</textarea>
                                                <div class="invalid-feedback" id="points_error"></div>
                                        </div>
                                        <div>
                                          <label>Description Points *</label>
                                            <textarea name="remark[]" class="w-full border p-2 rounded mb-2" placeholder="Description">${remarki}</textarea>
                                        <div class="invalid-feedback" id="remark_error"></div>
                                        </div>
                                    </div>
                                    <div class="flex items-end align-items-center">
                                        <button type="button" class="p-2 text-red-600 hover:bg-red-50 rounded-lg transition-colors removeRow">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-trash2 w-4 h-4">
                                                <path d="M3 6h18"></path>
                                                <path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"></path>
                                                <path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"></path>
                                                <line x1="10" x2="10" y1="11" y2="17"></line>
                                                <line x1="14" x2="14" y1="11" y2="17"></line>
                                            </svg>
                                        </button>
                                    </div>
                                </div>
                            </div>`;

                            $("#productWrapper").append(newRow);
                            updateItemNumber();
                        });
                    }

                    $('#variantWrapper').html('');
                    if (svc.variants && svc.variants.length > 0) {
                        svc.variants.forEach(variant => {
                            appendVariantCard(variant);
                        });
                    } else {
                        appendVariantCard();
                    }
                    refreshVariantOrderingUI();
                }
            });
    } else {
        $("#productWrapper").empty();
        $('#variantWrapper').empty();
        $("#productWrapper").append(` <div class="border border-gray-200 rounded-lg p-4 new-row mt-2">
            <div>
                <div>
                    <label>Highlights Points *</label>
                        <textarea  name="points[]" rows="3" class="w-full border p-2 rounded mb-2 mt-2" placeholder="Another highlight"></textarea>
                        <div class="invalid-feedback" id="points_error"></div>
                    </div>
                    <div>
                        <label>Description Points *</label>
                        <textarea name="remark[]" class="w-full border p-2 rounded mb-2" placeholder="Description"></textarea>
                        <div class="invalid-feedback" id="remark_error"></div>
                    </div>
                <button type="button" onclick="addPoint()" class="text-blue-600 text-sm mb-4">+ Add Point</button>
            </div>
        </div>`);
        appendVariantCard();
        refreshVariantOrderingUI();
    }
}


function initWdescEditors(selector = '.wdesc') {
    if (typeof tinymce === 'undefined') return;
    document.querySelectorAll(selector).forEach(el => {
        if (!el.id) {
            el.id = 'editor_' + Math.random().toString(36).slice(2, 10);
        }
        if (tinymce.get(el.id)) return;
        tinymce.init({
            target: el,
            plugins: 'lists link image table code',
            toolbar: 'undo redo | blocks | bold italic underline | forecolor backcolor | alignleft aligncenter alignright | bullist numlist | link image | code',
            block_formats: 'Paragraph=p; Heading 1=h1; Heading 2=h2; Heading 3=h3; Heading 4=h4; Heading 5=h5; Heading 6=h6',
            height: 220,
            menubar: false,
            branding: false
        });
    });
}
function nextStep(step) {
    document.querySelectorAll('.step').forEach(el => el.classList.add('hidden'));
    document.getElementById(`step${step}`).classList.remove('hidden');
    updateProgress(step);
}

function prevStep(step) {
    document.querySelectorAll('.step').forEach(el => el.classList.add('hidden'));
    document.getElementById(`step${step}`).classList.remove('hidden');
    updateProgress(step);
}

function updateProgress(step) {
    [1, 2, 3, 4].forEach(i => {
        const circle = document.getElementById(`step${i}circle`);
        if (i <= step) {
            circle.classList.add('bg-blue-600', 'text-white');
            circle.classList.remove('bg-gray-300', 'text-gray-700');
        } else {
            circle.classList.remove('bg-blue-600', 'text-white');
            circle.classList.add('bg-gray-300', 'text-gray-700');
        }
    });
}

function addPoint() {
    addNewRow()
}

$(document).on('change', 'input[name="points[]"]', function () {
    let lastSelect = $('input[name="points[]"]').last();
    // If the changed dropdown is the last one
    if ($(this).is(lastSelect) && $(this).val() !== "") {
        addNewRow();
    }
});
function updateItemNumber() {
    $('#productWrapper .new-row').each(function (index) {
        let rowIndex = index + 1;

        $(this).find('.item-title').text('Item ' + rowIndex);

        // Update category ID and error
        $(this).find('input[name="points[]"]').attr('id', 'points' + rowIndex);
        $(this).find('#points_error').attr('id', 'points' + rowIndex + '_error');
    });
}
function addNewRow() {
    let newRow = `
    <div class="border border-gray-200 rounded-lg py-2 px-2 new-row mt-2">
        <div class="grid grid-cols-1 md:grid-cols-4 lg:grid-cols-4 gap-4">
            <div class="md:col-span-3">
                 <div>
                        <label>Highlights Points *</label>
                            <textarea  name="points[]" rows="3" class="w-full border p-2 rounded mb-2 mt-2" placeholder="Another highlight"></textarea>
                            <div class="invalid-feedback" id="points_error"></div>
                    </div>
                    <div>
                      <label>Description Points *</label>
                        <textarea name="remark[]" class="w-full border p-2 rounded mb-2" placeholder="Description"></textarea>
                    <div class="invalid-feedback" id="remark_error"></div>
                    </div>

            </div>
            <!-- Delete Button -->
            <div class="flex items-end align-items-center">
                 <button type="button" class="p-2 text-red-600 hover:bg-red-50 rounded-lg transition-colors removeRow">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-trash2 w-4 h-4"><path d="M3 6h18"></path><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"></path><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"></path><line x1="10" x2="10" y1="11" y2="17"></line><line x1="14" x2="14" y1="11" y2="17"></line>
                    </svg>
                </button>
            </div>
        </div>
    </div>`;

    $("#productWrapper").append(newRow);
    updateItemNumber();

}
// Remove row
$(document).on('click', '.removeRow', function () {
    const rows = $('#productWrapper .new-row');
    if (rows.length > 1) {
        $(this).closest('.new-row').remove();
    } else {
        alert('At least one variant is required.');
    }
});
$(document).on('click', '.removevariantRow', function () {
    const rows = $('#variantWrapper .variant-card');
    if (rows.length > 1) {
        const card = $(this).closest('.variant-card')[0];
        if (typeof tinymce !== 'undefined') {
            tinymce.triggerSave();
            card.querySelectorAll('textarea').forEach(ta => {
                if (ta.id && tinymce.get(ta.id)) {
                    tinymce.remove(tinymce.get(ta.id));
                }
            });
        }
        card.remove();
        refreshVariantOrderingUI();
    } else {
        alert('At least one Main Question is required.');
    }
});


// 2
$(function () {
    const modal = $('#iconsModal');
    const gallery = $('#iconsGallery');
    const fileInput = $('#iconInput');
    const preview = $('#selectedIconsPreview');
    const previewImg = $('#iconPreviewImg');

    $('#openUploader2').click(function () {
        let fol = $(this).data('folder');
        modal.removeClass('hidden').addClass('flex');
        gallery.html('<p class="text-gray-500 col-span-full text-center">Loading images...</p>');
        $.getJSON(App.getSiteurl() + "admin/slider/getUploadedImages", { folder: fol },
            function (images) {
                if (images.length === 0) {
                    gallery.html('<p class="text-gray-500 col-span-full text-center">No images found.</p>');
                } else {
                    gallery.html('');
                    images.forEach(url => {
                        const imgEl = $(`<img src="${url}" class="border rounded cursor-pointer hover:opacity-80 transition w-full" />`);
                        imgEl.click(() => {
                            $('#selected_icons').val(url);
                            previewImg.attr('src', url);
                            preview.removeClass('hidden');
                            modal.addClass('hidden');
                        });
                        gallery.append(imgEl);
                    });
                }
            });
    });
    // Close modal
    $('#closeIconModal').click(() => modal.addClass('hidden'));

    // Add New → open file input
    $('#addNewIcon').click(() => {
        fileInput.trigger('click');
    });

    // When file selected
    fileInput.change(function () {
        const file = this.files[0];
        if (file) {
            const reader = new FileReader();
            reader.onload = e => {
                previewImg.attr('src', e.target.result);
                preview.removeClass('hidden');
                modal.addClass('hidden');
                $('#selected_icons').val(''); // reset selected_image if uploading new
            };
            reader.readAsDataURL(file);
        }
    });
});

// clos2

// Main Question (variant) + Sub-Questions & Multi-Image Management

function addVariantRow(variant = null) {
    appendVariantCard(variant);
    refreshVariantOrderingUI();
}

function appendVariantCard(variant = null) {
    const vKey = nextVariantKey();
    const wrapper = document.getElementById('variantWrapper');
    const card = document.createElement('div');
    card.className = 'variant-card new-row border border-gray-300 rounded-xl p-4 bg-white shadow-sm';
    card.dataset.variantKey = vKey;

    let legacyImgsHtml = '';
    if (variant && Array.isArray(variant.subImages) && variant.subImages.length > 0) {
        legacyImgsHtml = variant.subImages.map(subImg => `
            <div id="${subImg.id ?? ''}" class="relative">
                <input type="hidden" name="variantImgId[]" value="${subImg.id ?? ''}" />
                <button type="button" onclick="removeVariantImage(this)" data-id="${subImg.id}" class="absolute top-0 right-0 bg-red-600 text-white text-xs px-1 rounded">✕</button>
                <img src="${subImg.image}" class="w-24 h-24 object-cover border rounded">
            </div>
        `).join('');
    }

    card.innerHTML = `
        <input type="hidden" name="variantId[]" value="${variant?.varintId ?? ''}" />
        <input type="hidden" name="variant_key[]" class="variant-key-input" value="${vKey}" />
        <input type="hidden" name="variant_sort_order[]" class="variant-sort-input" value="0" />

        <div class="flex flex-wrap items-center justify-between gap-2 pb-3 mb-3 border-b border-gray-200">
            <div class="flex items-center gap-2">
                <span class="variant-badge inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-blue-100 text-blue-800">Main Question #1</span>
                <span class="variant-header-preview text-sm font-medium text-gray-700 truncate max-w-md">${escapeServiceHtml(variant?.varintTitle ?? '')}</span>
            </div>
            <div class="flex items-center gap-1">
                <button type="button" class="move-variant-up px-2 py-1 text-xs border rounded hover:bg-gray-100" title="Move Up">↑</button>
                <button type="button" class="move-variant-down px-2 py-1 text-xs border rounded hover:bg-gray-100" title="Move Down">↓</button>
                <button type="button" class="toggle-variant-body px-2 py-1 text-xs border rounded hover:bg-gray-100">Collapse</button>
                <button type="button" class="removevariantRow px-2 py-1 text-xs text-red-600 border border-red-200 rounded hover:bg-red-50">Remove</button>
            </div>
        </div>

        <div class="variant-card-body space-y-4">
            <div>
                <label class="block mb-1 text-sm font-semibold text-gray-700">Main Question / Section Title *</label>
                <input type="text" value="${escapeServiceHtml(variant?.varintTitle ?? '')}" name="variant_title[]" class="variant-title-input w-full border border-gray-300 p-2 rounded-lg" placeholder="Enter Main Question or Section Title">
            </div>

            <div>
                <label class="block mb-1 text-sm font-semibold text-gray-700">Main Description <span class="text-xs font-normal text-gray-500">(optional if Sub Questions are added)</span></label>
                <textarea id="vdesc_${vKey}" name="variant_notes[]" class="w-full border p-2 rounded mb-2 wdesc" placeholder="Enter Main Question Overview / Description">${escapeServiceHtml(variant?.varintdescription ?? '')}</textarea>
            </div>

            <div>
                <label class="block mb-1 text-sm font-semibold text-gray-700">Main Question Images (Optional)</label>
                <div class="flex items-center">
                    <input type="file" multiple class="bg-gray-100 border px-4 py-2 rounded variantImages hover:bg-gray-200 w-full" name="variant[${vKey}][]" accept="image/jpeg, image/jpg, image/png, image/webp, image/svg+xml">
                </div>
                <div class="variantPreview mt-3 flex flex-wrap gap-2">${legacyImgsHtml}</div>
            </div>

            <!-- Sub Questions Management -->
            <div class="sub-questions-section bg-gray-50 border border-blue-100 rounded-xl p-4 mt-4">
                <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                    <div>
                        <h4 class="text-sm font-bold text-gray-800 flex items-center gap-2">
                            Sub Questions under this Main Question
                            <span class="subq-count-badge px-2 py-0.5 text-xs rounded-full bg-blue-600 text-white">0</span>
                        </h4>
                        <p class="text-xs text-gray-500">Each Sub Question has its own title, description, and independent multiple image gallery.</p>
                    </div>
                </div>

                <div class="sub-questions-container space-y-4"></div>

                <div class="mt-3 pt-2 border-t border-gray-200 flex justify-start">
                    <button type="button" class="add-subq-btn inline-flex items-center gap-1.5 px-3 py-2 text-sm font-medium bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg shadow-sm transition-colors" style="background-color:#059669;color:#ffffff;">
                        + Add Another Sub Question
                    </button>
                </div>
            </div>
        </div>
    `;

    wrapper.appendChild(card);

    const titleInput = card.querySelector('.variant-title-input');
    const previewSpan = card.querySelector('.variant-header-preview');
    titleInput.addEventListener('input', () => {
        previewSpan.textContent = titleInput.value;
    });

    card.querySelector('.toggle-variant-body').addEventListener('click', function () {
        const body = card.querySelector('.variant-card-body');
        const hidden = body.classList.toggle('hidden');
        this.textContent = hidden ? 'Expand' : 'Collapse';
    });

    card.querySelector('.move-variant-up').addEventListener('click', () => {
        const prev = card.previousElementSibling;
        if (prev) moveDomNodeSafely(card, prev, 'before');
        refreshVariantOrderingUI();
    });

    card.querySelector('.move-variant-down').addEventListener('click', () => {
        const next = card.nextElementSibling;
        if (next) moveDomNodeSafely(card, next, 'after');
        refreshVariantOrderingUI();
    });

    card.querySelector('.add-subq-btn').addEventListener('click', () => {
        appendSubQuestionCard(card, null);
    });

    if (variant && Array.isArray(variant.subQuestions) && variant.subQuestions.length > 0) {
        variant.subQuestions.forEach(sq => {
            appendSubQuestionCard(card, sq);
        });
    }

    initWdescEditors('#vdesc_' + vKey);
    initVariantImageHandler();
    refreshSubQuestionOrderingUI(card);
}

function appendSubQuestionCard(variantCard, subQ = null) {
    const sqKey = nextSubQKey();
    const container = variantCard.querySelector('.sub-questions-container');
    const sqCard = document.createElement('div');
    sqCard.className = 'subq-card bg-white border border-gray-200 rounded-lg p-4 shadow-xs';
    sqCard.dataset.sqKey = sqKey;
    sqCard.dataset.sqId = subQ?.id ? String(subQ.id) : '';

    sqCard.innerHTML = `
        <div class="flex flex-wrap items-center justify-between gap-2 pb-2 mb-3 border-b border-gray-100">
            <div class="flex items-center gap-2">
                <span class="subq-badge px-2 py-0.5 text-xs font-semibold rounded bg-slate-100 text-slate-700">Sub Question #1</span>
                <span class="subq-title-preview text-sm font-medium text-gray-800 truncate max-w-md">${escapeServiceHtml(subQ?.title ?? '')}</span>
            </div>
            <div class="flex items-center gap-1">
                <button type="button" class="move-subq-up px-2 py-1 text-xs border rounded hover:bg-gray-100" title="Move Up">↑</button>
                <button type="button" class="move-subq-down px-2 py-1 text-xs border rounded hover:bg-gray-100" title="Move Down">↓</button>
                <button type="button" class="toggle-subq-body px-2 py-1 text-xs border rounded hover:bg-gray-100">Collapse</button>
                <button type="button" class="remove-subq-btn px-2 py-1 text-xs text-red-600 border border-red-200 rounded hover:bg-red-50">Remove Sub Question</button>
            </div>
        </div>

        <div class="subq-card-body space-y-3">
            <div>
                <label class="block mb-1 text-xs font-semibold text-gray-700 uppercase tracking-wide">Sub Question Title *</label>
                <input type="text" class="subq-title-input w-full border border-gray-300 p-2 rounded-lg text-sm" value="${escapeServiceHtml(subQ?.title ?? '')}" placeholder="e.g., What are the different types of fractures?">
            </div>

            <div>
                <label class="block mb-1 text-xs font-semibold text-gray-700 uppercase tracking-wide">Answer / Detailed Description</label>
                <textarea id="subq_editor_${sqKey}" class="subq-editor w-full border p-2 rounded" placeholder="Write detailed answer...">${escapeServiceHtml(subQ?.description ?? '')}</textarea>
            </div>

            <div>
                <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                    <label class="text-xs font-semibold text-gray-700 uppercase tracking-wide">Images (Multiple Supported — Drag &amp; Drop or Click to Add)</label>
                    <button type="button" class="subq-browse-btn px-3 py-1.5 text-xs font-medium bg-blue-50 text-blue-700 border border-blue-200 rounded-lg hover:bg-blue-100">
                        + Upload / Add More Images
                    </button>
                    <input type="file" multiple accept="image/jpeg, image/jpg, image/png, image/webp" class="hidden subq-file-input">
                </div>

                <div class="subq-dropzone border-2 border-dashed border-gray-300 rounded-lg p-3 bg-gray-50 text-center text-xs text-gray-500 hover:border-blue-400 transition-colors cursor-pointer">
                    Drag &amp; drop images here, or click to select multiple JPG, JPEG, PNG, WEBP files (max 5 MB each)
                </div>

                <div class="subq-gallery-grid mt-3 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3"></div>
            </div>
        </div>
    `;

    container.appendChild(sqCard);
    bindSubQuestionCardEvents(variantCard, sqCard);

    if (subQ && Array.isArray(subQ.images) && subQ.images.length > 0) {
        const galleryGrid = sqCard.querySelector('.subq-gallery-grid');
        subQ.images.forEach(img => {
            galleryGrid.appendChild(createSubQuestionImageCard({
                existingId: img.id,
                previewUrl: img.image_url || img.image,
                caption: img.caption || '',
                altText: img.alt_text || '',
                isNew: false
            }, galleryGrid));
        });
    }

    initWdescEditors('#subq_editor_' + sqKey);
    refreshSubQuestionOrderingUI(variantCard);
}

function bindSubQuestionCardEvents(variantCard, sqCard) {
    const titleInput = sqCard.querySelector('.subq-title-input');
    const titlePreview = sqCard.querySelector('.subq-title-preview');
    const browseBtn = sqCard.querySelector('.subq-browse-btn');
    const fileInput = sqCard.querySelector('.subq-file-input');
    const dropzone = sqCard.querySelector('.subq-dropzone');
    const galleryGrid = sqCard.querySelector('.subq-gallery-grid');

    titleInput.addEventListener('input', () => {
        titlePreview.textContent = titleInput.value;
    });

    sqCard.querySelector('.toggle-subq-body').addEventListener('click', function () {
        const body = sqCard.querySelector('.subq-card-body');
        const hidden = body.classList.toggle('hidden');
        this.textContent = hidden ? 'Expand' : 'Collapse';
    });

    sqCard.querySelector('.move-subq-up').addEventListener('click', () => {
        const prev = sqCard.previousElementSibling;
        if (prev) moveDomNodeSafely(sqCard, prev, 'before');
        refreshSubQuestionOrderingUI(variantCard);
    });

    sqCard.querySelector('.move-subq-down').addEventListener('click', () => {
        const next = sqCard.nextElementSibling;
        if (next) moveDomNodeSafely(sqCard, next, 'after');
        refreshSubQuestionOrderingUI(variantCard);
    });

    sqCard.querySelector('.remove-subq-btn').addEventListener('click', () => {
        if (!confirm('Remove this Sub Question and its images?')) return;
        const edId = 'subq_editor_' + sqCard.dataset.sqKey;
        if (typeof tinymce !== 'undefined' && tinymce.get(edId)) {
            tinymce.remove(tinymce.get(edId));
        }
        sqCard.remove();
        refreshSubQuestionOrderingUI(variantCard);
    });

    browseBtn.addEventListener('click', () => fileInput.click());
    dropzone.addEventListener('click', () => fileInput.click());

    fileInput.addEventListener('change', () => {
        handleSubQuestionFilesSelected(fileInput.files, galleryGrid);
        fileInput.value = '';
    });

    dropzone.addEventListener('dragover', e => {
        e.preventDefault();
        dropzone.classList.add('border-blue-500', 'bg-blue-50');
    });
    dropzone.addEventListener('dragleave', () => {
        dropzone.classList.remove('border-blue-500', 'bg-blue-50');
    });
    dropzone.addEventListener('drop', e => {
        e.preventDefault();
        dropzone.classList.remove('border-blue-500', 'bg-blue-50');
        if (e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files.length > 0) {
            handleSubQuestionFilesSelected(e.dataTransfer.files, galleryGrid);
        }
    });
}

function validateSubQClientFile(file) {
    if (!file) return 'Invalid file.';
    const ext = (file.name.split('.').pop() || '').toLowerCase();
    const okExt = ['jpg', 'jpeg', 'png', 'webp'].includes(ext);
    const okMime = SUBQ_ALLOWED_TYPES.includes((file.type || '').toLowerCase());
    if (!okMime && !okExt) {
        return `"${file.name}" is not a supported format (JPG, JPEG, PNG, WEBP).`;
    }
    if (file.size > SUBQ_MAX_BYTES) {
        return `"${file.name}" exceeds 5 MB limit.`;
    }
    return null;
}

function handleSubQuestionFilesSelected(fileList, galleryGrid) {
    Array.from(fileList || []).forEach(file => {
        const err = validateSubQClientFile(file);
        if (err) {
            toastr.error(err);
            return;
        }
        const reader = new FileReader();
        reader.onload = e => {
            const card = createSubQuestionImageCard({
                existingId: null,
                file: file,
                previewUrl: e.target.result,
                caption: '',
                altText: '',
                isNew: true
            }, galleryGrid);
            galleryGrid.appendChild(card);
        };
        reader.readAsDataURL(file);
    });
}

function createSubQuestionImageCard(item, galleryGrid) {
    const imgCard = document.createElement('div');
    imgCard.className = 'subq-img-card border border-gray-200 rounded-lg p-2 bg-white shadow-xs flex flex-col gap-2';
    imgCard.setAttribute('draggable', 'true');
    if (item.existingId) {
        imgCard.dataset.existingId = String(item.existingId);
    }
    if (item.file) {
        imgCard._newFile = item.file;
    }

    const badge = item.isNew
        ? '<span class="px-1.5 py-0.5 text-[10px] font-semibold rounded bg-amber-100 text-amber-800">New</span>'
        : '<span class="px-1.5 py-0.5 text-[10px] font-semibold rounded bg-emerald-100 text-emerald-800">Saved</span>';

    imgCard.innerHTML = `
        <div class="relative">
            <img src="${item.previewUrl}" class="subq-img-preview w-full h-28 object-cover rounded border bg-gray-100">
            <div class="absolute top-1 left-1">${badge}</div>
            <div class="absolute top-1 right-1 flex gap-1">
                <button type="button" class="subq-img-left px-1.5 py-0.5 bg-white/90 text-gray-700 text-xs rounded border hover:bg-gray-100" title="Move Left">←</button>
                <button type="button" class="subq-img-right px-1.5 py-0.5 bg-white/90 text-gray-700 text-xs rounded border hover:bg-gray-100" title="Move Right">→</button>
                <button type="button" class="subq-img-replace px-1.5 py-0.5 bg-blue-600 text-white text-xs rounded hover:bg-blue-700" title="Replace Image">↻</button>
                <button type="button" class="subq-img-remove px-1.5 py-0.5 bg-red-600 text-white text-xs rounded hover:bg-red-700" title="Remove Image">✕</button>
            </div>
            <input type="file" accept="image/jpeg, image/jpg, image/png, image/webp" class="hidden subq-img-replace-input">
        </div>
        <input type="text" class="subq-img-caption w-full border border-gray-200 px-2 py-1 rounded text-xs" value="${escapeServiceHtml(item.caption)}" placeholder="Caption (optional)">
        <input type="text" class="subq-img-alt w-full border border-gray-200 px-2 py-1 rounded text-xs" value="${escapeServiceHtml(item.altText)}" placeholder="Alt text (optional)">
    `;

    imgCard.querySelector('.subq-img-left').addEventListener('click', () => {
        if (imgCard.previousElementSibling) {
            galleryGrid.insertBefore(imgCard, imgCard.previousElementSibling);
        }
    });
    imgCard.querySelector('.subq-img-right').addEventListener('click', () => {
        if (imgCard.nextElementSibling) {
            galleryGrid.insertBefore(imgCard.nextElementSibling, imgCard);
        }
    });
    imgCard.querySelector('.subq-img-remove').addEventListener('click', () => {
        imgCard.remove();
    });

    const repBtn = imgCard.querySelector('.subq-img-replace');
    const repInput = imgCard.querySelector('.subq-img-replace-input');
    repBtn.addEventListener('click', () => repInput.click());
    repInput.addEventListener('change', () => {
        const repFile = repInput.files && repInput.files[0];
        if (!repFile) return;
        const err = validateSubQClientFile(repFile);
        if (err) {
            toastr.error(err);
            repInput.value = '';
            return;
        }
        if (imgCard.dataset.existingId) {
            imgCard._replaceFile = repFile;
        } else {
            imgCard._newFile = repFile;
        }
        const reader = new FileReader();
        reader.onload = e => {
            imgCard.querySelector('.subq-img-preview').src = e.target.result;
        };
        reader.readAsDataURL(repFile);
        repInput.value = '';
    });

    // Drag-and-drop image reordering within the Sub Question gallery
    imgCard.addEventListener('dragstart', e => {
        window.__draggedSubQImgCard = imgCard;
        imgCard.classList.add('opacity-50');
        if (e.dataTransfer) {
            e.dataTransfer.effectAllowed = 'move';
        }
    });
    imgCard.addEventListener('dragend', () => {
        imgCard.classList.remove('opacity-50');
        window.__draggedSubQImgCard = null;
    });
    imgCard.addEventListener('dragover', e => {
        if (window.__draggedSubQImgCard && window.__draggedSubQImgCard.parentElement === galleryGrid) {
            e.preventDefault();
        }
    });
    imgCard.addEventListener('drop', e => {
        const dragged = window.__draggedSubQImgCard;
        if (!dragged || dragged === imgCard || dragged.parentElement !== galleryGrid) return;
        e.preventDefault();
        const cards = Array.from(galleryGrid.children);
        if (cards.indexOf(dragged) < cards.indexOf(imgCard)) {
            galleryGrid.insertBefore(dragged, imgCard.nextSibling);
        } else {
            galleryGrid.insertBefore(dragged, imgCard);
        }
    });

    return imgCard;
}

function moveDomNodeSafely(node, targetNode, position) {
    if (typeof tinymce !== 'undefined') {
        tinymce.triggerSave();
    }
    const reinitIds = [];
    node.querySelectorAll('textarea').forEach(ta => {
        if (ta.id && typeof tinymce !== 'undefined' && tinymce.get(ta.id)) {
            reinitIds.push(ta.id);
            tinymce.remove(tinymce.get(ta.id));
        }
    });

    if (position === 'before') {
        node.parentElement.insertBefore(node, targetNode);
    } else {
        node.parentElement.insertBefore(targetNode, node);
    }

    reinitIds.forEach(edId => initWdescEditors('#' + edId));
}

function refreshVariantOrderingUI() {
    document.querySelectorAll('#variantWrapper .variant-card').forEach((card, idx) => {
        const badge = card.querySelector('.variant-badge');
        const sortInput = card.querySelector('.variant-sort-input');
        if (badge) badge.textContent = `Main Question #${idx + 1}`;
        if (sortInput) sortInput.value = String(idx);
    });
}

function refreshSubQuestionOrderingUI(variantCard) {
    const sqCards = variantCard.querySelectorAll('.sub-questions-container .subq-card');
    const countBadge = variantCard.querySelector('.subq-count-badge');
    if (countBadge) countBadge.textContent = String(sqCards.length);
    sqCards.forEach((sqCard, idx) => {
        const badge = sqCard.querySelector('.subq-badge');
        if (badge) badge.textContent = `Sub Question #${idx + 1}`;
    });
}

function appendSubQuestionsToFormData(formData) {
    document.querySelectorAll('#variantWrapper .variant-card').forEach((card, vIdx) => {
        const vKey = card.dataset.variantKey || String(vIdx);
        const sortInput = card.querySelector('.variant-sort-input');
        if (sortInput) sortInput.value = String(vIdx);

        card.querySelectorAll('.sub-questions-container .subq-card').forEach((sqCard, sqIdx) => {
            const sqKey = sqCard.dataset.sqKey;
            const sqId = sqCard.dataset.sqId || '';
            const titleVal = (sqCard.querySelector('.subq-title-input')?.value || '').trim();
            const editorEl = sqCard.querySelector('.subq-editor');
            const descVal = editorEl ? editorEl.value : '';

            formData.append(`sub_questions[${vKey}][${sqKey}][id]`, sqId);
            formData.append(`sub_questions[${vKey}][${sqKey}][title]`, titleVal);
            formData.append(`sub_questions[${vKey}][${sqKey}][description]`, descVal);
            formData.append(`sub_questions[${vKey}][${sqKey}][sort_order]`, String(sqIdx));

            let existingIdx = 0;
            let newIdx = 0;
            sqCard.querySelectorAll('.subq-gallery-grid .subq-img-card').forEach((imgCard, imgOrder) => {
                const caption = (imgCard.querySelector('.subq-img-caption')?.value || '').trim();
                const altText = (imgCard.querySelector('.subq-img-alt')?.value || '').trim();

                if (imgCard.dataset.existingId) {
                    const exId = imgCard.dataset.existingId;
                    formData.append(`subq_existing[${vKey}][${sqKey}][${existingIdx}][id]`, exId);
                    formData.append(`subq_existing[${vKey}][${sqKey}][${existingIdx}][caption]`, caption);
                    formData.append(`subq_existing[${vKey}][${sqKey}][${existingIdx}][alt_text]`, altText);
                    formData.append(`subq_existing[${vKey}][${sqKey}][${existingIdx}][sort_order]`, String(imgOrder));
                    if (imgCard._replaceFile) {
                        formData.append(`subq_replace[${vKey}][${sqKey}][${exId}]`, imgCard._replaceFile);
                    }
                    existingIdx += 1;
                } else if (imgCard._newFile) {
                    formData.append(`subq_files[${vKey}][${sqKey}][]`, imgCard._newFile);
                    formData.append(`subq_new_meta[${vKey}][${sqKey}][${newIdx}][caption]`, caption);
                    formData.append(`subq_new_meta[${vKey}][${sqKey}][${newIdx}][alt_text]`, altText);
                    formData.append(`subq_new_meta[${vKey}][${sqKey}][${newIdx}][sort_order]`, String(imgOrder));
                    newIdx += 1;
                }
            });
        });
    });
}

$('#serviceForm').on('submit', function (e) {
    e.preventDefault();
    if (typeof tinymce !== 'undefined') {
        tinymce.triggerSave();
    }
    refreshVariantOrderingUI();

    let modal = $('#serviceModal');
    const previewImg = $('#previewImg');
    let webForm = $('#serviceForm');
    const formData = new FormData(this);
    appendSubQuestionsToFormData(formData);

    $('.is-invalid').removeClass('is-invalid');
    $('.invalid-feedback').empty();
    $('.error-text').remove();
    $('#submitBtn').prop('disabled', true).html(
        '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Saving...'
    );
    $.ajax({
        url: App.cust() + '/save',
        method: 'POST',
        data: formData,
        contentType: false,
        processData: false,
        dataType: 'json',

        success: function (response) {

            if (response.success) {
                toastr.success(response.message);
                destroyDynamicEditors();
                webForm[0].reset();
                modal.addClass('hidden');
                previewImg.attr('src', '');
                $('#edit_id').val('');
                loadServices();
                $('#subcategory').empty();
            } else {
                if (response.errors) {
                    $.each(response.errors, function (field, message) {
                        toastr.error(message.replaceAll('_', ' '));
                        $('#' + field).addClass('is-invalid');
                        $('#' + field + '_error').text(message.replaceAll('_', ' '));
                    });
                } else {
                    if (response.pointsErrors) {
                        $(".error-text").remove();
                        $.each(response.pointsErrors, function (filed, message) {
                            let parts = filed.split('.');
                            let fieldName = parts[0];
                            let index = parts[1];
                            toastr.error(message);

                            if (typeof index !== "undefined") {
                                let input = $("[name='" + fieldName + "[]']").eq(index);
                                if (input.length > 0) {
                                    input.after('<span class="error-text text-danger">' + message + '</span>');
                                }
                            }
                        });
                    }
                    else if (response.variantErrors || response.subQuestionErrors) {
                        $(".error-text").remove();
                        if (response.variantErrors) {
                            $.each(response.variantErrors, function (filed, message) {
                                let parts = filed.split('.');
                                let fieldName = parts[0];
                                let index = parts[1];
                                toastr.error(message);

                                if (typeof index !== "undefined") {
                                    let input = $("[name='" + fieldName + "[]']").eq(index);
                                    if (input.length > 0) {
                                        input.after('<span class="error-text text-danger">' + message + '</span>');
                                    }
                                }
                            });
                        }
                        if (response.subQuestionErrors) {
                            response.subQuestionErrors.forEach(msg => toastr.error(msg));
                        }
                    } else {
                        toastr.error(response.message);
                    }
                }
            }
        }, error: function () {
            toastr.error('An error occurred while saving ');
        },
        complete: function () {
            $('#submitBtn').prop('disabled', false).text('Save ');
        }
    });
});

loadServices();
serviceData = [];
function loadServices(search = '') {
    search = $('#searchProductInput').val();
    $.ajax({
        url: App.cust() + 'data',
        method: 'POST',
        data: { search: search },
        dataType: 'json',
        success: function (res) {
            if (res.success) {
                serviceData = res;
                renderfun();
            } else {
                html = `<div class="text-center py-8">
                    <h3 class="text-lg font-medium text-gray-700">No Data found</h3>
                    <p class="text-gray-500 mt-1">${(res.message ? res.message : 'Try adjusting your search')}</p>
                </div>`
                $('#servicesTable').html(html);
            }
        }
    })
}
let currentPage = 1;
let rowsPerPage = 10;
let allData = [];
function renderfun(response) {
    let html = '';
    allData = response;
    if (serviceData.result.length === 0) {
        html += `<div class="text-center py-8">
                    <h3 class="text-lg font-medium text-gray-700">No Data found</h3>
                    <p class="text-gray-500 mt-1">${(results.message ? results.message : 'Try adjusting your search')}</p>
                </div>`
        $('#servicesTable').html(html);
    } else {
        let start = (currentPage - 1) * rowsPerPage;
        let end = start + rowsPerPage;
        let paginatedData = serviceData.result.slice(start, end);
        html += `
        <div class="overflow-x-auto w-full">
            <table class="min-w-full border border-gray-200 divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-100 text-gray-600 uppercase text-xs">
                    <tr>
                        <th class="px-4 py-3 text-left font-medium">S/N</th>
                        <th class="px-4 py-3 text-left font-medium">Image</th>
                        <th class="px-4 py-3 text-left font-medium">Title</th>
                        <th class="px-4 py-3 text-left font-medium">Short Description</th>
                        <th class="px-4 py-3 text-center font-medium">Actions</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">`
        paginatedData.forEach(function (item, idx) {
            html += `<tr>
                <td class="px-2 py-2 whitespace-nowrap border border-gray-300">${start + idx + 1}</td>
                <td class="px-2 py-2 whitespace-nowrap border border-gray-300">
                    <div class="flex items-center">
                        <div class="text-sm font-medium text-gray-900">
                        <img src="${item.image ? item.image : App.getSiteurl() + 'uploads/default.png'}" class="w-20" />
                        </div>
                    </div>
                </td>
                <td class="px-2 py-2 text-gray-700 break-words max-w-x border border-gray-300 font-extralight">${item.title}</td>
                <td class="px-2 py-2 text-gray-700 break-words max-w-x border border-gray-300 font-extralight text-xs">${item.shortnote}</td>
                <td class="px-2 py-2 whitespace-nowrap border border-gray-300">
                    <button class="btn btn-sm btn-primary edit-expertise" onclick="openModal('${item.careerId}')">Edit</button>
                    <button class="btn btn-sm btn-danger delete-expertise" type="button" onclick="deleteItem(this)" data-id="${item.careerId}" >Delete</button>
                </td>
            </tr>`;
        });
        html += `</tbody>
        </table></div>`;

        let totalPages = Math.ceil(serviceData.result.length / rowsPerPage);
        html += `
            <div class="flex justify-between items-center mt-4">
                <div>
                    <label class="mr-2">Rows per page:</label>
                    <select onchange="changeRowsPerPage(this.value)" class="px-2 py-1 border rounded">
                
                        <option value="10"  ${rowsPerPage == 10 ? 'selected' : ''}>10</option>
                        <option value="20"  ${rowsPerPage == 20 ? 'selected' : ''}>20</option>
                        <option value="50"  ${rowsPerPage == 50 ? 'selected' : ''}>50</option>
                        <option value="100" ${rowsPerPage == 100 ? 'selected' : ''}>100</option>
                    </select>
                </div>
                <div>
                    <button onclick="prevPage()" ${currentPage === 1 ? 'disabled' : ''} class="px-3 py-1 bg-gray-200 rounded disabled:opacity-50">Prev</button>
                    <span class="mx-2">Page ${currentPage} of ${totalPages}</span>
                    <button onclick="nextPage(${totalPages})" ${currentPage === totalPages ? 'disabled' : ''} class="px-3 py-1 bg-gray-200 rounded disabled:opacity-50">Next</button>
                </div>
            </div>`;

    }
    $('#servicesTable').html(html);
}

// Change rows per page
function changeRowsPerPage(value) {
    rowsPerPage = parseInt(value);
    currentPage = 1;
    renderfun(serviceData);
}

// Pagination functions
function prevPage() {
    if (currentPage > 1) {
        currentPage--;
        renderfun(serviceData);
    }
}
function nextPage(totalPages) {
    if (currentPage < totalPages) {
        currentPage++;
        renderfun(serviceData);
    }
}
$(document).on('keyup change', '#searchProductInput', loadServices);

function deleteItem(e) {
    let id = $(e).data('id');
    if (confirm('are you sure You want to Delete This')) {
        if (id) {
            $.ajax({
                url: App.cust() + 'delete/' + id,
                type: "DELETE",
                dataType: 'json',
                success: function (response) {
                    if (response.success) {
                        Swal.fire({ title: "Done!", text: response.message, icon: "success" });
                        loadServices();
                    } else {
                        Swal.fire({ title: "Oops!", text: response.message, icon: "error" });
                    }
                }
            })
        } else {
            toastr.error('OOps Item Not Found !Pls try later', 'Error', {
                allProductstimeOut: 10000,
                extendedTimeOut: 5000,
                closeButton: true,
                progressBar: true
            });
        }
    }
}

// function deleteGallery(e) {
//     if(e) {
//         if(confirm('are you sure . You want to delete this ?'))
//         fetch(App.getSiteurl()+'admin/delete-gallery/'+`${e}`, {
//             method: 'POST',    
//         }).then(res => res.json()).then(response => {
//             if(response) {

//             }
//         });
//     }
// }
document.addEventListener('click', function (e) {
    if (e.target.classList.contains('delete-btn')) {
        const btn = e.target;
        const galleryId = btn.getAttribute('data-id');
        console.log('Deleting gallery:', galleryId);

        // Hide the parent .relative div
        const parentDiv = btn.closest('.relative');
        // if (parentDiv) {
        //     parentDiv.style.display = 'none';
        // }
        if (confirm('are you sure . You want to delete this ?')) {
            fetch(App.cust() + 'delete-gallery/' + galleryId, {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Content-Type': 'application/json'
                }
            })
                .then(res => res.json())
                .then(result => {
                    if (result.success) {
                        toastr.success(result.message);
                        parentDiv.style.display = 'none';
                    } else {
                        toastr.error(result.message);
                    }
                })
        }

    }
})

function initVariantImageHandler() {

    document.querySelectorAll('.variantImages').forEach(input => {

        if (input.dataset.bound) return;
        input.dataset.bound = true;

        const preview = input.closest('.new-row').querySelector('.variantPreview');
        let selectedFiles = [];

        input.addEventListener('change', function () {

            Array.from(this.files).forEach(file => {

                if (selectedFiles.some(f => f.name === file.name && f.size === file.size)) return;

                selectedFiles.push(file);

                const reader = new FileReader();
                reader.onload = e => {

                    const box = document.createElement('div');
                    box.className = 'relative';

                    box.innerHTML = `
                        <img src="${e.target.result}"
                             class="w-24 h-24 object-cover border rounded">
                        <button type="button"
                            class="absolute top-0 right-0 bg-red-600 text-white text-xs px-1 rounded">
                            ✕
                        </button>
                    `;

                    box.querySelector('button').onclick = () => {
                        selectedFiles = selectedFiles.filter(f => f !== file);
                        updateInputFiles(input, selectedFiles);
                        box.remove();
                    };

                    preview.appendChild(box);
                };

                reader.readAsDataURL(file);
            });

            updateInputFiles(input, selectedFiles);
        });
    });
}

/* ============================
   UPDATE INPUT FILE LIST
============================= */
function updateInputFiles(input, files) {
    const dt = new DataTransfer();
    files.forEach(file => dt.items.add(file));
    input.files = dt.files;
}

function removeVariantImage(e) {
    if (confirm('are you sure . You want to delte this image')) {
        let id = $(e).data('id')
        if (id) {
            $.ajax({
                url: App.getSiteurl() + 'admin/services/delete-variant-gallery/' + id,
                type: "DELETE",
                dataType: 'json',
                success: function (response) {
                    if (response.success) {
                        Swal.fire({ title: "Done!", text: response.message, icon: "success" });
                        $('#' + id).remove();
                    } else {
                        Swal.fire({ title: "Oops!", text: response.message, icon: "error" });
                    }
                }
            })
        } else {
            toastr.error('OOps Item Not Found !Pls try later', 'Error', {
                allProductstimeOut: 10000,
                extendedTimeOut: 5000,
                closeButton: true,
                progressBar: true
            });
        }
    }
}
$(document).on('change', '#category', function (e, selectedSubcategoryId = null) {
    let id = $(this).val();
    $('#subcategory').empty(); // clear old options
    if (id) {
        $.ajax({
            url: App.getSiteurl() + 'admin/services/subcategories/' + id,
            type: "POST",
            dataType: 'json',
            success: function (res) {
                if (res.success) {
                    if (res.categories.length > 0) {
                        $('#subcategory').append('<option value="">Select Sub Category</option>');
                        res.categories.forEach(category => {
                            $('#subcategory').append(
                                `<option value="${category.id}">${category.category}</option>`
                            );
                        });
                        if (selectedSubcategoryId) {
                            $('#subcategory').val(selectedSubcategoryId);
                        }
                    } else {
                        $('#subcategory').empty()
                    }

                }
            }
        })
    }
})