<!-- Blog Modal -->
<div id="newsModal" class="hidden fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 p-4 wrapModal">
  <div class="bg-white rounded-lg shadow-xl w-full max-w-4xl max-h-[95vh] min-h-[80vh] overflow-y-auto">
    <div class="flex items-center justify-between p-6 border-b border-gray-200">
      <h2 class="text-2xl font-bold text-gray-900 head"></h2>
      <button type="button" data-close="newsModal" class="p-2 text-gray-400 hover:text-gray-600 rounded-lg hover:bg-gray-100 transition-colors">
        ✕
      </button>
    </div>
    <div class="p-6">
         <!-- Progress steps -->
    <div class="flex justify-center mb-6">
      <div class="flex items-center">
        <div id="step1circle" class="w-8 h-8 rounded-full bg-blue-600 text-white flex justify-center items-center">1</div>
        <div class="w-10 h-[2px] bg-blue-600"></div>
        <div id="step2circle" class="w-8 h-8 rounded-full bg-gray-300 text-gray-700 flex justify-center items-center">2</div>
        <div class="w-10 h-[2px] bg-gray-300"></div>
        <div id="step3circle" class="w-8 h-8 rounded-full bg-gray-300 text-gray-700 flex justify-center items-center">3</div>
      </div>
    </div>

        <form class="p-6 space-y-6" id="newsForm" enctype="multipart/form-data" method="post">
             <?= csrf_field() ?>
              <input type="hidden" name="itmId" id="edit_id" />
               <div id="step1" class="step">
                    <div class="grid grid-cols-1 md:grid-cols-1 gap-6">
                        <div>
                        <div class="form-group">
                            <label class="block text-gray-700 font-semibold mb-2">Upload Image</label>
                            <input type="hidden" name="selected_image" id="selected_image">
                                    <button type="button" id="openUploader" data-folder="news" class="bg-gray-100 border px-4 py-2 rounded hover:bg-gray-200 w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent block w-full text-sm text-gray-700 border border-gray-300 rounded-lg cursor-pointer bg-gray-50 focus:outline-none">
                                        Choose Image
                                    </button>
                                    <div id="selectedPreview" class="mt-3 hidden">
                                        <img src="" id="previewImg" class="w-full max-h-60 object-contain border rounded">
                                    </div>
                                    <input type="file" name="file" id="imageInput" class="hidden" accept="image/*">
                            </div>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">News Title *</label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-3 mt-2 items-center pointer-events-none"><i class="bi bi-briefcase text-xl text-gray-400"></i></div>
                                <input type="text" name="title" id="title" class="pl-10 pr-3 py-2 w-full border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500" placeholder="Enter Your News Title">
                                <div class="invalid-feedback" id="title_error"></div>
                            </div>
                        </div>
                          <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Type *</label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-3 mt-2 items-center pointer-events-none"><i class="bi bi-briefcase text-xl text-gray-400"></i></div>
                                <input type="text" name="type" id="type" class="pl-10 pr-3 py-2 w-full border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500" placeholder="News Type [Award]">
                                <div class="invalid-feedback" id="type_error"></div>
                            </div>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Short Note *</label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-3 mt-2 items-center pointer-events-none"><i class="bi bi-pen text-xl text-gray-400"></i></div>
                                <textarea name="note" rows="3" id="note" class="pl-10 pr-3 py-2 w-full border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500" placeholder="Enter Your Job Short Note...."></textarea>
                                <div class="invalid-feedback" id="note_error"></div>
                            </div>
                        </div>

                        <div>
                            <div class="form-group">
                                <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                                    <label for="description" class="block text-sm font-medium text-gray-700 mb-0">
                                        Description &amp; Rich Content Blocks
                                    </label>
                                    <span class="text-xs text-gray-500">Combine text sections and images in any order • Drag handle or arrows to reorder</span>
                                </div>

                                <!-- Legacy / serialized inputs -->
                                <textarea id="description" rows="3" name="description" class="hidden"></textarea>
                                <input type="hidden" name="content_blocks" id="content_blocks_input" value="[]">
                                <input type="file" id="blockMultiImageInput" class="hidden" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" multiple>
                                <input type="file" id="blockReplaceImageInput" class="hidden" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">

                                <!-- Block Content Editor Shell -->
                                <div id="blogContentBuilder" class="border border-gray-300 rounded-lg bg-gray-50 overflow-hidden">
                                    <!-- Top Editor Toolbar -->
                                    <div class="flex flex-wrap items-center justify-between gap-2 p-3 bg-white border-b border-gray-200">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <button type="button" id="addTextBlockBtn" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-medium bg-blue-600 text-white rounded-md hover:bg-blue-700 transition-colors">
                                                <i class="bi bi-text-paragraph"></i> + Add Text Section
                                            </button>
                                            <button type="button" id="addImageBlockBtn" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-medium bg-emerald-600 text-white rounded-md hover:bg-emerald-700 transition-colors">
                                                <i class="bi bi-images"></i> + Upload Image(s)
                                            </button>
                                        </div>
                                        <span class="text-xs text-gray-500">JPG, JPEG, PNG, WEBP (Max 5MB each)</span>
                                    </div>

                                    <!-- Ordered Blocks Container -->
                                    <div id="contentBlocksList" class="p-3 space-y-3"></div>

                                    <!-- Drag-and-Drop Image Upload Zone -->
                                    <div class="px-3 pb-3">
                                        <div id="blockImageDropzone" class="border-2 border-dashed border-gray-300 rounded-lg p-4 text-center bg-white hover:border-blue-400 hover:bg-blue-50/40 transition-colors cursor-pointer">
                                            <div class="flex flex-col items-center justify-center gap-1 text-gray-600">
                                                <i class="bi bi-cloud-arrow-up text-2xl text-blue-600"></i>
                                                <p class="text-sm font-medium mb-0">Drag &amp; drop multiple images here, or <span class="text-blue-600 underline">browse from device</span></p>
                                                <p class="text-xs text-gray-400 mb-0">Supports JPG, JPEG, PNG, WEBP • Images will be added as reorderable blocks</p>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Bottom Quick Add Bar -->
                                    <div class="flex flex-wrap items-center justify-between gap-2 px-3 py-2 bg-white border-t border-gray-200 text-xs">
                                        <span class="text-gray-500" id="blocksCountBadge">0 blocks</span>
                                        <div class="flex items-center gap-2">
                                            <button type="button" id="addTextBlockBottomBtn" class="px-2.5 py-1 border border-blue-600 text-blue-600 rounded hover:bg-blue-50 font-medium">
                                                + Text Below
                                            </button>
                                            <button type="button" id="addImageBlockBottomBtn" class="px-2.5 py-1 border border-emerald-600 text-emerald-700 rounded hover:bg-emerald-50 font-medium">
                                                + Image(s) Below
                                            </button>
                                        </div>
                                    </div>
                                </div>
                                <div class="invalid-feedback" id="description_error"></div>
                            </div>
                        </div>

                        <!-- SEO Details & Publishing Section -->
                        <div id="blogSeoSection" class="border border-gray-200 rounded-lg bg-gray-50 p-4 space-y-4">
                            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-200 pb-3">
                                <div>
                                    <h3 class="text-base font-semibold text-gray-800 mb-0">SEO Details &amp; Publishing</h3>
                                    <p class="text-xs text-gray-500 mb-0">Configure search engine metadata, URL slug, disclaimer, and publishing visibility.</p>
                                </div>
                                <div class="flex items-center gap-2">
                                    <label for="publish_status" class="text-xs font-semibold text-gray-700 mb-0">Status:</label>
                                    <select name="publish_status" id="publish_status" class="px-3 py-1.5 text-sm border border-gray-300 rounded-lg bg-white focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                                        <option value="published">Published</option>
                                        <option value="draft">Draft</option>
                                    </select>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <div class="flex items-center justify-between mb-1">
                                        <label for="page_title" class="block text-sm font-medium text-gray-700 mb-0">SEO Page Title</label>
                                        <span id="pageTitleCount" class="text-xs text-gray-400">0 / 70</span>
                                    </div>
                                    <input type="text" name="page_title" id="page_title" maxlength="255" class="px-3 py-2 w-full border border-gray-300 rounded-lg bg-white focus:ring-2 focus:ring-blue-500 focus:border-blue-500" placeholder="Custom HTML &lt;title&gt; (defaults to blog title)">
                                    <div class="invalid-feedback" id="page_title_error"></div>
                                </div>

                                <div>
                                    <div class="flex items-center justify-between mb-1">
                                        <label for="slug" class="block text-sm font-medium text-gray-700 mb-0">URL Slug *</label>
                                        <button type="button" id="regenerateSlugBtn" class="text-xs text-blue-600 hover:underline">Auto-generate from title</button>
                                    </div>
                                    <input type="text" name="slug" id="slug" maxlength="255" data-manual="false" class="px-3 py-2 w-full border border-gray-300 rounded-lg bg-white focus:ring-2 focus:ring-blue-500 focus:border-blue-500" placeholder="auto-generated-url-slug">
                                    <p class="text-xs text-gray-500 mt-1 mb-0 truncate">Public URL: <span id="slugPreviewUrl" class="text-blue-600 font-medium"><?= base_url('case-study/') ?></span></p>
                                    <div class="invalid-feedback" id="slug_error"></div>
                                </div>
                            </div>

                            <div>
                                <label for="meta_keywords" class="block text-sm font-medium text-gray-700 mb-1">Meta Keywords</label>
                                <input type="text" name="meta_keywords" id="meta_keywords" class="px-3 py-2 w-full border border-gray-300 rounded-lg bg-white focus:ring-2 focus:ring-blue-500 focus:border-blue-500" placeholder="e.g. knee arthroscopy, sports injury, joint preservation">
                                <div class="invalid-feedback" id="meta_keywords_error"></div>
                            </div>

                            <div>
                                <div class="flex items-center justify-between mb-1">
                                    <label for="meta_description" class="block text-sm font-medium text-gray-700 mb-0">Meta Description</label>
                                    <span id="metaDescCount" class="text-xs text-gray-400">0 / 160</span>
                                </div>
                                <textarea name="meta_description" id="meta_description" rows="2" maxlength="500" class="px-3 py-2 w-full border border-gray-300 rounded-lg bg-white focus:ring-2 focus:ring-blue-500 focus:border-blue-500" placeholder="Concise summary for search engines (recommended 120–160 characters)..."></textarea>
                                <div class="invalid-feedback" id="meta_description_error"></div>
                            </div>

                            <div>
                                <label for="disclaimer" class="block text-sm font-medium text-gray-700 mb-1">Disclaimer</label>
                                <textarea name="disclaimer" id="disclaimer" rows="2" class="px-3 py-2 w-full border border-gray-300 rounded-lg bg-white focus:ring-2 focus:ring-blue-500 focus:border-blue-500" placeholder="Enter medical/editorial disclaimer text to display on this blog post..."></textarea>
                                <div class="invalid-feedback" id="disclaimer_error"></div>
                            </div>

                            <!-- Advanced SEO Options -->
                            <details id="advancedSeoDetails" class="bg-white border border-gray-200 rounded-lg p-3">
                                <summary class="text-sm font-medium text-gray-700 cursor-pointer select-none">
                                    Advanced SEO (Open Graph, Canonical URL, Meta Robots)
                                </summary>
                                <div class="mt-3 space-y-3 pt-3 border-t border-gray-100">
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                        <div>
                                            <label for="og_title" class="block text-xs font-medium text-gray-700 mb-1">Open Graph Title</label>
                                            <input type="text" name="og_title" id="og_title" maxlength="255" class="px-3 py-2 w-full text-sm border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500" placeholder="Defaults to SEO Page Title or Blog Title">
                                            <div class="invalid-feedback" id="og_title_error"></div>
                                        </div>
                                        <div>
                                            <label for="canonical_url" class="block text-xs font-medium text-gray-700 mb-1">Canonical URL</label>
                                            <input type="url" name="canonical_url" id="canonical_url" maxlength="500" class="px-3 py-2 w-full text-sm border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500" placeholder="Leave blank to auto-generate from slug">
                                            <div class="invalid-feedback" id="canonical_url_error"></div>
                                        </div>
                                    </div>

                                    <div>
                                        <label for="og_description" class="block text-xs font-medium text-gray-700 mb-1">Open Graph Description</label>
                                        <textarea name="og_description" id="og_description" rows="2" maxlength="500" class="px-3 py-2 w-full text-sm border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500" placeholder="Defaults to Meta Description or Short Note"></textarea>
                                        <div class="invalid-feedback" id="og_description_error"></div>
                                    </div>

                                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                        <div>
                                            <label for="og_image" class="block text-xs font-medium text-gray-700 mb-1">Open Graph Image URL</label>
                                            <input type="text" name="og_image" id="og_image" maxlength="500" class="px-3 py-2 w-full text-sm border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500" placeholder="Defaults to Featured Image">
                                            <div class="invalid-feedback" id="og_image_error"></div>
                                        </div>
                                        <div>
                                            <label for="robots_index" class="block text-xs font-medium text-gray-700 mb-1">Search Indexing</label>
                                            <select name="robots_index" id="robots_index" class="px-3 py-2 w-full text-sm border border-gray-300 rounded-lg bg-white focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                                                <option value="index">Index (Allow search engines)</option>
                                                <option value="noindex">No Index (Hide from search engines)</option>
                                            </select>
                                        </div>
                                        <div>
                                            <label for="robots_follow" class="block text-xs font-medium text-gray-700 mb-1">Link Following</label>
                                            <select name="robots_follow" id="robots_follow" class="px-3 py-2 w-full text-sm border border-gray-300 rounded-lg bg-white focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                                                <option value="follow">Follow (Follow links)</option>
                                                <option value="nofollow">No Follow (Do not follow links)</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                            </details>
                        </div>
                    </div>
                    <div class="flex justify-end mt-4">
                        <button type="button" class="bg-blue-600 text-white px-4 py-2 rounded" onclick="nextStep(2)">Next</button>
                    </div>
                </div> <!-- close set 1 -->
             <!-- Step 2 -->
                <div id="step2" class="step hidden">
                    <div class="grid grid-cols-1 md:grid-cols-1 gap-6">
                        <div id="productWrapper">
                              <div class="border border-gray-200 rounded-lg p-4 new-row mt-2">
                                <div>
                                    <label class="block mb-2 text-sm font-semibold">Meta Descriptions for Seo</label>
                                    <div id="points">
                                        <input type="text" name="points[]" class="w-full border p-2 rounded mb-2" placeholder="Highlight point 1">
                                        <div class="invalid-feedback" id="points_error"></div>
                                    </div>
                                    <button type="button" onclick="addPoint()" class="text-blue-600 text-sm mb-4">+ Add Point</button>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="flex justify-between mt-3">
                        <button type="button" class="border px-4 py-2 rounded" onclick="prevStep(1)">Previous</button>
                        <button type="button" class="bg-blue-600 text-white px-4 py-2 rounded" onclick="nextStep(3)">Next</button>
                    </div>
                </div>
                <div id="step3" class="step hidden">
                    <div class="grid grid-cols-1 md:grid-cols-1 gap-6">
                     <div>
                        <div class="form-group">
                            <label class="block text-gray-700 font-semibold mb-2">Upload Gallery</label>
                            <input type="hidden" name="selected_images[]" id="selected_images">
                            <button type="button" id="openultiUploader" data-folder="news" class="bg-gray-100 border px-4 py-2 rounded hover:bg-gray-200 w-full">
                                Choose Images
                            </button>
                            <div id="selectedMultiPreview" class="mt-3 grid grid-cols-7 gap-2"></div>
                            <input type="file" name="media[]" id="mediaImageInput" class="hidden" accept="image/jpeg, image/jpg,image/png,image/webp" multiple>

                            </div>
                        </div>
                        </div>

                        <div class="flex flex-wrap justify-end space-x-3 pt-6 gap-2 border-t border-gray-200">
                            <button type="button" class="border px-4 py-2 rounded" onclick="prevStep(2)">Previous</button>
                            <button type="button" data-close="newsModal" class="px-5 py-2 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition-colors !rounded-md">Cancel</button>
                            <button type="button" id="saveDraftBtn" class="px-5 py-2 bg-gray-600 text-white rounded-lg hover:bg-gray-700 transition-colors !rounded-md">Save as Draft</button>
                            <button type="submit" id="submitBtn" class="px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors !rounded-md">Save &amp; Publish</button>
                        </div>
                    </div>
                </div>
        </form>
    </div>
  </div>
</div>
