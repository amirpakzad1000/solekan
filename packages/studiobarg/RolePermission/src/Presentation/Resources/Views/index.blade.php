@extends(config('role-permission.admin_layout', 'Dashboard::master'))

@section('breadcrumb')
    <div class="page-header">
        <div class="row">
            <div class="col-md-6 col-sm-12">
                <nav aria-label="breadcrumb" role="navigation">
                    <ol class="breadcrumb">
                        @if(\Illuminate\Support\Facades\Route::has('dashboard'))
                            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">پیشخوان</a></li>
                        @endif
                        <li class="breadcrumb-item active" aria-current="page">مدیریت نقش‌ها و دسترسی‌ها</li>
                    </ol>
                </nav>
            </div>
        </div>
    </div>
@endsection

@section('content')
    <div class="row">
        <div class="col-xl-4 col-lg-5 col-md-12 mb-30">
            @include('RolePermissions::create')
        </div>
        <div class="col-xl-8 col-lg-7 col-md-12 mb-30">
            <div class="card-box pd-20 mb-30">
                <div class="clearfix mb-20">
                    <div class="pull-left">
                        <h5 class="h5 font-weight-bold">لیست نقش‌های سیستم</h5>
                    </div>
                    <div class="pull-right">
                        <span class="badge badge-primary badge-pill">{{ count($roles) }} نقش تعریف شده</span>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table table-striped table-hover nowrap">
                        <thead>
                            <tr>
                                <th scope="col">شناسه</th>
                                <th scope="col">نام نقش</th>
                                <th scope="col">مجوزها</th>
                                <th scope="col" class="text-center">عملیات</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($roles as $role)
                                @php
                                    $protectedRoles = array_map(
                                        static fn ($r) => strtolower(trim((string) $r)),
                                        (array) config('role-permission.protected_roles', ['super admin'])
                                    );
                                    $roleNameStr = $role->name instanceof \Studiobarg\RolePermission\Domain\ValueObjects\RoleName
                                        ? $role->name->getValue()
                                        : (string) $role->name;
                                    $isProtected = ($role->name instanceof \Studiobarg\RolePermission\Domain\ValueObjects\RoleName && $role->name->isSuperAdmin())
                                        || in_array(strtolower(trim($roleNameStr)), $protectedRoles, true);
                                @endphp
                                <tr>
                                    <td title="{{ $role->id }}">
                                        <code>{{ function_exists('short_id') ? short_id($role->id) : substr($role->id, 0, 8) }}</code>
                                    </td>
                                    <td class="font-weight-bold">
                                        {{ trans('RolePermission::roles.' . $roleNameStr) !== 'RolePermission::roles.' . $roleNameStr ? trans('RolePermission::roles.' . $roleNameStr) : $roleNameStr }}
                                        @if($isProtected)
                                            <span class="badge badge-warning mr-1 font-12"><i class="icon-copy dw dw-padlock"></i> سیستمی</span>
                                        @endif
                                    </td>
                                    <td>
                                        @php $permissionCount = count($role->permissions); @endphp
                                        <span class="badge badge-info mb-1">{{ $permissionCount }} مجوز</span>
                                        <div class="font-12 text-muted">
                                            @foreach(array_slice($role->permissions, 0, 3) as $perm)
                                                <span class="badge badge-light border mb-1 mr-1">
                                                    {{ $viewModel->getPermissionLabel($perm) }}
                                                </span>
                                            @endforeach
                                            @if($permissionCount > 3)
                                                <span class="badge badge-secondary mb-1 mr-1">+{{ $permissionCount - 3 }} بیشتر</span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="text-center">
                                        @if($isProtected)
                                            <span class="text-muted font-12"><i class="icon-copy dw dw-padlock"></i> غیرقابل تغییر</span>
                                        @else
                                            <div class="dropdown">
                                                <a class="btn btn-link font-24 p-0 line-height-1 no-arrow dropdown-toggle"
                                                   href="#"
                                                   role="button"
                                                   data-toggle="dropdown"
                                                   aria-haspopup="true"
                                                   aria-expanded="false">
                                                    <i class="dw dw-more"></i>
                                                </a>
                                                <div class="dropdown-menu dropdown-menu-right dropdown-menu-icon-list">
                                                    <a class="dropdown-item" href="{{ route('role-permissions.edit', $role->id) }}">
                                                        <i class="dw dw-edit2"></i> ویرایش
                                                    </a>
                                                    <form method="POST"
                                                          action="{{ route('role-permissions.destroy', $role->id) }}"
                                                          onsubmit="if (typeof deleteItem === 'function') { deleteItem(event, this.action); return false; }">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="dropdown-item text-danger">
                                                            <i class="dw dw-delete-3"></i> حذف
                                                        </button>
                                                    </form>
                                                </div>
                                            </div>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-4">هیچ نقشی تعریف نشده است.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
