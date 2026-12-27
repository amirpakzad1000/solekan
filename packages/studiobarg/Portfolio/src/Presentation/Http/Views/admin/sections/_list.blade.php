{{-- Section List Partial
     Variables: $portfolio (PortfolioModel with sections.translations loaded)
--}}
@php
    $locale = app()->getLocale();
    $sectionsData = $portfolio->sections->keyBy('id')->map(function ($section) {
        $meta = is_array($section->metadata) ? $section->metadata : [];
        $galPreviews = $section->gallery_previews ?? [];
        if (empty($galPreviews) && !empty($meta['images'])) {
            foreach ($meta['images'] as $img) {
                if (!empty($img['id']) || !empty($img['url'])) {
                    $galPreviews[] = [
                        'id'   => (string) ($img['id'] ?? ''),
                        'url'  => (string) ($img['url'] ?? ''),
                        'name' => (string) ($img['caption'] ?? $img['alt'] ?? 'تصویر'),
                    ];
                }
            }
        }
        $galIds = $section->gallery_ids ?? [];
        if (empty($galIds) && !empty($meta['images'])) {
            foreach ($meta['images'] as $img) {
                if (!empty($img['id'])) {
                    $galIds[] = (string) $img['id'];
                }
            }
        }

        return [
            'id'               => (string) $section->id,
            'type'             => (string) $section->type,
            'image'            => (string) ($section->image ?? ''),
            'image_id'         => $section->image_id,
            'image_url'        => $section->image_url,
            'gallery_ids'      => $galIds,
            'gallery_previews' => $galPreviews,
            'video_url'        => (string) ($section->video_url ?? ''),
            'metadata'         => $meta,
            'status'           => (string) $section->status,
            'translations'     => $section->translations->keyBy('locale')->map(fn($t) => [
                'title'       => $t->title ?? '',
                'content'     => $t->content ?? '',
                'description' => $t->description ?? '',
            ])->toArray(),
        ];
    });
@endphp

<div class="pd-20 card-box mb-30">
    <div class="clearfix mb-20">
        <div class="pull-left">
            <h5 class="text-blue h5">بخش‌های نمونه‌کار</h5>
            <small class="text-muted">با کشیدن و رها کردن مرتب کنید</small>
        </div>
        <div class="pull-right">
            <button type="button" class="btn btn-primary btn-sm"
                    data-toggle="modal" data-target="#addSectionModal">
                <i class="fa fa-plus"></i> افزودن بخش
            </button>
        </div>
    </div>

    @if($portfolio->sections->isEmpty())
        <div class="text-center py-4 text-muted">
            <i class="fa fa-puzzle-piece fa-2x mb-2 d-block"></i>
            هنوز بخشی اضافه نشده است.
        </div>
    @else
        <div id="sections-sortable-list" class="sections-list">
            @foreach($portfolio->sections->sortBy('order') as $section)
                @php
                    $secTrans = $section->translations->firstWhere('locale', $locale)
                               ?? $section->translations->first();
                    $secTitle = $secTrans?->title ?? '—';
                    $hasFa    = $section->translations->firstWhere('locale', 'fa') !== null;
                    $hasEn    = $section->translations->firstWhere('locale', 'en') !== null;
                @endphp
                <div class="section-item card mb-2" data-id="{{ $section->id }}">
                    <div class="card-body py-2 px-3 d-flex align-items-center justify-content-between">
                        <div class="d-flex align-items-center">
                            <span class="section-drag-handle mr-3" title="جابجایی">
                                <i class="fa fa-grip-vertical text-muted"></i>
                            </span>
                            <span class="badge badge-info mr-2">{{ $section->type }}</span>
                            <strong class="section-title mr-2">{{ $secTitle }}</strong>
                            {{-- نشانگر زبان‌ها --}}
                            @if($hasFa)
                                <span class="badge badge-light mr-1" title="فارسی موجود">🇮🇷</span>
                            @endif
                            @if($hasEn)
                                <span class="badge badge-light mr-1" title="English available">🇬🇧</span>
                            @endif
                            @if($section->status == 1)
                                <span class="badge badge-success mr-1">منتشر</span>
                            @else
                                <span class="badge badge-secondary mr-1">پیش‌نویس</span>
                            @endif
                        </div>
                        <div class="section-actions">
                            <button type="button"
                                    class="btn btn-outline-primary btn-sm section-edit-btn"
                                    data-section-id="{{ $section->id }}"
                                    data-section-type="{{ $section->type }}"
                                    data-section-image="{{ e($section->image ?? '') }}"
                                    data-section-video-url="{{ e($section->video_url ?? '') }}"
                                    data-section-metadata="{{ e(json_encode($section->metadata ?? [])) }}"
                                    data-section-status="{{ $section->status }}"
                                    data-section-translations="{{ e(json_encode(
                                        $section->translations->keyBy('locale')->map(fn($t) => [
                                            'title'       => $t->title ?? '',
                                            'content'     => $t->content ?? '',
                                            'description' => $t->description ?? '',
                                          ])->toArray()
                                    )) }}"
                                    title="ویرایش">
                                <i class="fa fa-edit"></i>
                            </button>
                            <form action="{{ route('admin.portfolios.sections.destroy', [$portfolio->id, $section->id]) }}"
                                  method="POST" class="d-inline"
                                  onsubmit="return confirm('آیا از حذف این بخش مطمئن هستید؟')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-outline-danger btn-sm" title="حذف">
                                    <i class="fa fa-trash"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <form id="sections-reorder-form"
              action="{{ route('admin.portfolios.sections.reorder', $portfolio->id) }}"
              method="POST" class="d-none">
            @csrf
            <div id="reorder-inputs"></div>
        </form>
    @endif
</div>

@include('portfolio::admin.sections._form', ['portfolio' => $portfolio, 'editMode' => false])
@include('portfolio::admin.sections._form', ['portfolio' => $portfolio, 'editMode' => true])

<script>
    window.portfolioSectionsData = @json($sectionsData ?? []);
</script>
