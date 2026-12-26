@extends(config('media.admin_layout', 'Media::layouts.admin'))

@section('title', 'گالری رسانه')

@section('breadcrumb')
    <div class="page-header">
        <div class="row">
            <div class="col-md-6 col-sm-12">
                <nav aria-label="breadcrumb" role="navigation">
                    <ol class="breadcrumb">
                        @if(config('media.dashboard_route') && \Illuminate\Support\Facades\Route::has(config('media.dashboard_route')))
                        <li class="breadcrumb-item">
                            <a href="{{ route(config('media.dashboard_route')) }}">پیشخوان</a>
                        </li>
                        @endif
                        <li class="breadcrumb-item active" aria-current="page">
                            گالری رسانه
                        </li>
                    </ol>
                </nav>
            </div>
        </div>
    </div>
@endsection

@section('content')
    <div class="pd-20 card-box mb-30">
        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                {{ session('success') }}
                @if(session('bulk_delete_result'))
                    @php $r = session('bulk_delete_result'); @endphp
                    @if(($r['deleted_count'] ?? 0) > 0)
                        <div class="small mt-1">{{ __('Deleted: :count', ['count' => $r['deleted_count']]) }}</div>
                    @endif
                    @if(!empty($r['failed_ids']))
                        <div class="small mt-1 text-dark">{{ __('Failed: :count', ['count' => count($r['failed_ids'])]) }}
                            <ul class="mb-0 mt-1 small">
                                @foreach($r['failed_ids'] as $id => $reason)
                                    <li>#{{ $id }}: {{ $reason }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                @endif
                <button type="button" class="close" data-dismiss="alert">&times;</button>
            </div>
        @endif

        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h4 class="mb-0">گالری رسانه</h4>
                <a href="{{ route('admin.media.upload') }}" class="btn btn-primary btn-sm">
                    <i class="fa fa-upload"></i> آپلود
                </a>
            </div>
            <div class="card-body">
                {{-- Filters --}}
                <form method="GET" action="{{ route('admin.media.index') }}" class="row mb-4">
                    <div class="col-md-2">
                        <label class="small text-muted">نوع مدل</label>
                        <select name="model_type" class="form-control form-control-sm">
                            <option value="">همه</option>
                            @foreach($modelTypes as $type)
                                <option value="{{ $type }}" {{ ($filters['model_type'] ?? '') == $type ? 'selected' : '' }}>{{ class_basename($type) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="small text-muted">کالکشن</label>
                        <select name="collection_name" class="form-control form-control-sm">
                            <option value="">همه</option>
                            @foreach($collectionNames as $col)
                                <option value="{{ $col }}" {{ ($filters['collection_name'] ?? '') == $col ? 'selected' : '' }}>{{ $col }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="small text-muted">از تاریخ</label>
                        <input type="date" name="date_from" class="form-control form-control-sm" value="{{ $filters['date_from'] ?? '' }}">
                    </div>
                    <div class="col-md-2">
                        <label class="small text-muted">تا تاریخ</label>
                        <input type="date" name="date_to" class="form-control form-control-sm" value="{{ $filters['date_to'] ?? '' }}">
                    </div>
                    <div class="col-md-2">
                        <label class="small text-muted">جستجو</label>
                        <input type="text" name="search" class="form-control form-control-sm" placeholder="نام فایل، alt، توضیحات" value="{{ $filters['search'] ?? '' }}">
                    </div>
                    <div class="col-md-1 d-flex align-items-end">
                        <div class="custom-control custom-checkbox mb-2">
                            <input type="checkbox" class="custom-control-input" id="orphan" name="orphan" value="1" {{ !empty($filters['orphan']) ? 'checked' : '' }}>
                            <label class="custom-control-label small" for="orphan">یتیم</label>
                        </div>
                    </div>
                    <div class="col-md-1 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary btn-sm"><i class="fa fa-filter"></i></button>
                        <a href="{{ route('admin.media.index') }}" class="btn btn-secondary btn-sm ml-1"><i class="fa fa-times"></i></a>
                    </div>
                </form>

                {{-- Bulk actions --}}
                <div id="bulk-actions" class="mb-3 d-none">
                    <button type="button" class="btn btn-danger btn-sm mr-2" id="bulk-delete-btn">
                        <i class="fa fa-trash"></i> حذف انتخاب‌شده‌ها (<span id="selected-count">0</span>)
                    </button>
                    <form action="{{ route('admin.media.bulk-regenerate-conversions') }}" method="POST" class="d-inline" id="bulk-regenerate-form">
                        @csrf
                        <input type="hidden" name="ids" id="bulk-regenerate-ids" value="">
                        <label class="mb-0 mr-2 small"><input type="checkbox" name="only_public" value="1"> فقط public</label>
                        <button type="submit" class="btn btn-secondary btn-sm" id="bulk-regenerate-btn">
                            <i class="fa fa-refresh"></i> بازسازی conversionها (<span id="regenerate-count">0</span>)
                        </button>
                    </form>
                </div>

                {{-- Gallery grid (theme: deskapp gallery-wrap, da-card, da-card-photo, da-overlay) --}}
                <div class="gallery-wrap">
                    <ul class="row list-unstyled">
                        @forelse($media as $item)
                            @php
                                $url = $item->getUrl();
                                $thumbUrl = $item->hasGeneratedConversion('thumb') ? $item->getUrl('thumb') : $url;
                                $alt = $item->alt ?? $item->name ?? '';
                                $desc = $item->description ?? '';

                                $customProps = $item->custom_properties ?? [];
                                $rawAlt = $customProps['alt'] ?? $customProps['alt_text'] ?? [];
                                $altFa = is_array($rawAlt) ? ($rawAlt['fa'] ?? '') : (string) $rawAlt;
                                $altEn = is_array($rawAlt) ? ($rawAlt['en'] ?? '') : '';

                                $rawDesc = $customProps['description'] ?? $customProps['caption'] ?? [];
                                $descFa = is_array($rawDesc) ? ($rawDesc['fa'] ?? '') : (string) $rawDesc;
                                $descEn = is_array($rawDesc) ? ($rawDesc['en'] ?? '') : '';
                            @endphp
                            <li class="col-lg-4 col-md-6 col-sm-12">
                                <div class="da-card box-shadow">
                                    <div class="da-card-photo position-relative">
                                        @if($item->isImage())
                                            <img src="{{ $thumbUrl }}" alt="{{ $alt }}" class="img-fluid" style="height:180px;width:100%;">
                                        @else
                                            <div class="d-flex align-items-center justify-content-center bg-light" style="height:180px;">
                                                <i class="fa fa-file-o fa-3x text-muted"></i>
                                            </div>
                                        @endif
                                        <div class="position-absolute" style="top:8px;left:8px;z-index:2;">
                                            @can('delete', $item)
                                                <input type="checkbox" class="media-checkbox" value="{{ $item->id }}" data-id="{{ $item->id }}">
                                            @endcan
                                        </div>
                                        <div class="da-overlay">
                                            <div class="da-social">
                                                <h5 class="mb-10 color-white pd-20 text-truncate small" title="{{ $item->file_name }}">{{ $item->file_name }}</h5>
                                                @if($item->model_type && $item->model_id)
                                                    @php
                                                        $usedByRoutes = config('media.used_by_routes', []);
                                                        $routeName = $usedByRoutes[$item->model_type] ?? null;
                                                        $modelLabel = class_basename($item->model_type);
                                                    @endphp
                                                    <p class="mb-5 color-white pd-20 small">
                                                        {{ __('Used by') }}: {{ $modelLabel }} #{{ $item->model_id }} ({{ $item->collection_name }})
                                                        @if($routeName && \Illuminate\Support\Facades\Route::has($routeName))
                                                            — <a href="{{ route($routeName, $item->model_id) }}" class="text-white text-underline" target="_blank">{{ __('Edit') }}</a>
                                                        @endif
                                                    </p>
                                                @else
                                                    <p class="mb-5 color-white pd-20 small text-warning">{{ __('Orphan') }}</p>
                                                @endif
                                                <ul class="clearfix">
                                                    @can('update', $item)
                                                        <li>
                                                            <button type="button" class="btn btn-link p-0 text-white edit-meta-btn"
                                                                data-action="{{ route('admin.media.update', $item) }}"
                                                                data-name="{{ e($item->name) }}"
                                                                data-alt-fa="{{ e($altFa) }}"
                                                                data-alt-en="{{ e($altEn) }}"
                                                                data-desc-fa="{{ e($descFa) }}"
                                                                data-desc-en="{{ e($descEn) }}"
                                                                title="ویرایش سئو و توضیحات چندزبانه">
                                                                <i class="fa fa-pencil"></i>
                                                            </button>
                                                        </li>
                                                        <li>
                                                            <form action="{{ route('admin.media.regenerate-conversions', $item) }}" method="POST" class="d-inline" onsubmit="return confirm('بازسازی conversionها برای این فایل؟');">
                                                                @csrf
                                                                <button type="submit" class="btn btn-link p-0 text-white" title="بازسازی conversionها"><i class="fa fa-refresh"></i></button>
                                                            </form>
                                                        </li>
                                                    @endcan
                                                    @can('delete', $item)
                                                        <li>
                                                            <form action="{{ route('admin.media.destroy', $item) }}" method="POST" class="d-inline" onsubmit="return confirm('حذف این فایل؟');">
                                                                @csrf
                                                                @method('DELETE')
                                                                <button type="submit" class="btn btn-link p-0 text-white" title="حذف"><i class="fa fa-trash"></i></button>
                                                            </form>
                                                        </li>
                                                    @endcan
                                                </ul>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </li>
                        @empty
                            <li class="col-12">
                                <p class="text-muted text-center py-5">رسانه‌ای یافت نشد.</p>
                            </li>
                        @endforelse
                    </ul>
                </div>

                {{-- Pagination --}}
                @if(isset($pagination) && $pagination['last_page'] > 1)
                    <nav class="mt-3">
                        <ul class="pagination justify-content-center mb-0">
                            @php
                                $current = $pagination['current_page'];
                                $last = $pagination['last_page'];
                                $query = request()->query();
                            @endphp
                            @if($current > 1)
                                @php $query['page'] = $current - 1; @endphp
                                <li class="page-item"><a class="page-link" href="{{ route('admin.media.index', $query) }}">&laquo;</a></li>
                            @endif
                            @for($p = max(1, $current - 2); $p <= min($last, $current + 2); $p++)
                                @php $query['page'] = $p; @endphp
                                <li class="page-item {{ $p == $current ? 'active' : '' }}"><a class="page-link" href="{{ route('admin.media.index', $query) }}">{{ $p }}</a></li>
                            @endfor
                            @if($current < $last)
                                @php $query['page'] = $current + 1; @endphp
                                <li class="page-item"><a class="page-link" href="{{ route('admin.media.index', $query) }}">&raquo;</a></li>
                            @endif
                        </ul>
                    </nav>
                @endif
            </div>
        </div>
    </div>

    {{-- Edit meta modal --}}
    <div class="modal fade" id="editMetaModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form id="edit-meta-form" method="POST" action="">
                    @csrf
                    @method('PATCH')
                    <div class="modal-header">
                        <h5 class="modal-title">ویرایش سئو و توضیحات چندزبانه</h5>
                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                    </div>
                    <div class="modal-body">
                        <div class="form-group">
                            <label>نام نمایشی فایل</label>
                            <input type="text" name="name" class="form-control" maxlength="255" id="edit-name">
                        </div>
                        <div class="row">
                            <div class="col-md-6 form-group">
                                <label>متن جایگزین (Alt) - فارسی</label>
                                <input type="text" name="alt[fa]" class="form-control" maxlength="255" id="edit-alt-fa" dir="rtl" placeholder="متن جایگزین به فارسی">
                            </div>
                            <div class="col-md-6 form-group">
                                <label>Alt Text - English</label>
                                <input type="text" name="alt[en]" class="form-control" maxlength="255" id="edit-alt-en" dir="ltr" placeholder="Alt text in English">
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 form-group">
                                <label>توضیحات (Caption) - فارسی</label>
                                <textarea name="description[fa]" class="form-control" rows="3" maxlength="1000" id="edit-description-fa" dir="rtl" placeholder="توضیحات به فارسی"></textarea>
                            </div>
                            <div class="col-md-6 form-group">
                                <label>Description / Caption - English</label>
                                <textarea name="description[en]" class="form-control" rows="3" maxlength="1000" id="edit-description-en" dir="ltr" placeholder="Description in English"></textarea>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">انصراف</button>
                        <button type="submit" class="btn btn-primary">ذخیره تغییرات</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Bulk delete confirm modal --}}
    <div class="modal fade" id="bulkDeleteModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">حذف گروهی</h5>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body">
                    <p><strong id="bulk-delete-count">0</strong> رسانه انتخاب شده است.</p>
                    <p class="text-warning" id="bulk-delete-warning">فایل‌ها از دیسک حذف می‌شوند. این عمل بازگردانی ندارد.</p>
                    @if(config('media.allow_detach_toggle', true))
                        <div class="custom-control custom-checkbox mt-3">
                            <input type="checkbox" class="custom-control-input" id="bulk-detach-only" name="detach" value="1">
                            <label class="custom-control-label" for="bulk-detach-only">فقط قطع ارتباط (فایل و رکورد حفظ شود، رسانه یتیم شود)</label>
                        </div>
                    @endif
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">انصراف</button>
                    <form id="bulk-delete-form" method="POST" action="{{ route('admin.media.bulk-destroy') }}" class="d-inline">
                        @csrf
                        <div id="bulk-delete-ids"></div>
                        <input type="hidden" name="detach" id="bulk-delete-detach-input" value="0">
                        <button type="submit" class="btn btn-danger">حذف</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    @push('js')
    <script>
        (function() {
            var checkboxes = document.querySelectorAll('.media-checkbox');
            var bulkActions = document.getElementById('bulk-actions');
            var selectedCount = document.getElementById('selected-count');
            var bulkDeleteBtn = document.getElementById('bulk-delete-btn');
            var bulkDeleteModal = document.getElementById('bulkDeleteModal');
            var bulkDeleteForm = document.getElementById('bulk-delete-form');
            var bulkDeleteIds = document.getElementById('bulk-delete-ids');
            var bulkDeleteCountEl = document.getElementById('bulk-delete-count');

            function showModal(modal) {
                if (window.jQuery && window.jQuery.fn.modal) {
                    window.jQuery(modal).modal('show');
                    return;
                }
                modal.classList.add('is-open');
                modal.setAttribute('aria-hidden', 'false');
            }
            document.querySelectorAll('.modal [data-dismiss="modal"]').forEach(function(button) {
                button.addEventListener('click', function() {
                    if (window.jQuery && window.jQuery.fn.modal) return;
                    var modal = button.closest('.modal');
                    modal.classList.remove('is-open');
                    modal.setAttribute('aria-hidden', 'true');
                });
            });

            function updateBulkUI() {
                var checked = document.querySelectorAll('.media-checkbox:checked');
                var n = checked.length;
                if (n > 0) {
                    bulkActions.classList.remove('d-none');
                    selectedCount.textContent = n;
                    var regCount = document.getElementById('regenerate-count');
                    if (regCount) regCount.textContent = n;
                } else {
                    bulkActions.classList.add('d-none');
                }
            }

            var bulkRegenerateForm = document.getElementById('bulk-regenerate-form');
            if (bulkRegenerateForm) {
                bulkRegenerateForm.addEventListener('submit', function() {
                    var checked = document.querySelectorAll('.media-checkbox:checked');
                    var idsDiv = document.getElementById('bulk-regenerate-ids');
                    if (idsDiv) {
                        idsDiv.innerHTML = '';
                        Array.from(checked).forEach(function(c) {
                            var input = document.createElement('input');
                            input.type = 'hidden';
                            input.name = 'ids[]';
                            input.value = c.value;
                            idsDiv.appendChild(input);
                        });
                    }
                });
            }

            checkboxes.forEach(function(cb) {
                cb.addEventListener('change', updateBulkUI);
            });

            bulkDeleteBtn.addEventListener('click', function() {
                var checked = document.querySelectorAll('.media-checkbox:checked');
                var ids = Array.from(checked).map(function(c) { return c.value; });
                bulkDeleteIds.innerHTML = '';
                ids.forEach(function(id) {
                    var input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = 'ids[]';
                    input.value = id;
                    bulkDeleteIds.appendChild(input);
                });
                bulkDeleteCountEl.textContent = ids.length;
                var detachInput = document.getElementById('bulk-delete-detach-input');
                var detachCheck = document.getElementById('bulk-detach-only');
                if (detachInput) detachInput.value = (detachCheck && detachCheck.checked) ? '1' : '0';
                if (detachCheck) detachCheck.checked = false;
                showModal(bulkDeleteModal);
            });

            var detachCheck = document.getElementById('bulk-detach-only');
            if (detachCheck) {
                detachCheck.addEventListener('change', function() {
                    var detachInput = document.getElementById('bulk-delete-detach-input');
                    if (detachInput) detachInput.value = this.checked ? '1' : '0';
                });
            }

            document.getElementById('bulk-delete-form').addEventListener('submit', function() {
                var detachCheck = document.getElementById('bulk-detach-only');
                var detachInput = document.getElementById('bulk-delete-detach-input');
                if (detachInput) detachInput.value = (detachCheck && detachCheck.checked) ? '1' : '0';
            });

            document.querySelectorAll('.edit-meta-btn').forEach(function(btn) {
                btn.addEventListener('click', function() {
                    var form = document.getElementById('edit-meta-form');
                    form.action = this.dataset.action || '';
                    document.getElementById('edit-name').value = this.dataset.name || '';
                    document.getElementById('edit-alt-fa').value = this.dataset.altFa || '';
                    document.getElementById('edit-alt-en').value = this.dataset.altEn || '';
                    document.getElementById('edit-description-fa').value = this.dataset.descFa || '';
                    document.getElementById('edit-description-en').value = this.dataset.descEn || '';
                    showModal(document.getElementById('editMetaModal'));
                });
            });
        })();
    </script>
    @endpush
@endsection
