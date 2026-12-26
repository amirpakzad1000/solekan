@extends(config('role-permission.admin_layout', 'Dashboard::master'))

@section('breadcrumb')
    <div class="page-header">
        <div class="row">
            <div class="col-md-6 col-sm-12">
                <nav aria-label="breadcrumb" role="navigation">
                    <ol class="breadcrumb">
                        @if(\Illuminate\Support\Facades\Route::has('dashboard'))
                            <li class="breadcrumb-item">
                                <a href="{{ route('dashboard') }}">پیشخوان</a>
                            </li>
                        @endif
                        <li class="breadcrumb-item">
                            <a href="{{ route('role-permissions.index') }}">نقش‌های کاربری</a>
                        </li>
                        <li class="breadcrumb-item active" aria-current="page">
                            ویرایش نقش: {{ $viewModel->getRoleName() }}
                        </li>
                    </ol>
                </nav>
            </div>
        </div>
    </div>
@endsection

@section('content')
    <div class="card-box pd-20 mb-30">
        <div class="clearfix mb-20 border-bottom pb-15">
            <div class="pull-left">
                <h4 class="text-blue h4">ویرایش نقش کاربری: {{ $viewModel->getRoleName() }}</h4>
            </div>
            <div class="pull-right">
                <a href="{{ route('role-permissions.index') }}" class="btn btn-outline-secondary btn-sm">
                    <i class="icon-copy dw dw-left-arrow-2 mr-1"></i> بازگشت به لیست نقش‌ها
                </a>
            </div>
        </div>

        @if ($errors->any())
            <div class="alert alert-danger mb-20">
                <ul class="mb-0">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($viewModel->isSuperAdmin())
            <div class="alert alert-warning mb-20">
                <i class="icon-copy dw dw-padlock mr-1"></i> این نقش سیستمی محافظت شده است و امکان تغییر نام یا مجوزهای آن وجود ندارد.
            </div>
        @endif

        <form method="POST" action="{{ route('role-permissions.update', $viewModel->getRoleId()) }}">
            @csrf
            @method('PATCH')
            <input type="hidden" name="id" value="{{ $viewModel->getRoleId() }}">

            <div class="form-group row mb-25">
                <label class="col-sm-12 col-md-2 col-form-label font-weight-bold">
                    نام نقش کاربری <span class="text-danger">*</span>
                </label>
                <div class="col-sm-12 col-md-6">
                    <input class="form-control"
                           name="name"
                           type="text"
                           value="{{ old('name', $viewModel->getRoleName()) }}"
                           required
                           @disabled($viewModel->isSuperAdmin())
                           placeholder="نام نقش کاربری"/>
                </div>
            </div>

            <div class="form-group mb-20">
                <label class="font-weight-bold mb-15 d-block font-16">
                    انتخاب مجوزهای دسترسی <span class="text-danger">*</span>
                </label>

                <div class="row">
                    @foreach($viewModel->getGroupedPermissions() as $moduleKey => $group)
                        <div class="col-md-6 col-lg-4 mb-20">
                            <div class="card border-light h-100">
                                <div class="card-header bg-light py-2 px-3 font-weight-bold font-14">
                                    <i class="icon-copy {{ $group['icon'] }} text-primary mr-1"></i>
                                    {{ $group['title'] }}
                                    <span class="badge badge-secondary badge-pill float-left font-12">{{ count($group['permissions']) }}</span>
                                </div>
                                <div class="card-body py-2 px-3">
                                    @foreach($group['permissions'] as $permission)
                                        <div class="custom-control custom-checkbox mb-10">
                                            <input type="checkbox"
                                                   name="permissions[]"
                                                   value="{{ $permission->name }}"
                                                   @checked($viewModel->hasPermission($permission->name))
                                                   @disabled($viewModel->isSuperAdmin())
                                                   class="custom-control-input"
                                                   id="edit_perm_{{ $permission->id }}">
                                            <label class="custom-control-label font-13" for="edit_perm_{{ $permission->id }}">
                                                {{ $viewModel->getPermissionLabel($permission) }}
                                            </label>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="text-left mt-30 pt-15 border-top">
                <button class="btn btn-primary" type="submit" @disabled($viewModel->isSuperAdmin())>
                    <i class="icon-copy dw dw-diskette mr-1"></i> ذخیره تغییرات
                </button>
            </div>
        </form>
    </div>
@endsection
