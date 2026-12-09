const BlogContentEditor = (function ($) {
    const ALLOWED_TYPES = ['image/jpeg', 'image/png', 'image/webp'];
    const ALLOWED_EXTS = ['jpg', 'jpeg', 'png', 'webp'];
    const MAX_FILE_SIZE = 5 * 1024 * 1024; // 5 MB

    let blockSeq = 0;
    const pendingFiles = new Map(); // fileKey -> File
    const objectUrls = new Map();   // fileKey -> blob URL
    let insertAfterCard = null;
    let replaceTargetCard = null;
    let draggedCard = null;

    function escapeHtml(text) {
        if (text === null || text === undefined) return '';
        return String(text)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function formatBytes(bytes) {
        if (!bytes) return '0 B';
        if (bytes < 1024) return bytes + ' B';
        if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(1) + ' KB';
        return (bytes / (1024 * 1024)).toFixed(2) + ' MB';
    }

    function validateImageFile(file) {
        if (!file) return 'No file selected.';
        const ext = (file.name.split('.').pop() || '').toLowerCase();
        const typeOk = ALLOWED_TYPES.includes((file.type || '').toLowerCase());
        const extOk = ALLOWED_EXTS.includes(ext);

        if (!typeOk && !extOk) {
            return `Unsupported image format "${file.name}". Only JPG, JPEG, PNG, and WEBP are allowed.`;
        }
        if (file.type && !typeOk) {
            return `Unsupported MIME type for "${file.name}". Only JPG, JPEG, PNG, and WEBP are allowed.`;
        }
        if (file.size > MAX_FILE_SIZE) {
            return `Image "${file.name}" exceeds the 5 MB size limit.`;
        }
        return null;
    }

    function initTextEditor(editorId, initialHtml) {
        if (typeof tinymce === 'undefined') return;
        const existing = tinymce.get(editorId);
        if (existing) {
            existing.remove();
        }
        tinymce.init({
            selector: '#' + editorId,
            plugins: 'lists link image table code',
            toolbar: 'undo redo | blocks | bold italic underline | bullist numlist | link insertBlockImage | code',
            block_formats: 'Paragraph=p; Heading 1=h1; Heading 2=h2; Heading 3=h3; Heading 4=h4; Heading 5=h5; Heading 6=h6',
            height: 240,
            menubar: false,
            branding: false,
            promotion: false,
            convert_urls: false,
            setup: function (editor) {
                editor.ui.registry.addButton('insertBlockImage', {
                    icon: 'image',
                    tooltip: 'Upload & Insert Image Below',
                    onAction: function () {
                        const textareaEl = document.getElementById(editorId);
                        insertAfterCard = textareaEl ? textareaEl.closest('.blog-block-card') : null;
                        $('#blockMultiImageInput').val('').trigger('click');
                    }
                });
                editor.on('init', function () {
                    editor.setContent(initialHtml || '');
                });
                editor.on('change keyup blur', function () {
                    editor.save();
                });
            }
        });
    }

    function getTextEditorContent(cardEl) {
        const editorId = cardEl.getAttribute('data-editor-id');
        if (editorId && typeof tinymce !== 'undefined') {
            const ed = tinymce.get(editorId);
            if (ed) {
                ed.save();
                return ed.getContent();
            }
        }
        const ta = cardEl.querySelector('.blog-block-editor');
        return ta ? ta.value : '';
    }

    function destroyTextEditor(cardEl) {
        const editorId = cardEl.getAttribute('data-editor-id');
        if (editorId && typeof tinymce !== 'undefined') {
            const ed = tinymce.get(editorId);
            if (ed) {
                ed.save();
                ed.remove();
            }
        }
    }

    function refreshOrderLabels() {
        const cards = $('#contentBlocksList > .blog-block-card');
        const total = cards.length;
        cards.each(function (index) {
            const card = $(this);
            const type = card.attr('data-block-type');
            const label = type === 'image' ? 'Image' : 'Text Section';
            card.find('.block-order-label').text(`#${index + 1} • ${label}`);
            card.find('.move-block-up').prop('disabled', index === 0).toggleClass('opacity-40 cursor-not-allowed', index === 0);
            card.find('.move-block-down').prop('disabled', index === total - 1).toggleClass('opacity-40 cursor-not-allowed', index === total - 1);
        });
        $('#blocksCountBadge').text(`${total} block${total === 1 ? '' : 's'}`);
    }

    function insertCardElement(cardEl, afterEl) {
        const container = document.getElementById('contentBlocksList');
        if (!container) return;
        if (afterEl && afterEl.parentNode === container) {
            if (afterEl.nextSibling) {
                container.insertBefore(cardEl, afterEl.nextSibling);
            } else {
                container.appendChild(cardEl);
            }
        } else {
            container.appendChild(cardEl);
        }
        refreshOrderLabels();
    }

    function addTextBlock(initialHtml = '', afterEl = null) {
        const uid = ++blockSeq;
        const editorId = `block_tinymce_${uid}`;
        const card = document.createElement('div');
        card.className = 'blog-block-card bg-white border border-gray-200 rounded-lg shadow-sm overflow-hidden';
        card.setAttribute('data-block-type', 'text');
        card.setAttribute('data-editor-id', editorId);
        card.setAttribute('draggable', 'false');

        card.innerHTML = `
            <div class="flex flex-wrap items-center justify-between gap-2 px-3 py-2 bg-gray-100 border-b border-gray-200">
                <div class="flex items-center gap-2">
                    <span class="block-drag-handle text-gray-500 hover:text-gray-800 px-1" title="Drag to reorder">
                        <i class="bi bi-grip-vertical"></i>
                    </span>
                    <span class="block-order-label text-xs font-semibold text-blue-700 bg-blue-50 border border-blue-200 px-2 py-0.5 rounded">Text Section</span>
                </div>
                <div class="flex flex-wrap items-center gap-1">
                    <button type="button" class="move-block-up px-2 py-1 text-xs border border-gray-300 bg-white rounded hover:bg-gray-50" title="Move Up">↑</button>
                    <button type="button" class="move-block-down px-2 py-1 text-xs border border-gray-300 bg-white rounded hover:bg-gray-50" title="Move Down">↓</button>
                    <button type="button" class="insert-text-below px-2 py-1 text-xs border border-blue-300 text-blue-700 bg-white rounded hover:bg-blue-50" title="Add Text Below">+ Text</button>
                    <button type="button" class="insert-image-below px-2 py-1 text-xs border border-emerald-300 text-emerald-700 bg-white rounded hover:bg-emerald-50" title="Insert Image Below">+ Image</button>
                    <button type="button" class="remove-block-btn px-2 py-1 text-xs border border-red-200 text-red-600 bg-white rounded hover:bg-red-50" title="Remove Block">✕</button>
                </div>
            </div>
            <div class="p-2">
                <textarea id="${editorId}" class="blog-block-editor w-full">${escapeHtml(initialHtml)}</textarea>
            </div>
        `;

        insertCardElement(card, afterEl);
        initTextEditor(editorId, initialHtml);
        return card;
    }

    function addImageBlock(opts = {}, afterEl = null) {
        const uid = ++blockSeq;
        let previewUrl = '';
        let fileKey = '';
        let statusLabel = 'Saved image';
        let existingPath = opts.imagePath || '';
        let blockId = opts.blockId ? String(opts.blockId) : '';
        let altText = opts.alt || '';

        if (opts.file) {
            const err = validateImageFile(opts.file);
            if (err) {
                toastr.error(err);
                return null;
            }
            fileKey = `bf_${uid}`;
            pendingFiles.set(fileKey, opts.file);
            previewUrl = URL.createObjectURL(opts.file);
            objectUrls.set(fileKey, previewUrl);
            statusLabel = `New: ${opts.file.name} (${formatBytes(opts.file.size)})`;
        } else {
            previewUrl = opts.imageUrl || '';
        }

        const card = document.createElement('div');
        card.className = 'blog-block-card bg-white border border-gray-200 rounded-lg shadow-sm overflow-hidden';
        card.setAttribute('data-block-type', 'image');
        card.setAttribute('data-file-key', fileKey);
        card.setAttribute('data-block-id', blockId);
        card.setAttribute('data-existing-path', existingPath);
        card.setAttribute('draggable', 'false');

        card.innerHTML = `
            <div class="flex flex-wrap items-center justify-between gap-2 px-3 py-2 bg-emerald-50/70 border-b border-gray-200">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="block-drag-handle text-gray-500 hover:text-gray-800 px-1" title="Drag to reorder">
                        <i class="bi bi-grip-vertical"></i>
                    </span>
                    <span class="block-order-label text-xs font-semibold text-emerald-700 bg-emerald-100 border border-emerald-200 px-2 py-0.5 rounded">Image</span>
                    <span class="block-image-status text-xs text-gray-600 truncate max-w-[220px]">${escapeHtml(statusLabel)}</span>
                </div>
                <div class="flex flex-wrap items-center gap-1">
                    <button type="button" class="move-block-up px-2 py-1 text-xs border border-gray-300 bg-white rounded hover:bg-gray-50" title="Move Up">↑</button>
                    <button type="button" class="move-block-down px-2 py-1 text-xs border border-gray-300 bg-white rounded hover:bg-gray-50" title="Move Down">↓</button>
                    <button type="button" class="replace-image-btn px-2 py-1 text-xs border border-amber-300 text-amber-700 bg-white rounded hover:bg-amber-50" title="Replace Image">Replace</button>
                    <button type="button" class="insert-text-below px-2 py-1 text-xs border border-blue-300 text-blue-700 bg-white rounded hover:bg-blue-50" title="Add Text Below">+ Text</button>
                    <button type="button" class="insert-image-below px-2 py-1 text-xs border border-emerald-300 text-emerald-700 bg-white rounded hover:bg-emerald-50" title="Insert Image Below">+ Image</button>
                    <button type="button" class="remove-block-btn px-2 py-1 text-xs border border-red-200 text-red-600 bg-white rounded hover:bg-red-50" title="Remove Image">✕</button>
                </div>
            </div>
            <div class="p-3 space-y-2 image-drop-target">
                <div class="bg-gray-50 border border-gray-200 rounded p-2 flex items-center justify-center">
                    <img src="${escapeHtml(previewUrl)}" alt="${escapeHtml(altText)}" class="block-image-preview max-h-60 max-w-full object-contain rounded" />
                </div>
                <input type="text" class="block-image-alt w-full px-3 py-1.5 text-sm border border-gray-300 rounded focus:ring-2 focus:ring-blue-500 focus:border-blue-500" value="${escapeHtml(altText)}" placeholder="Image caption / alt text (optional)" />
            </div>
        `;

        insertCardElement(card, afterEl);
        return card;
    }

    function replaceImageInCard(cardEl, file) {
        const err = validateImageFile(file);
        if (err) {
            toastr.error(err);
            return;
        }
        const oldKey = cardEl.getAttribute('data-file-key');
        if (oldKey) {
            if (objectUrls.has(oldKey)) {
                URL.revokeObjectURL(objectUrls.get(oldKey));
                objectUrls.delete(oldKey);
            }
            pendingFiles.delete(oldKey);
        }

        const newKey = `bf_${++blockSeq}`;
        const previewUrl = URL.createObjectURL(file);
        pendingFiles.set(newKey, file);
        objectUrls.set(newKey, previewUrl);

        cardEl.setAttribute('data-file-key', newKey);
        cardEl.setAttribute('data-existing-path', '');
        cardEl.setAttribute('data-block-id', '');

        const imgEl = cardEl.querySelector('.block-image-preview');
        if (imgEl) imgEl.src = previewUrl;
        const statusEl = cardEl.querySelector('.block-image-status');
        if (statusEl) statusEl.textContent = `Replaced: ${file.name} (${formatBytes(file.size)})`;
    }

    function moveCard(cardEl, direction) {
        const container = document.getElementById('contentBlocksList');
        if (!container || !cardEl) return;

        const isText = cardEl.getAttribute('data-block-type') === 'text';
        let savedHtml = '';
        let editorId = '';
        if (isText) {
            editorId = cardEl.getAttribute('data-editor-id');
            savedHtml = getTextEditorContent(cardEl);
            destroyTextEditor(cardEl);
        }

        if (direction === 'up' && cardEl.previousElementSibling) {
            container.insertBefore(cardEl, cardEl.previousElementSibling);
        } else if (direction === 'down' && cardEl.nextElementSibling) {
            container.insertBefore(cardEl.nextElementSibling, cardEl);
        }

        if (isText && editorId) {
            initTextEditor(editorId, savedHtml);
        }
        refreshOrderLabels();
    }

    function reorderCardBeforeOrAfter(sourceCard, targetCard, placeAfter) {
        const container = document.getElementById('contentBlocksList');
        if (!container || !sourceCard || !targetCard || sourceCard === targetCard) return;

        const isText = sourceCard.getAttribute('data-block-type') === 'text';
        let savedHtml = '';
        let editorId = '';
        if (isText) {
            editorId = sourceCard.getAttribute('data-editor-id');
            savedHtml = getTextEditorContent(sourceCard);
            destroyTextEditor(sourceCard);
        }

        if (placeAfter) {
            container.insertBefore(sourceCard, targetCard.nextSibling);
        } else {
            container.insertBefore(sourceCard, targetCard);
        }

        if (isText && editorId) {
            initTextEditor(editorId, savedHtml);
        }
        refreshOrderLabels();
    }

    function removeCard(cardEl) {
        if (!cardEl) return;
        const type = cardEl.getAttribute('data-block-type');
        if (type === 'text') {
            destroyTextEditor(cardEl);
        } else if (type === 'image') {
            const fileKey = cardEl.getAttribute('data-file-key');
            if (fileKey) {
                if (objectUrls.has(fileKey)) {
                    URL.revokeObjectURL(objectUrls.get(fileKey));
                    objectUrls.delete(fileKey);
                }
                pendingFiles.delete(fileKey);
            }
        }
        cardEl.remove();
        refreshOrderLabels();
    }

    function handleFilesInsertion(fileList, afterEl = null) {
        const files = Array.from(fileList || []);
        if (!files.length) return;

        let cursor = afterEl;
        files.forEach(file => {
            const newCard = addImageBlock({ file }, cursor);
            if (newCard) {
                cursor = newCard;
            }
        });
    }

    function reset() {
        const cards = document.querySelectorAll('#contentBlocksList > .blog-block-card');
        cards.forEach(card => {
            if (card.getAttribute('data-block-type') === 'text') {
                destroyTextEditor(card);
            }
        });
        objectUrls.forEach(url => URL.revokeObjectURL(url));
        objectUrls.clear();
        pendingFiles.clear();
        insertAfterCard = null;
        replaceTargetCard = null;
        draggedCard = null;
        $('#contentBlocksList').empty();
        $('#description').val('');
        $('#content_blocks_input').val('[]');
        refreshOrderLabels();
    }

    function loadBlocks(contentBlocks, fallbackDescription = '') {
        reset();
        if (Array.isArray(contentBlocks) && contentBlocks.length > 0) {
            contentBlocks.forEach(blk => {
                if (blk.block_type === 'image') {
                    addImageBlock({
                        blockId: blk.id,
                        imagePath: blk.image_path,
                        imageUrl: blk.image_url,
                        alt: blk.content || ''
                    });
                } else {
                    addTextBlock(blk.content || '');
                }
            });
        } else if (fallbackDescription && fallbackDescription.trim() !== '') {
            addTextBlock(fallbackDescription);
        } else {
            addTextBlock('');
        }
    }

    function appendToFormData(formData) {
        if (typeof tinymce !== 'undefined') {
            tinymce.triggerSave();
        }
        const serialized = [];
        const htmlParts = [];

        $('#contentBlocksList > .blog-block-card').each(function () {
            const cardEl = this;
            const type = cardEl.getAttribute('data-block-type');
            if (type === 'text') {
                const html = getTextEditorContent(cardEl);
                serialized.push({
                    type: 'text',
                    html: html
                });
                if (html && html.trim() !== '') {
                    htmlParts.push(html);
                }
            } else if (type === 'image') {
                const fileKey = cardEl.getAttribute('data-file-key') || '';
                const existingPath = cardEl.getAttribute('data-existing-path') || '';
                const blockId = cardEl.getAttribute('data-block-id') || '';
                const alt = ($(cardEl).find('.block-image-alt').val() || '').trim();

                if (fileKey && pendingFiles.has(fileKey)) {
                    formData.append(`block_files[${fileKey}]`, pendingFiles.get(fileKey));
                    serialized.push({
                        type: 'image',
                        file_key: fileKey,
                        alt: alt
                    });
                } else if (existingPath) {
                    serialized.push({
                        type: 'image',
                        block_id: blockId ? parseInt(blockId, 10) : null,
                        existing_path: existingPath,
                        alt: alt
                    });
                }
            }
        });

        const combinedHtml = htmlParts.join('\n');
        $('#description').val(combinedHtml);
        $('#content_blocks_input').val(JSON.stringify(serialized));
        formData.set('description', combinedHtml);
        formData.set('content_blocks', JSON.stringify(serialized));
    }

    function bindEvents() {
        $('#addTextBlockBtn, #addTextBlockBottomBtn').on('click', function () {
            addTextBlock('');
        });

        $('#addImageBlockBtn, #addImageBlockBottomBtn').on('click', function () {
            insertAfterCard = null;
            $('#blockMultiImageInput').val('').trigger('click');
        });

        $('#blockImageDropzone').on('click', function () {
            insertAfterCard = null;
            $('#blockMultiImageInput').val('').trigger('click');
        });

        $('#blockMultiImageInput').on('change', function () {
            handleFilesInsertion(this.files, insertAfterCard);
            insertAfterCard = null;
            this.value = '';
        });

        $('#blockReplaceImageInput').on('change', function () {
            if (replaceTargetCard && this.files && this.files[0]) {
                replaceImageInCard(replaceTargetCard, this.files[0]);
            }
            replaceTargetCard = null;
            this.value = '';
        });

        // Delegate block button actions
        $('#contentBlocksList').on('click', '.move-block-up', function () {
            moveCard($(this).closest('.blog-block-card')[0], 'up');
        });
        $('#contentBlocksList').on('click', '.move-block-down', function () {
            moveCard($(this).closest('.blog-block-card')[0], 'down');
        });
        $('#contentBlocksList').on('click', '.insert-text-below', function () {
            addTextBlock('', $(this).closest('.blog-block-card')[0]);
        });
        $('#contentBlocksList').on('click', '.insert-image-below', function () {
            insertAfterCard = $(this).closest('.blog-block-card')[0];
            $('#blockMultiImageInput').val('').trigger('click');
        });
        $('#contentBlocksList').on('click', '.replace-image-btn', function () {
            replaceTargetCard = $(this).closest('.blog-block-card')[0];
            $('#blockReplaceImageInput').val('').trigger('click');
        });
        $('#contentBlocksList').on('click', '.remove-block-btn', function () {
            removeCard($(this).closest('.blog-block-card')[0]);
        });

        // Drag-and-drop OS image files onto bottom dropzone
        const dropzone = document.getElementById('blockImageDropzone');
        if (dropzone) {
            ['dragenter', 'dragover'].forEach(evt => {
                dropzone.addEventListener(evt, function (e) {
                    if (draggedCard) return;
                    e.preventDefault();
                    e.stopPropagation();
                    dropzone.classList.add('border-blue-500', 'bg-blue-50');
                });
            });
            ['dragleave', 'drop'].forEach(evt => {
                dropzone.addEventListener(evt, function (e) {
                    if (draggedCard) return;
                    e.preventDefault();
                    e.stopPropagation();
                    dropzone.classList.remove('border-blue-500', 'bg-blue-50');
                });
            });
            dropzone.addEventListener('drop', function (e) {
                if (draggedCard) return;
                if (e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files.length > 0) {
                    handleFilesInsertion(e.dataTransfer.files, null);
                }
            });
        }

        // Drag-and-drop block reordering via handle + dropping image onto an image card to replace
        const listEl = document.getElementById('contentBlocksList');
        if (listEl) {
            listEl.addEventListener('mousedown', function (e) {
                const handle = e.target.closest('.block-drag-handle');
                if (handle) {
                    const card = handle.closest('.blog-block-card');
                    if (card) card.setAttribute('draggable', 'true');
                }
            });
            listEl.addEventListener('mouseup', function () {
                listEl.querySelectorAll('.blog-block-card').forEach(c => c.setAttribute('draggable', 'false'));
            });
            listEl.addEventListener('dragstart', function (e) {
                const card = e.target.closest('.blog-block-card');
                if (!card || card.getAttribute('draggable') !== 'true') {
                    e.preventDefault();
                    return;
                }
                draggedCard = card;
                card.classList.add('is-dragging');
                if (e.dataTransfer) {
                    e.dataTransfer.effectAllowed = 'move';
                    e.dataTransfer.setData('text/plain', 'blog-block');
                }
            });
            listEl.addEventListener('dragend', function () {
                if (draggedCard) {
                    draggedCard.classList.remove('is-dragging');
                    draggedCard.setAttribute('draggable', 'false');
                }
                draggedCard = null;
                listEl.querySelectorAll('.blog-block-card').forEach(c => {
                    c.classList.remove('drag-over-top', 'drag-over-bottom');
                });
            });
            listEl.addEventListener('dragover', function (e) {
                const targetCard = e.target.closest('.blog-block-card');
                if (draggedCard && targetCard && targetCard !== draggedCard) {
                    e.preventDefault();
                    const rect = targetCard.getBoundingClientRect();
                    const isAfter = (e.clientY - rect.top) > (rect.height / 2);
                    listEl.querySelectorAll('.blog-block-card').forEach(c => {
                        c.classList.remove('drag-over-top', 'drag-over-bottom');
                    });
                    targetCard.classList.add(isAfter ? 'drag-over-bottom' : 'drag-over-top');
                } else if (!draggedCard && targetCard && targetCard.getAttribute('data-block-type') === 'image') {
                    // Dropping OS image file onto an image card replaces it
                    e.preventDefault();
                }
            });
            listEl.addEventListener('drop', function (e) {
                const targetCard = e.target.closest('.blog-block-card');
                if (draggedCard && targetCard && targetCard !== draggedCard) {
                    e.preventDefault();
                    const rect = targetCard.getBoundingClientRect();
                    const isAfter = (e.clientY - rect.top) > (rect.height / 2);
                    reorderCardBeforeOrAfter(draggedCard, targetCard, isAfter);
                    targetCard.classList.remove('drag-over-top', 'drag-over-bottom');
                } else if (!draggedCard && e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files.length > 0) {
                    e.preventDefault();
                    if (targetCard && targetCard.getAttribute('data-block-type') === 'image') {
                        replaceImageInCard(targetCard, e.dataTransfer.files[0]);
                    } else {
                        handleFilesInsertion(e.dataTransfer.files, targetCard);
                    }
                }
            });
        }
    }

    $(document).ready(function () {
        bindEvents();
    });

    return {
        reset,
        loadBlocks,
        addTextBlock,
        addImageBlock,
        appendToFormData
    };
})(jQuery);

function slugifyText(text) {
    return String(text || '')
        .toLowerCase()
        .trim()
        .replace(/[^a-z0-9\s-]/g, '')
        .replace(/[\s-]+/g, '-')
        .replace(/^-+|-+$/g, '');
}

function updateSlugPreview(slugVal) {
    const base = App.getSiteurl ? App.getSiteurl() : '/';
    const normalizedBase = base.endsWith('/') ? base : base + '/';
    $('#slugPreviewUrl').text(normalizedBase + 'case-study/' + (slugVal || ''));
}

function updateSeoCounters() {
    const ptLen = ($('#page_title').val() || '').length;
    $('#pageTitleCount').text(`${ptLen} / 70`).toggleClass('text-amber-600', ptLen > 70);
    const mdLen = ($('#meta_description').val() || '').length;
    $('#metaDescCount').text(`${mdLen} / 160`).toggleClass('text-amber-600', mdLen > 160);
}

function syncPublishButtonLabel() {
    const status = $('#publish_status').val() || 'published';
    if (status === 'draft') {
        $('#submitBtn').text('Save Draft');
    } else {
        $('#submitBtn').text('Save & Publish');
    }
}

$(document).ready(function () {
    $('#title').on('input', function () {
        const slugInput = $('#slug');
        if (slugInput.attr('data-manual') !== 'true') {
            const generated = slugifyText($(this).val());
            slugInput.val(generated);
            updateSlugPreview(generated);
        }
    });

    $('#slug').on('input', function () {
        $(this).attr('data-manual', 'true');
        updateSlugPreview(slugifyText($(this).val()));
    });

    $('#slug').on('blur', function () {
        const cleaned = slugifyText($(this).val());
        $(this).val(cleaned);
        updateSlugPreview(cleaned);
    });

    $('#regenerateSlugBtn').on('click', function () {
        const generated = slugifyText($('#title').val());
        $('#slug').attr('data-manual', 'false').val(generated);
        updateSlugPreview(generated);
    });

    $('#page_title, #meta_description').on('input', updateSeoCounters);
    $('#publish_status').on('change', syncPublishButtonLabel);

    $('#saveDraftBtn').on('click', function () {
        $('#publish_status').val('draft');
        syncPublishButtonLabel();
        $('#newsForm').trigger('submit');
    });
});

function openModal(id = false) {
    let modal = $('#newsModal');
    toggleModal('newsModal', true);
    modal.find('.head').text('Add ');
    let webForm = document.getElementById('newsForm');
    webForm.querySelector('#title').value = '';
    webForm.querySelector('#type').value = '';
    webForm.querySelector('#note').value = '';
    webForm.querySelector('#description').value = '';
    $('#page_title').val('');
    $('#slug').val('').attr('data-manual', 'false');
    $('#meta_keywords').val('');
    $('#meta_description').val('');
    $('#disclaimer').val('');
    $('#og_title').val('');
    $('#og_description').val('');
    $('#og_image').val('');
    $('#canonical_url').val('');
    $('#robots_index').val('index');
    $('#robots_follow').val('follow');
    $('#publish_status').val('published');
    $('#advancedSeoDetails').prop('open', false);
    updateSlugPreview('');
    updateSeoCounters();
    syncPublishButtonLabel();

    $('#selectedPreview').addClass('hidden');
    webForm.querySelector('#previewImg').src = '';
    $('#selected_image').val('');
    $('#imageInput').val('');
    const preview = $('#selectedMultiPreview');
    $('.is-invalid').removeClass('is-invalid');
    $('.invalid-feedback').empty();
    prevStep(1);
    let html = '';
    preview.html(html);
    $('#selected_images').val('');
    $('#edit_id').val('');
    BlogContentEditor.reset();

    if (id) {
        $('#edit_id').val(id);
        modal.find('.head').text('Edit');
        fetch(App.cust() + '/edit/' + `${id}`)
            .then(res => res.json())
            .then(result => {
                if (result && result[0]) {
                    const row = result[0];
                    webForm.querySelector('#title').value = row.title;
                    $('#status').val(row.jobType ?? '').trigger('change');
                    $('#duration').val(row.duration ?? '').trigger('change');
                    webForm.querySelector('#note').value = row.shortnote;
                    webForm.querySelector('#description').value = row.description || '';
                    webForm.querySelector('#type').value = row.type;
                    webForm.querySelector('#edit_id').value = row.careerId;

                    // Populate SEO & Publishing fields
                    $('#page_title').val(row.page_title || '');
                    $('#slug').val(row.slug || '').attr('data-manual', 'true');
                    $('#meta_keywords').val(row.meta_keywords || '');
                    $('#meta_description').val(row.meta_description || '');
                    $('#disclaimer').val(row.disclaimer || '');
                    $('#og_title').val(row.og_title || '');
                    $('#og_description').val(row.og_description || '');
                    $('#og_image').val(row.og_image || '');
                    $('#canonical_url').val(row.canonical_url || '');

                    const robotsStr = String(row.meta_robots || 'index, follow').toLowerCase();
                    $('#robots_index').val(robotsStr.includes('noindex') ? 'noindex' : 'index');
                    $('#robots_follow').val(robotsStr.includes('nofollow') ? 'nofollow' : 'follow');
                    $('#publish_status').val(row.publish_status === 'draft' ? 'draft' : 'published');

                    if (row.og_title || row.og_description || row.og_image || row.canonical_url || robotsStr !== 'index, follow') {
                        $('#advancedSeoDetails').prop('open', true);
                    }
                    updateSlugPreview(row.slug || '');
                    updateSeoCounters();
                    syncPublishButtonLabel();

                    BlogContentEditor.loadBlocks(
                        row.content_blocks || [],
                        row.description || ''
                    );

                    if (result[0].image) {
                        $('#selectedPreview').removeClass('hidden');
                        webForm.querySelector('#previewImg').src = result[0].image;
                    }
                    if (result[0].gallery && result[0].gallery.length > 0) {
                        $('#selectedMultiPreview').removeClass('hidden');
                        result[0].gallery.forEach(rs => {
                            html += `
                        <div class="relative group inline-block m-1">
                        <img src="${rs.img}" class="w-100 h-24 object-cover border rounded">
                        <span class="absolute delete-btn top-1 right-1 bg-red-500 text-white rounded-full p-1 text-xs hidden group-hover:block" data-id="${rs.imgId}">✕</span>
                        </div>`;
                        });
                        preview.html(html);
                    }
                    $("#productWrapper").empty();
                    $("#productWrapper").append(`<div class="border border-gray-200 rounded-lg p-2 new-row text-right">
                                <div>
                                    <label class="block mb-2 text-sm font-semibold">New Points</label>
                                    <button type="button" onclick="addPoint()" class="text-blue-600 text-sm">+ Add Point</button>
                                </div>
                            </div>`);
                    if (result[0].highlights && result[0].highlights.length > 0) {
                        result[0].highlights.forEach(carpoin => {
                            const escapeHtml = (text) => {
                                return String(text || '')
                                    .replace(/&/g, "&amp;")
                                    .replace(/</g, "&lt;")
                                    .replace(/>/g, "&gt;")
                                    .replace(/"/g, "&quot;")
                                    .replace(/'/g, "&#039;");
                            };

                            const safeValue = escapeHtml(carpoin.points);

                            let newRow = `
                            <div class="border border-gray-200 rounded-lg py-2 px-2 new-row mt-2">
                                <div class="grid grid-cols-1 md:grid-cols-4 lg:grid-cols-4 gap-4">
                                    <div class="md:col-span-3">
                                        <label>Highlights Points *</label>
                                        <input type="hidden" name="pointId[]" value="${carpoin.pointId}" />
                                        <textarea name="points[]" rows="3" class="w-full border p-2 rounded mb-2 mt-2" placeholder="Another highlight">${safeValue}</textarea>
                                        <div class="invalid-feedback" id="points_error"></div>
                                    </div>
                                    <!-- Delete Button -->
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
                }
            });
    } else {
        BlogContentEditor.loadBlocks([], '');
        $("#productWrapper").empty();
        $("#productWrapper").append(` <div class="border border-gray-200 rounded-lg p-4 new-row mt-2">
            <div>
                <label class="block mb-2 text-sm font-semibold">Highlight Points</label>
                <div id="points">
                    <input type="text" name="points[]" class="w-full border p-2 rounded mb-2" placeholder="Highlight point 1">
                    <div class="invalid-feedback" id="points_error"></div>
                </div>
                <button type="button" onclick="addPoint()" class="text-blue-600 text-sm mb-4">+ Add Point</button>
            </div>
        </div>`);
    }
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
    [1, 2, 3].forEach(i => {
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
    addNewRow();
}

$(document).on('change', 'input[name="points[]"]', function () {
    let lastSelect = $('input[name="points[]"]').last();
    if ($(this).is(lastSelect) && $(this).val() !== "") {
        addNewRow();
    }
});

function updateItemNumber() {
    $('#productWrapper .new-row').each(function (index) {
        let rowIndex = index + 1;
        $(this).find('.item-title').text('Item ' + rowIndex);
        $(this).find('input[name="points[]"]').attr('id', 'points' + rowIndex);
        $(this).find('#points_error').attr('id', 'points' + rowIndex + '_error');
    });
}

function addNewRow() {
    let newRow = `
    <div class="border border-gray-200 rounded-lg py-2 px-2 new-row mt-2">
        <div class="grid grid-cols-1 md:grid-cols-4 lg:grid-cols-4 gap-4">
            <div class="md:col-span-3">
                <label>Highlights Points *</label>
                <input type="text" name="points[]" class="w-full border p-2 rounded mb-2 mt-2" placeholder="Another highlight">
                <div class="invalid-feedback" id="points_error"></div>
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
    $(this).closest('.new-row').remove();
});

$('#newsForm').on('submit', function (e) {
    e.preventDefault();
    let modal = $('#newsModal');
    const previewImg = $('#previewImg');
    let webForm = $('#newsForm');

    const formData = new FormData(this);
    BlogContentEditor.appendToFormData(formData);

    $('.is-invalid').removeClass('is-invalid');
    $('.invalid-feedback').empty();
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
                webForm[0].reset();
                BlogContentEditor.reset();
                modal.addClass('hidden');
                previewImg.attr('src', '');
                $('#edit_id').val('');
                loadNews();
            } else {
                if (response.errors) {
                    const step1Fields = [
                        'title', 'type', 'note', 'description',
                        'page_title', 'slug', 'meta_keywords', 'meta_description',
                        'disclaimer', 'og_title', 'og_description', 'og_image',
                        'canonical_url', 'publish_status'
                    ];
                    let hasStep1Error = false;
                    $.each(response.errors, function (field, message) {
                        toastr.error(message.replaceAll('_', ' '));
                        $('#' + field).addClass('is-invalid');
                        $('#' + field + '_error').text(message.replaceAll('_', ' '));
                        if (step1Fields.includes(field)) {
                            hasStep1Error = true;
                        }
                    });
                    if (hasStep1Error) {
                        prevStep(1);
                    }
                } else if (response.pointsErrors) {
                    $(".error").remove();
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
                } else {
                    toastr.error(response.message || 'Failed to save.');
                }
            }
        },
        error: function () {
            toastr.error('An error occurred while saving ');
        },
        complete: function () {
            syncPublishButtonLabel();
            $('#submitBtn').prop('disabled', false);
        }
    });
});

loadNews();

let searchTimer = null;
$('#searchProductInput').on('input', function () {
    clearTimeout(searchTimer);
    const val = $(this).val();
    searchTimer = setTimeout(function () {
        currentPage = 1;
        loadNews(val);
    }, 300);
});

function loadNews(search = '') {
    $.ajax({
        url: App.cust() + 'data',
        method: 'POST',
        data: { search: search },
        dataType: 'json',
        success: function (res) {
            if (res.success) {
                renderfun(res);
            } else {
                let html = `<div class="text-center py-8">
                    <h3 class="text-lg font-medium text-gray-700">No Data found</h3>
                    <p class="text-gray-500 mt-1">${(res.message ? res.message : 'Try adjusting your search')}</p>
                </div>`;
                $('#blogtable').html(html);
            }
        }
    });
}

let currentPage = 1;
let rowsPerPage = 10;
let allData = [];

function changeRowsPerPage(val) {
    rowsPerPage = parseInt(val, 10) || 10;
    currentPage = 1;
    renderfun(allData);
}

function prevPage() {
    if (currentPage > 1) {
        currentPage--;
        renderfun(allData);
    }
}

function nextPage(totalPages) {
    if (currentPage < totalPages) {
        currentPage++;
        renderfun(allData);
    }
}

function renderfun(response) {
    let html = '';
    allData = response;
    if (!response.result || response.result.length === 0) {
        html += `<div class="text-center py-8">
                    <h3 class="text-lg font-medium text-gray-700">No Data found</h3>
                    <p class="text-gray-500 mt-1">${(response.message ? response.message : 'Try adjusting your search')}</p>
                </div>`;
        $('#blogtable').html(html);
    } else {
        let start = (currentPage - 1) * rowsPerPage;
        let end = start + rowsPerPage;
        let paginatedData = allData.result.slice(start, end);
        html += `
        <div class="overflow-x-auto w-full">
            <table class="min-w-full border border-gray-200 divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-100 text-gray-600 uppercase text-xs">
                    <tr>
                        <th class="px-4 py-3 text-left font-medium">S/N</th>
                        <th class="px-4 py-3 text-left font-medium">Image</th>
                        <th class="px-4 py-3 text-left font-medium">Title</th>
                        <th class="px-4 py-3 text-left font-medium">Points</th>
                        <th class="px-4 py-3 text-left font-medium">Short Description</th>
                        <th class="px-4 py-3 text-center font-medium">Actions</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">`;
        paginatedData.forEach(function (item, idx) {
            const isDraft = item.publish_status === 'draft';
            const statusBadge = isDraft
                ? '<span class="inline-block px-2 py-0.5 text-xs font-semibold rounded bg-amber-100 text-amber-800 border border-amber-200 mt-1">Draft</span>'
                : '<span class="inline-block px-2 py-0.5 text-xs font-semibold rounded bg-emerald-100 text-emerald-800 border border-emerald-200 mt-1">Published</span>';
            const base = App.getSiteurl ? App.getSiteurl() : '/';
            const normBase = base.endsWith('/') ? base : base + '/';
            const publicUrl = item.slug ? `${normBase}case-study/${encodeURIComponent(item.slug)}` : '';
            const slugHtml = item.slug
                ? `<div class="text-xs text-gray-500 mt-1">/${item.slug}${!isDraft ? ` · <a href="${publicUrl}" target="_blank" class="text-blue-600 hover:underline">View</a>` : ''}</div>`
                : '';

            html += `<tr>
                <td class="px-2 py-2 whitespace-nowrap border border-gray-300">${start + idx + 1}</td>
                <td class="px-2 py-2 whitespace-nowrap border border-gray-300">
                    <div class="flex items-center">
                        <div class="text-sm font-medium text-gray-900">
                        <img src="${item.image ? item.image : App.getSiteurl() + 'uploads/default.png'}" class="w-20" />
                        </div>
                    </div>
                </td>
                <td class="px-2 py-2 text-gray-700 break-words max-w-x border border-gray-300 font-extralight">
                    <div class="font-medium text-gray-900">${item.title}</div>
                    <div>${statusBadge}</div>
                    ${slugHtml}
                </td>
                <td class="px-2 py-2 text-gray-700 break-words max-w-x border border-gray-300 font-extralight">`;
            if (item.highlights) {
                let highlights = item.highlights;
                highlights.forEach(points => {
                    html += `
                                <div class="flex p-0 m-0">
                                <div class="p-0 m-0">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true">  <circle cx="8" cy="8" r="3.5"/></svg>
                                </div>
                                <div> <p class="px-2 py-2 m-1 text-gray-700 break-words max-w-x border border-gray-300 font-extralight text-xs">${points.points}</p></div>
                                </div>`;
                });
            }
            html += `</td>
                <td class="px-2 py-2 text-gray-700 break-words max-w-x border border-gray-300 font-extralight text-xs">${item.shortnote}</td>
                <td class="px-2 py-2 whitespace-nowrap border border-gray-300">
                    <button class="btn btn-sm btn-primary edit-expertise" onclick="openModal('${item.careerId}')">Edit</button>
                    <button class="btn btn-sm btn-danger delete-expertise" type="button" onclick="deleteItem(this)" data-id="${item.careerId}" >Delete</button>
                </td>
            </tr>`;
        });
        html += `</tbody>
        </table></div>`;

        let totalPages = Math.ceil(response.result.length / rowsPerPage);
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
    $('#blogtable').html(html);
}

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
                        loadNews();
                    } else {
                        Swal.fire({ title: "Oops!", text: response.message, icon: "error" });
                    }
                }
            });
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

document.addEventListener('click', function (e) {
    if (e.target.classList.contains('delete-btn')) {
        const btn = e.target;
        const galleryId = btn.getAttribute('data-id');
        const parentDiv = btn.closest('.relative');
        if (confirm('are you sure . You want to delete this ?')) {
            fetch(App.getSiteurl() + 'admin/news/delete-gallery/' + galleryId, {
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
                });
        }
    }
});
