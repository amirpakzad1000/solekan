{{-- Action Buttons Partial --}}
@if(isset($model))
<div class="btn-group" role="group">
    @if(isset($showRoute))
    <a href="{{ route($showRoute, $model->{$routeParam ?? 'id'}) }}" class="btn btn-sm btn-info" title="مشاهده">
        <i class="fa fa-eye"></i>
    </a>
    @endif
    
    @if(isset($editRoute))
    <a href="{{ route($editRoute, $model->{$routeParam ?? 'id'}) }}" class="btn btn-sm btn-warning" title="ویرایش">
        <i class="fa fa-edit"></i>
    </a>
    @endif
    
    @if(isset($deleteRoute))
    <form method="POST" action="{{ route($deleteRoute, $model->{$routeParam ?? 'id'}) }}" class="d-inline">
        @csrf
        @method('DELETE')
        <button type="submit" class="btn btn-sm btn-danger" title="حذف" 
                onclick="return confirm('آیا مطمئن هستید که می‌خواهید این مورد را حذف کنید؟')">
            <i class="fa fa-trash"></i>
        </button>
    </form>
    @endif
</div>
@endif

