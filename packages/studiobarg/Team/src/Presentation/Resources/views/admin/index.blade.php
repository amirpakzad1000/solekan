@extends(config('team.presentation.admin_layout', 'team::layouts.standalone'))

@section('title', __('team::team.admin.title'))

@section('breadcrumb')
    <div class="page-header">
        <div class="row">
            <div class="col-md-6 col-sm-12">
                <nav aria-label="breadcrumb" role="navigation">
                    <ol class="breadcrumb">
                        @php($dashboardRoute = config('team.presentation.dashboard_route'))
                        @if(filled($dashboardRoute) && \Illuminate\Support\Facades\Route::has($dashboardRoute))
                            <li class="breadcrumb-item"><a href="{{ route($dashboardRoute) }}">پیشخوان</a></li>
                        @endif
                        <li class="breadcrumb-item active" aria-current="page">{{ __('team::team.admin.title') }}</li>
                    </ol>
                </nav>
            </div>
        </div>
    </div>
@endsection

@section('content')
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>
        </div>
    @endif

    <div class="pd-20 card-box mb-30">
        <div class="clearfix mb-20">
            <div class="pull-left">
                <h4 class="text-blue h4">{{ __('team::team.admin.title') }}</h4>
            </div>
            <div class="pull-right">
                <a href="{{ route('admin.team.create') }}" class="btn btn-primary">
                    <i class="fa fa-plus"></i> {{ __('team::team.admin.create_title') }}
                </a>
                <a href="{{ route('admin.team.trash') }}" class="btn btn-warning">
                    <i class="fa fa-trash"></i> {{ __('team::team.admin.trash_title') }}
                </a>
            </div>
        </div>

        <form method="GET" action="{{ route('admin.team.index') }}" class="row mb-3">
            <div class="col-md-4">
                <input type="text" name="search" class="form-control" placeholder="جستجو در نام، سمت یا ایمیل..." value="{{ request('search') }}">
            </div>
            <div class="col-md-3">
                <input type="text" name="department" class="form-control" placeholder="دپارتمان..." value="{{ request('department') }}">
            </div>
            <div class="col-md-2">
                <select name="sort_by" class="form-control">
                    <option value="sort_order" {{ request('sort_by', 'sort_order') === 'sort_order' ? 'selected' : '' }}>ترتیب نمایش</option>
                    <option value="experience_years" {{ request('sort_by') === 'experience_years' ? 'selected' : '' }}>سابقه کار</option>
                    <option value="created_at" {{ request('sort_by') === 'created_at' ? 'selected' : '' }}>تاریخ ایجاد</option>
                </select>
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-primary">فیلتر</button>
                <a href="{{ route('admin.team.index') }}" class="btn btn-secondary">پاک‌سازی</a>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th>نام</th>
                        <th>سمت</th>
                        <th>دپارتمان</th>
                        <th>سابقه</th>
                        <th>ویژه</th>
                        <th>وضعیت</th>
                        <th>ترتیب</th>
                        <th>عملیات</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($members as $member)
                        <tr>
                            <td>{{ $member->name }}</td>
                            <td>{{ $member->position }}</td>
                            <td>{{ $member->department ?? '—' }}</td>
                            <td>{{ $member->experience_years }}</td>
                            <td>{{ $member->is_featured ? 'بله' : 'خیر' }}</td>
                            <td>{{ $member->is_active ? 'فعال' : 'غیرفعال' }}</td>
                            <td>{{ $member->sort_order }}</td>
                            <td>
                                <a href="{{ route('admin.team.edit', $member->id) }}" class="btn btn-sm btn-info">ویرایش</a>
                                <form action="{{ route('admin.team.destroy', $member->id) }}" method="POST" class="d-inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('آیا مطمئن هستید؟')">حذف</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center">عضوی ثبت نشده است.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $members->withQueryString()->links() }}
    </div>
@endsection
