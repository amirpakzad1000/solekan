@php
    $padding = (int) ($depth ?? 0);
    $indentPx = 16 + $padding * 24;
    $locale = app()->getLocale();
@endphp

<tr>
    <td style="{{ $locale === 'fa' ? "padding-right: {$indentPx}px;" : "padding-left: {$indentPx}px;" }}">
        @if($padding > 0)
            <span class="text-muted">{{ str_repeat('— ', $padding) }}</span>
        @endif

        <strong>{{ $category->name ?? '-' }}</strong>

        @if(!empty($category->description))
            <br>
            <small class="text-muted">
                {{ \Illuminate\Support\Str::limit($category->description, 50) }}
            </small>
        @endif
    </td>

    <td>
        @if(!empty($category->slug))
            <code dir="ltr">{{ $category->slug }}</code>
        @else
            <span class="text-muted">-</span>
        @endif
    </td>

    <td>
        @if($category->parentId)
            <span class="badge bg-secondary">{{ __('category::category.has_parent') }}</span>
        @else
            <span class="badge bg-info">{{ __('category::category.root') }}</span>
        @endif
    </td>

    <td>
        @if($category->isActive)
            <span class="badge bg-success">{{ __('category::category.active') }}</span>
        @else
            <span class="badge bg-danger">{{ __('category::category.inactive') }}</span>
        @endif
    </td>

    <td>
        <span class="badge bg-primary">{{ $category->childrenCount }}</span>
    </td>

    <td>{{ $category->relatedItemsCount }}</td>

    <td>
        <div class="btn-group btn-group-sm">
            <a href="{{ route(config('category.route_name_prefix', 'admin.category.') . 'edit', $category->id) }}"
               class="btn btn-outline-primary" title="{{ __('category::category.edit') }}">
                <i class="bi bi-pencil"></i>
            </a>

            <form action="{{ route(config('category.route_name_prefix', 'admin.category.') . 'destroy', $category->id) }}"
                  method="POST"
                  class="d-inline"
                  onsubmit="return confirm('{{ __('category::category.confirm_delete') }}');">
                @csrf
                @method('DELETE')

                <button type="submit"
                        class="btn btn-outline-danger"
                        @disabled(!$category->canBeDeleted)
                        title="{{ __('category::category.delete') }}">
                    <i class="bi bi-trash"></i>
                </button>
            </form>
        </div>
    </td>
</tr>

@foreach($category->children as $child)
    @include('Category::admin.category._category_row', [
        'category' => $child,
        'depth' => $padding + 1,
    ])
@endforeach
