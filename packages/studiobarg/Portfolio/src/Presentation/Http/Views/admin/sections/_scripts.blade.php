{{-- Section Management Scripts --}}
@push('js')
<script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.0/Sortable.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {

    // ─── Multi-Modal Stacking Fix ─────────────────────────────────────────────
    if (typeof $ !== 'undefined') {
        $(document).on('show.bs.modal', '.modal', function () {
            var zIndex = 1040 + (10 * $('.modal:visible').length);
            $(this).css('z-index', zIndex);
            setTimeout(function() {
                $('.modal-backdrop').not('.modal-stack').css('z-index', zIndex - 1).addClass('modal-stack');
            }, 0);
        });

        $(document).on('hidden.bs.modal', '.modal', function () {
            if ($('.modal:visible').length) {
                $('body').addClass('modal-open');
            }
        });
    }

    // ─── Helper: set element value safely ────────────────────────────────────
    function setVal(id, value) {
        var el = document.getElementById(id);
        if (el) el.value = value || '';
    }

    // ─── Helper: open / close Bootstrap 4 modal ──────────────────────────────
    function openModal(modalId) {
        var el = document.getElementById(modalId);
        if (!el) { console.error('Modal not found: ' + modalId); return; }
        $(el).modal('show');
    }

    function closeModal(modalId) {
        var el = document.getElementById(modalId);
        if (el) $(el).modal('hide');
    }

    // ─── Media Selector Helpers ──────────────────────────────────────────────
    function setMediaSelectorSingle(instanceId, mediaId, previewUrl, mediaName) {
        var input       = document.getElementById(instanceId + '_input');
        var filledState = document.getElementById(instanceId + '_filled_state');
        var emptyState  = document.getElementById(instanceId + '_empty_state');
        var previewImg  = document.getElementById(instanceId + '_preview_img');
        var previewName = document.getElementById(instanceId + '_preview_name');
        var previewMeta = document.getElementById(instanceId + '_preview_meta');

        if (!input) return;

        if (mediaId || previewUrl) {
            input.value = mediaId || '';
            if (previewImg) previewImg.src = previewUrl || '';
            if (previewName) previewName.textContent = mediaName || (mediaId ? ('شناسه: ' + mediaId) : 'رسانه برگزیده');
            if (previewMeta) previewMeta.textContent = mediaId ? ('شناسه: ' + mediaId) : '';
            if (filledState) filledState.classList.remove('d-none');
            if (emptyState) emptyState.classList.add('d-none');
        } else {
            input.value = '';
            if (previewImg) previewImg.src = '';
            if (filledState) filledState.classList.add('d-none');
            if (emptyState) emptyState.classList.remove('d-none');
        }
    }

    function setMediaSelectorMultiple(instanceId, items, inputName) {
        var inputsContainer = document.getElementById(instanceId + '_inputs_container');
        var galleryGrid     = document.getElementById(instanceId + '_gallery_grid');
        var addTile         = document.getElementById(instanceId + '_add_tile');
        var countEl         = document.getElementById(instanceId + '_gallery_count');
        var clearBtn        = document.getElementById(instanceId + '_gallery_clear_btn');

        if (!inputsContainer || !galleryGrid) return;

        // Clear existing preview cards
        galleryGrid.querySelectorAll('.gallery-preview-card').forEach(function(c) { c.remove(); });
        inputsContainer.innerHTML = '';

        items = items || [];
        var count = items.length;

        items.forEach(function(item) {
            var mId  = typeof item === 'object' ? (item.id || '') : item;
            var url  = typeof item === 'object' ? (item.url || item.preview_url || '') : '';
            var name = typeof item === 'object' ? (item.file_name || item.name || 'تصویر') : 'تصویر';

            if (!mId && !url) return;

            if (mId) {
                var inp = document.createElement('input');
                inp.type = 'hidden';
                inp.name = (inputName || 'gallery_ids') + '[]';
                inp.value = mId;
                inp.setAttribute('data-media-id', mId);
                inputsContainer.appendChild(inp);
            }

            if (url) {
                var card = document.createElement('div');
                card.className = 'gallery-preview-card position-relative rounded overflow-hidden shadow-sm';
                card.id = instanceId + '_gal_card_' + mId;
                card.setAttribute('data-media-id', mId);
                card.setAttribute('data-url', url);
                card.setAttribute('data-name', name);
                card.style.cssText = 'width:105px;height:105px;border:1px solid #ced4da;background:#fff;flex-shrink:0;';
                card.innerHTML =
                    '<img src="' + url + '" alt="' + name + '" style="width:100%;height:100%;object-fit:cover;display:block;" onerror="this.onerror=null; this.src=\'/vendors/images/img2.jpg\';">' +
                    '<button type="button" class="btn btn-danger btn-xs position-absolute rounded-circle p-0" ' +
                    'style="top:4px;right:4px;width:22px;height:22px;line-height:20px;text-align:center;font-size:13px;opacity:.9;z-index:2;" ' +
                    'data-ms-action="remove" data-media-id="' + mId + '" title="حذف این تصویر">&times;</button>';

                if (addTile) {
                    galleryGrid.insertBefore(card, addTile);
                } else {
                    galleryGrid.appendChild(card);
                }
            }
        });

        if (countEl) {
            countEl.textContent = count > 0 ? (count + ' تصویر در گالری') : 'هیچ تصویری در گالری وجود ندارد.';
        }
        if (clearBtn) {
            if (count > 0) clearBtn.classList.remove('d-none');
            else clearBtn.classList.add('d-none');
        }
    }

    function resetMediaSelector(instanceId, isMultiple) {
        if (isMultiple) {
            setMediaSelectorMultiple(instanceId, []);
        } else {
            setMediaSelectorSingle(instanceId, '', '', '');
        }
    }

    // ─── Helper: show/hide type-specific fields ───────────────────────────────
    function showTypeFields(prefix, type) {
        var allContainers = [
            document.getElementById(prefix + '-section-type-fields-fa'),
            document.getElementById(prefix + '-section-type-fields-en'),
            document.getElementById(prefix + '-section-type-fields-shared'),
        ];

        allContainers.forEach(function (c) {
            if (!c) return;
            c.querySelectorAll('.section-type-field').forEach(function (f) {
                var visible = (f.dataset.type === type);
                f.style.display = visible ? 'block' : 'none';
                f.querySelectorAll('input, textarea, select').forEach(function (el) {
                    if (visible) {
                        if (el.dataset.fieldName) {
                            el.setAttribute('name', el.dataset.fieldName);
                            delete el.dataset.fieldName;
                        }
                    } else {
                        if (el.name) {
                            el.dataset.fieldName = el.name;
                            el.removeAttribute('name');
                        }
                    }
                });
            });
        });
    }

    // ─── Helper: show validation errors inside modal ──────────────────────────
    function showModalErrors(modalId, errors) {
        var modal = document.getElementById(modalId);
        if (!modal) return;

        var old = modal.querySelector('.section-ajax-errors');
        if (old) old.remove();

        if (!errors || Object.keys(errors).length === 0) return;

        var html = '<div class="alert alert-danger section-ajax-errors mt-2"><ul class="mb-0">';
        $.each(errors, function (field, messages) {
            $.each(messages, function (i, msg) {
                html += '<li>' + msg + '</li>';
            });
        });
        html += '</ul></div>';

        var body = modal.querySelector('.modal-body');
        if (body) $(body).prepend(html);
    }

    function clearModalErrors(modalId) {
        var modal = document.getElementById(modalId);
        if (modal) {
            var old = modal.querySelector('.section-ajax-errors');
            if (old) old.remove();
        }
    }

    // ─── Helper: AJAX form submit ─────────────────────────────────────────────
    function submitSectionForm(formId, modalId) {
        var form = document.getElementById(formId);
        if (!form) return;

        form.addEventListener('submit', function (e) {
            e.preventDefault();

            var prefix = formId === 'edit-section-form' ? 'edit' : 'add';

            var $btn = $(form).find('button[type="submit"]');
            var originalHtml = $btn.html();
            $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> در حال ارسال...');
            clearModalErrors(modalId);

            // Ensure active type fields have names while inactive type fields have names stripped
            var currentType = document.getElementById(prefix + '-section-type');
            var type = currentType ? currentType.value : '';
            showTypeFields(prefix, type);

            var formData = new FormData(form);

            var action = form.getAttribute('action');
            if (!action || action === '#') {
                showModalErrors(modalId, { error: ['آدرس فرم تنظیم نشده است. لطفاً صفحه را بارگذاری مجدد کنید.'] });
                $btn.prop('disabled', false).html(originalHtml);
                return;
            }

            $.ajax({
                url:         action,
                type:        'POST',
                data:        formData,
                processData: false,
                contentType: false,
                headers:     { 'X-Requested-With': 'XMLHttpRequest' },
                success: function () {
                    $btn.prop('disabled', false).html(originalHtml);
                    closeModal(modalId);
                    window.location.reload();
                },
                error: function (xhr) {
                    $btn.prop('disabled', false).html(originalHtml);
                    if (xhr.status === 422) {
                        var json = xhr.responseJSON;
                        showModalErrors(modalId, json && json.errors ? json.errors : {});
                    } else if (xhr.status === 419) {
                        showModalErrors(modalId, { csrf: ['خطای CSRF — لطفاً صفحه را بارگذاری مجدد کنید.'] });
                    } else {
                        var msg = (xhr.responseJSON && xhr.responseJSON.message)
                            ? xhr.responseJSON.message
                            : 'خطایی رخ داد. لطفاً دوباره امتحان کنید.';
                        showModalErrors(modalId, { error: [msg] });
                    }
                }
            });
        });
    }

    // Attach AJAX submit to both forms
    submitSectionForm('add-section-form',  'addSectionModal');
    submitSectionForm('edit-section-form', 'editSectionModal');

    // ─── Image Section Toggle & Live Preview Initializer ─────────────────────
    function initImageSectionEvents(prefix) {
        var sourceSelect  = document.getElementById(prefix + '-image-source-type');
        var urlSection    = document.getElementById(prefix + '-image-url-section');
        var uploadSection = document.getElementById(prefix + '-image-upload-section');
        var urlInput      = document.getElementById(prefix + '-image-file');
        var previewWrap   = document.getElementById(prefix + '-image-preview-wrapper');
        var previewImg    = document.getElementById(prefix + '-image-preview');

        function toggleMainImageSource() {
            if (!sourceSelect) return;
            if (sourceSelect.value === 'url') {
                if (urlSection) urlSection.style.display = 'block';
                if (uploadSection) uploadSection.style.display = 'none';
                if (urlInput && urlInput.value && previewImg && previewWrap) {
                    previewImg.src = urlInput.value;
                    previewWrap.style.display = 'block';
                }
            } else {
                if (urlSection) urlSection.style.display = 'none';
                if (uploadSection) uploadSection.style.display = 'block';
            }
        }

        if (sourceSelect) {
            sourceSelect.addEventListener('change', toggleMainImageSource);
        }

        if (urlInput) {
            urlInput.addEventListener('input', function() {
                if (sourceSelect && sourceSelect.value === 'url' && previewImg && previewWrap) {
                    if (this.value) {
                        previewImg.src = this.value;
                        previewWrap.style.display = 'block';
                    } else {
                        previewWrap.style.display = 'none';
                    }
                }
            });
        }

        var defaultShapes = {
            1: "{{ asset('front/assets/img/grow/grow-shape.png') }}",
            2: "{{ asset('front/assets/img/grow/frame-shape.png') }}",
            3: "{{ asset('front/assets/img/grow/user-shape.png') }}"
        };

        [1, 2, 3].forEach(function(num) {
            var defSrc       = defaultShapes[num];
            var subSelect    = document.getElementById(prefix + '-sub-img' + num + '-source-type');
            var subUpload    = document.getElementById(prefix + '-sub-img' + num + '-upload-wrap');
            var subUrlWrap   = document.getElementById(prefix + '-sub-img' + num + '-url-wrap');
            var subUrlInput  = document.getElementById(prefix + '-sub-img' + num + '-url-input');
            var subPreview   = document.getElementById(prefix + '-sub-img' + num + '-preview');

            if (subSelect) {
                subSelect.addEventListener('change', function() {
                    if (this.value === 'default') {
                        if (subUpload) subUpload.style.display = 'none';
                        if (subUrlWrap) subUrlWrap.style.display = 'none';
                        if (subPreview) subPreview.src = defSrc;
                        resetMediaSelector(prefix + '_sub_image_' + num + '_id', false);
                    } else if (this.value === 'upload') {
                        if (subUpload) subUpload.style.display = 'block';
                        if (subUrlWrap) subUrlWrap.style.display = 'none';
                    } else if (this.value === 'url') {
                        if (subUpload) subUpload.style.display = 'none';
                        if (subUrlWrap) subUrlWrap.style.display = 'block';
                        if (subUrlInput && subUrlInput.value && subPreview) {
                            subPreview.src = subUrlInput.value;
                        }
                    }
                });
            }

            if (subUrlInput) {
                subUrlInput.addEventListener('input', function() {
                    if (subSelect && subSelect.value === 'url') {
                        if (subPreview) subPreview.src = this.value || defSrc;
                    }
                });
            }
        });
    }

    initImageSectionEvents('add');
    initImageSectionEvents('edit');

    // ─── Type select change ───────────────────────────────────────────────────
    document.querySelectorAll('.section-type-select').forEach(function (select) {
        select.addEventListener('change', function () {
            showTypeFields(this.dataset.prefix, this.value);
        });
    });

    // ─── Drag-and-Drop Reorder ────────────────────────────────────────────────
    var sortableList = document.getElementById('sections-sortable-list');
    if (sortableList && typeof Sortable !== 'undefined') {
        Sortable.create(sortableList, {
            handle: '.section-drag-handle',
            animation: 150,
            ghostClass: 'section-item-ghost',
            onEnd: function () {
                var items     = document.querySelectorAll('#sections-sortable-list .section-item');
                var form      = document.getElementById('sections-reorder-form');
                var container = document.getElementById('reorder-inputs');
                if (!form || !container) return;
                container.innerHTML = '';
                items.forEach(function (item) {
                    var input   = document.createElement('input');
                    input.type  = 'hidden';
                    input.name  = 'ordered_ids[]';
                    input.value = item.dataset.id;
                    container.appendChild(input);
                });
                form.submit();
            }
        });
    }

    // ─── Image Fields Population & Helper ────────────────────────────────────
    function populateImageFields(prefix, metadata, imageUrl, imageId) {
        var sourceType = (metadata && metadata.image_source_type) ? metadata.image_source_type : 'upload';
        if (!metadata || !metadata.image_source_type) {
            sourceType = (imageUrl && imageUrl.indexOf('http') === 0 && imageUrl.indexOf(window.location.origin) === -1) ? 'url' : 'upload';
        }

        var sourceSelect = document.getElementById(prefix + '-image-source-type');
        if (sourceSelect) {
            sourceSelect.value = sourceType;
            sourceSelect.dispatchEvent(new Event('change'));
        }

        var urlInput = document.getElementById(prefix + '-image-file');
        if (urlInput) {
            urlInput.value = (sourceType === 'url') ? (imageUrl || '') : '';
        }

        // Populate Media Selector for main image
        setMediaSelectorSingle(prefix + '_section_image_id', imageId || '', imageUrl || '', 'تصویر اصلی');

        var previewWrap = document.getElementById(prefix + '-image-preview-wrapper');
        var previewImg  = document.getElementById(prefix + '-image-preview');

        if (imageUrl && sourceType === 'url') {
            if (previewImg) previewImg.src = imageUrl;
            if (previewWrap) previewWrap.style.display = 'block';
        } else {
            if (previewWrap) previewWrap.style.display = 'none';
        }

        // Sub images 1, 2, 3 (Floating shapes)
        var defaultShapes = {
            1: "{{ asset('front/assets/img/grow/grow-shape.png') }}",
            2: "{{ asset('front/assets/img/grow/frame-shape.png') }}",
            3: "{{ asset('front/assets/img/grow/user-shape.png') }}"
        };

        [1, 2, 3].forEach(function(num) {
            var subKey = 'sub_image_' + num;
            var subSrcType = (metadata && metadata[subKey + '_source_type']) ? metadata[subKey + '_source_type'] : null;
            var subVal = (metadata && metadata[subKey]) ? metadata[subKey] : '';
            var subId = (metadata && metadata[subKey + '_id']) ? metadata[subKey + '_id'] : '';
            var defShape = defaultShapes[num];

            if (!subSrcType) {
                if (!subVal || subVal === defShape) {
                    subSrcType = 'default';
                } else if (subVal.indexOf('modules/portfolio') !== -1 || subVal.indexOf('storage/portfolios') !== -1) {
                    subSrcType = 'upload';
                } else {
                    subSrcType = 'url';
                }
            }

            var subSelect = document.getElementById(prefix + '-sub-img' + num + '-source-type');
            if (subSelect) {
                subSelect.value = subSrcType;
                subSelect.dispatchEvent(new Event('change'));
            }

            setMediaSelectorSingle(prefix + '_sub_image_' + num + '_id', subId, subVal, 'تصویر شناور ' + num);

            var subUrlInput = document.getElementById(prefix + '-sub-img' + num + '-url-input');
            if (subUrlInput && subSrcType === 'url') subUrlInput.value = subVal;

            var subPreview = document.getElementById(prefix + '-sub-img' + num + '-preview');
            if (subPreview) {
                subPreview.src = (subSrcType === 'default' || !subVal) ? defShape : subVal;
            }
        });

        // Numeric stats values
        var stats = (metadata && metadata.stats) ? metadata.stats : [];
        var stat0 = stats[0] || {};
        var stat1 = stats[1] || {};

        setVal(prefix + '-image-stat0-val', stat0.value != null ? stat0.value : '85');
        setVal(prefix + '-image-stat1-val', stat1.value != null ? stat1.value : '15');

        // Badges & Stat texts per locale
        var badge = (metadata && metadata.badge) ? metadata.badge : {};
        setVal(prefix + '-image-badge', (badge && badge.fa) ? badge.fa : (typeof badge === 'string' ? badge : ''));
        setVal(prefix + '_en-image-badge', (badge && badge.en) ? badge.en : '');

        var stat0Title = stat0.title || {};
        var stat0Desc  = stat0.description || {};
        var stat1Title = stat1.title || {};
        var stat1Desc  = stat1.description || {};

        setVal(prefix + '-image-stat0-title', (stat0Title && stat0Title.fa) ? stat0Title.fa : (typeof stat0Title === 'string' ? stat0Title : ''));
        setVal(prefix + '_en-image-stat0-title', (stat0Title && stat0Title.en) ? stat0Title.en : '');
        setVal(prefix + '-image-stat0-desc', (stat0Desc && stat0Desc.fa) ? stat0Desc.fa : (typeof stat0Desc === 'string' ? stat0Desc : ''));
        setVal(prefix + '_en-image-stat0-desc', (stat0Desc && stat0Desc.en) ? stat0Desc.en : '');

        setVal(prefix + '-image-stat1-title', (stat1Title && stat1Title.fa) ? stat1Title.fa : (typeof stat1Title === 'string' ? stat1Title : ''));
        setVal(prefix + '_en-image-stat1-title', (stat1Title && stat1Title.en) ? stat1Title.en : '');
        setVal(prefix + '-image-stat1-desc', (stat1Desc && stat1Desc.fa) ? stat1Desc.fa : (typeof stat1Desc === 'string' ? stat1Desc : ''));
        setVal(prefix + '_en-image-stat1-desc', (stat1Desc && stat1Desc.en) ? stat1Desc.en : '');
    }

    function resetImageFields(prefix) {
        var sourceSelect = document.getElementById(prefix + '-image-source-type');
        if (sourceSelect) {
            sourceSelect.value = 'upload';
            sourceSelect.dispatchEvent(new Event('change'));
        }
        var urlInput = document.getElementById(prefix + '-image-file');
        if (urlInput) urlInput.value = '';

        resetMediaSelector(prefix + '_section_image_id', false);

        var previewWrap = document.getElementById(prefix + '-image-preview-wrapper');
        if (previewWrap) previewWrap.style.display = 'none';
        var previewImg = document.getElementById(prefix + '-image-preview');
        if (previewImg) previewImg.src = '';

        var defaultShapes = {
            1: "{{ asset('front/assets/img/grow/grow-shape.png') }}",
            2: "{{ asset('front/assets/img/grow/frame-shape.png') }}",
            3: "{{ asset('front/assets/img/grow/user-shape.png') }}"
        };

        [1, 2, 3].forEach(function(num) {
            var subSelect = document.getElementById(prefix + '-sub-img' + num + '-source-type');
            if (subSelect) {
                subSelect.value = 'default';
                subSelect.dispatchEvent(new Event('change'));
            }
            resetMediaSelector(prefix + '_sub_image_' + num + '_id', false);
            var subUrlInput = document.getElementById(prefix + '-sub-img' + num + '-url-input');
            if (subUrlInput) subUrlInput.value = '';
            var subPreview = document.getElementById(prefix + '-sub-img' + num + '-preview');
            if (subPreview) subPreview.src = defaultShapes[num];
        });

        setVal(prefix + '-image-stat0-val', '85');
        setVal(prefix + '-image-stat1-val', '15');
        setVal(prefix + '-image-badge', '');
        setVal(prefix + '_en-image-badge', '');
        setVal(prefix + '-image-stat0-title', '');
        setVal(prefix + '_en-image-stat0-title', '');
        setVal(prefix + '-image-stat0-desc', '');
        setVal(prefix + '_en-image-stat0-desc', '');
        setVal(prefix + '-image-stat1-title', '');
        setVal(prefix + '_en-image-stat1-title', '');
        setVal(prefix + '-image-stat1-desc', '');
        setVal(prefix + '_en-image-stat1-desc', '');
    }

    // ─── Edit Section Button ──────────────────────────────────────────────────
    document.querySelectorAll('.section-edit-btn').forEach(function (btn) {
        btn.addEventListener('click', function (e) {
            e.preventDefault();

            var sectionId = this.getAttribute('data-section-id') || '';
            var section = (window.portfolioSectionsData && window.portfolioSectionsData[sectionId])
                ? window.portfolioSectionsData[sectionId]
                : null;

            var type = section ? section.type : (this.getAttribute('data-section-type') || '');
            var image = section ? section.image : (this.getAttribute('data-section-image') || '');
            var imageId = section ? (section.image_id || null) : null;
            var videoUrl = section ? section.video_url : (this.getAttribute('data-section-video-url') || '');
            var status = section ? section.status : (this.getAttribute('data-section-status') || '1');
            var metadata = section ? (section.metadata || {}) : {};
            var translations = section ? (section.translations || {}) : {};

            if (!section) {
                try { metadata = JSON.parse(this.getAttribute('data-section-metadata') || '{}'); } catch(err) { console.warn('metadata parse error', err); }
                try { translations = JSON.parse(this.getAttribute('data-section-translations') || '{}'); } catch(err) { console.warn('translations parse error', err); }
            }

            // 1. Reset edit form state first
            _resetEditForm();

            // Always switch back to Persian tab on open
            if (typeof $ !== 'undefined') {
                $('#edit-lang-tabs a[href="#edit-lang-fa"]').tab('show');
            }

            // 2. Set form action
            var form = document.getElementById('edit-section-form');
            if (!form) { console.error('edit-section-form not found'); return; }
            var urlPattern = form.getAttribute('data-url-pattern') || '';
            if (urlPattern && sectionId) {
                form.setAttribute('action', urlPattern.replace('__SECTION__', sectionId));
            }

            // 3. Type & status
            setVal('edit-section-type',   type);
            setVal('edit-section-status', status);

            // 4. Show type-specific fields
            showTypeFields('edit', type);

            // 5. Fill translations
            ['fa', 'en'].forEach(function (lng) {
                var t      = (translations && translations[lng]) ? translations[lng] : {};
                var lngPfx = (lng === 'fa') ? 'edit' : 'edit_en';

                setVal('edit-title-' + lng,              t.title       || '');
                setVal(lngPfx + '-text-content',         t.content     || '');
                setVal(lngPfx + '-text-description',     t.description || '');
                setVal(lngPfx + '-quote-content',        t.content     || '');
                setVal(lngPfx + '-quote-description',    t.description || '');
                setVal(lngPfx + '-features-description', t.description || '');
                setVal(lngPfx + '-image-description',    t.description || '');
                setVal(lngPfx + '-video-description',    t.description || '');
                setVal(lngPfx + '-gallery-description',  t.description || '');
            });

            // 6. Shared image fields
            populateImageFields('edit', metadata, image, imageId);

            // 7. Video-specific fields
            if (type === 'video') {
                populateVideoFields('edit', metadata, videoUrl);
            }

            // 8. Dynamic lists
            if (type === 'gallery')  populateGalleryItems('edit', metadata, section ? section.gallery_previews : null);
            if (type === 'features') populateFeatureItems('edit', metadata);

            // 9. Open modal
            openModal('editSectionModal');
        });
    });

    // ─── Video Fields Population ──────────────────────────────────────────────
    function populateVideoFields(prefix, metadata, videoUrl) {
        var sourceType = 'url';
        if (metadata && metadata.source_type) {
            sourceType = metadata.source_type;
        }

        var sourceSelect = document.getElementById(prefix + '-video-source-type');
        if (sourceSelect) {
            sourceSelect.value = sourceType;
            sourceSelect.dispatchEvent(new Event('change'));
        }

        if (videoUrl) {
            setVal(prefix + '-video-url', videoUrl);
            setVal(prefix + '-video-file-url', videoUrl);
        }

        // Thumbnail via Media Selector
        var thumbId = (metadata && metadata.thumbnail_id) ? metadata.thumbnail_id : '';
        var thumbUrl = (metadata && metadata.thumbnail_url) ? metadata.thumbnail_url : '';
        setMediaSelectorSingle(prefix + '_video_thumbnail_id', thumbId, thumbUrl, 'تصویر شاخص');

        // Set video settings
        var settings = (metadata && metadata.settings) ? metadata.settings : {};
        var autoplayCheckbox = document.getElementById(prefix + '-video-autoplay');
        if (autoplayCheckbox) autoplayCheckbox.checked = !!settings.autoplay;
        var controlsCheckbox = document.getElementById(prefix + '-video-controls');
        if (controlsCheckbox) controlsCheckbox.checked = settings.controls !== false;
        var loopCheckbox = document.getElementById(prefix + '-video-loop');
        if (loopCheckbox) loopCheckbox.checked = !!settings.loop;
        var mutedCheckbox = document.getElementById(prefix + '-video-muted');
        if (mutedCheckbox) mutedCheckbox.checked = !!settings.muted;
    }

    // ─── Gallery Dynamic Items via Media Selector ─────────────────────────────
    function populateGalleryItems(prefix, metadata, galleryPreviews) {
        var items = (galleryPreviews && Array.isArray(galleryPreviews) && galleryPreviews.length)
            ? galleryPreviews
            : [];

        if (!items.length && metadata && metadata.images) {
            items = Array.isArray(metadata.images) ? metadata.images : Object.values(metadata.images);
        }

        setMediaSelectorMultiple(prefix + '_section_gallery_ids', items, 'gallery_ids');
    }

    // ─── Features Dynamic Items (Bilingual) ───────────────────────────────────
    document.addEventListener('click', function (e) {
        var addBtn = e.target.closest('.features-add-item-btn');
        if (addBtn) {
            var prefix = addBtn.dataset.prefix;
            var locale = addBtn.dataset.locale || 'fa';
            var container = document.getElementById(prefix + '-features-items');
            if (!container) return;
            var count = container.querySelectorAll('.feature-item').length;
            addFeatureItem(prefix, locale, count, { icon: 'far fa-check' });
        }
    });

    document.addEventListener('click', function (e) {
        if (e.target.closest('.features-remove-item-btn')) {
            var item      = e.target.closest('.feature-item');
            var container = item.closest('.features-items-container');
            var locale    = container ? (container.dataset.locale || 'fa') : 'fa';
            item.remove();
            if (container) reindexFeatureInputs(container, locale);
        }
    });

    function addFeatureItem(prefix, locale, index, data) {
        var tpl = document.getElementById(prefix + '-feature-item-template');
        if (!tpl) return;
        var clone = tpl.content.cloneNode(true);
        var el    = clone.querySelector('.feature-item');
        el.innerHTML = el.innerHTML.replace(/__INDEX__/g, index);
        if (data.title != null) {
            var t = el.querySelector('[name*="[title]"]');
            if (t) t.value = data.title;
        }
        if (data.icon != null) {
            var i = el.querySelector('[name*="[icon]"]');
            if (i) i.value = data.icon;
        }
        var container = document.getElementById(prefix + '-features-items');
        if (container) container.appendChild(el);
    }

    function populateFeatureItems(prefix, metadata) {
        var rawFeatures = (metadata && metadata.features) ? metadata.features : {};

        ['fa', 'en'].forEach(function(locale) {
            var subPrefix = (locale === 'fa') ? prefix : (prefix + '_en');
            var container = document.getElementById(subPrefix + '-features-items');
            if (!container) return;
            container.innerHTML = '';

            var items = [];
            if (rawFeatures[locale] && Array.isArray(rawFeatures[locale])) {
                items = rawFeatures[locale];
            } else if (rawFeatures[locale] && typeof rawFeatures[locale] === 'object') {
                items = Object.values(rawFeatures[locale]);
            } else if (locale === 'fa' && Array.isArray(rawFeatures)) {
                items = rawFeatures;
            }

            items.forEach(function (f, i) {
                addFeatureItem(subPrefix, locale, i, f);
            });
        });
    }

    function reindexFeatureInputs(container, locale) {
        container.querySelectorAll('.feature-item').forEach(function (item, index) {
            item.querySelectorAll('input').forEach(function (input) {
                if (input.name) {
                    input.name = input.name.replace(
                        /\[features\]\[(?:fa|en)\]\[\d+\]/,
                        '[features][' + locale + '][' + index + ']'
                    );
                }
            });
        });
    }

    // ─── Reset Add Modal on open ──────────────────────────────────────────────
    var addModalEl = document.getElementById('addSectionModal');
    if (addModalEl && typeof $ !== 'undefined') {
        $(addModalEl).on('show.bs.modal', function () {
            var f = document.getElementById('add-section-form');
            if (f) {
                f.querySelectorAll('[data-field-name]').forEach(function (el) {
                    el.setAttribute('name', el.dataset.fieldName);
                    delete el.dataset.fieldName;
                });
                f.reset();
            }
            showTypeFields('add', '');
            
            var fiFa = document.getElementById('add-features-items'); if (fiFa) fiFa.innerHTML = '';
            var fiEn = document.getElementById('add_en-features-items'); if (fiEn) fiEn.innerHTML = '';
            
            resetImageFields('add');
            resetMediaSelector('add_section_gallery_ids', true);
            resetVideoFields('add');
            
            clearModalErrors('addSectionModal');
        });
    }

    // ─── Reset Video Fields Helper ────────────────────────────────────────────
    function resetVideoFields(prefix) {
        var sourceSelect = document.getElementById(prefix + '-video-source-type');
        if (sourceSelect) {
            sourceSelect.value = 'url';
            sourceSelect.dispatchEvent(new Event('change'));
        }
        setVal(prefix + '-video-url', '');
        setVal(prefix + '-video-file-url', '');
        resetMediaSelector(prefix + '_video_thumbnail_id', false);
        
        var autoplayCheckbox = document.getElementById(prefix + '-video-autoplay');
        if (autoplayCheckbox) autoplayCheckbox.checked = false;
        var controlsCheckbox = document.getElementById(prefix + '-video-controls');
        if (controlsCheckbox) controlsCheckbox.checked = true;
        var loopCheckbox = document.getElementById(prefix + '-video-loop');
        if (loopCheckbox) loopCheckbox.checked = false;
        var mutedCheckbox = document.getElementById(prefix + '-video-muted');
        if (mutedCheckbox) mutedCheckbox.checked = false;
    }

    // ─── Reset Edit Modal (internal helper, called before opening) ────────────
    function _resetEditForm() {
        var f = document.getElementById('edit-section-form');
        if (f) {
            f.reset();
        }
        var fiFa = document.getElementById('edit-features-items'); if (fiFa) fiFa.innerHTML = '';
        var fiEn = document.getElementById('edit_en-features-items'); if (fiEn) fiEn.innerHTML = '';
        
        resetImageFields('edit');
        resetMediaSelector('edit_section_gallery_ids', true);
        resetVideoFields('edit');
        
        clearModalErrors('editSectionModal');
    }

    // ─── Also reset edit form when modal closes ───────────────────────────────
    var editModalEl = document.getElementById('editSectionModal');
    if (editModalEl && typeof $ !== 'undefined') {
        $(editModalEl).on('hide.bs.modal', function () {
            _resetEditForm();
            var f = document.getElementById('edit-section-form');
            if (f) f.setAttribute('action', '#');
        });
    }

});
</script>
@endpush
