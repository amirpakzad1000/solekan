@extends(config('user.admin_layout', 'Dashboard::master'))

@section('breadcrumb')
    <div class="page-header">
        <div class="row">
            <div class="col-md-6 col-sm-12">
                <nav aria-label="breadcrumb" role="navigation">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">پیشخوان</a></li>
                        <li class="breadcrumb-item active" aria-current="page">مدیریت کاربران</li>
                    </ol>
                </nav>
            </div>
            <div class="col-md-6 col-sm-12 text-left">
                <a href="{{ route('admin.users.create') }}" class="btn btn-primary">
                    <i class="icon-copy dw dw-add-user mr-1"></i> افزودن کاربر جدید
                </a>
            </div>
        </div>
    </div>
@endsection

@section('content')
    <div class="card-box pd-20 mb-30">
        <div class="clearfix mb-20">
            <div class="pull-left">
                <h5 class="h5 font-weight-bold">فهرست کاربران سیستم</h5>
            </div>
            <div class="pull-right">
                <span class="badge badge-primary badge-pill">{{ $users->total() }} کاربر ثبت شده</span>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-striped table-hover nowrap">
                <thead>
                    <tr>
                        <th scope="col">شناسه</th>
                        <th scope="col">کاربر</th>
                        <th scope="col">ایمیل / موبایل</th>
                        <th scope="col">نقش‌ها</th>
                        <th scope="col">وضعیت حساب</th>
                        <th scope="col">تاریخ ثبت‌نام</th>
                        <th scope="col" class="text-center">عملیات</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($users as $user)
                        @php
                            $isSuperAdmin = $user->hasRole('super admin');
                        @endphp
                        <tr>
                            <td title="{{ $user->id }}">
                                <code>{{ substr($user->id, 0, 8) }}</code>
                            </td>
                            <td>
                                <div class="name-avatar d-flex align-items-center">
                                    <div class="avatar mr-2 mr-3">
                                        @if($user->avatar_thumb_url || $user->avatar_url)
                                            <img src="{{ $user->avatar_thumb_url ?: $user->avatar_url }}" 
                                                 class="border-radius-100 shadow" width="40" height="40" alt="{{ $user->name }}">
                                        @else
                                            <div class="border-radius-100 bg-light text-secondary d-flex align-items-center justify-content-center" 
                                                 style="width: 40px; height: 40px; font-weight: bold;">
                                                {{ mb_substr($user->name, 0, 1) }}
                                            </div>
                                        @endif
                                    </div>
                                    <div class="txt">
                                        <div class="weight-600">{{ $user->name }}</div>
                                        @if($user->username)
                                            <small class="text-muted">{{ '@' . $user->username }}</small>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div>{{ $user->email }}</div>
                                @if($user->mobile)
                                    <small class="text-muted font-12">{{ $user->mobile }}</small>
                                @endif
                            </td>
                            <td>
                                @forelse($user->roles as $role)
                                    @php
                                        $roleProtected = strtolower($role->name) === 'super admin';
                                        $roleKey = 'RolePermission::roles.' . $role->name;
                                        $roleLabel = trans($roleKey);
                                        if ($roleLabel === $roleKey) {
                                            $normalizedRoleKey = 'RolePermission::roles.' . strtolower(trim((string) $role->name));
                                            $roleLabel = trans($normalizedRoleKey) !== $normalizedRoleKey ? trans($normalizedRoleKey) : $role->name;
                                        }
                                    @endphp
                                    <span class="badge {{ $roleProtected ? 'badge-warning' : 'badge-light border' }} mb-1">
                                        {{ $roleLabel }}
                                    </span>
                                @empty
                                    <span class="badge badge-light text-muted">بدون نقش</span>
                                @endforelse
                            </td>
                            <td class="email-status-cell">
                                @if($user->status === 'active')
                                    <span class="badge badge-success">فعال</span>
                                @elseif($user->status === 'ban')
                                    <span class="badge badge-danger">مسدود</span>
                                @else
                                    <span class="badge badge-secondary">غیرفعال</span>
                                @endif

                                @if($user->hasVerifiedEmail())
                                    <span class="badge badge-outline-success font-11 ml-1 email-verified-badge" title="ایمیل تأیید شده">
                                        <i class="icon-copy dw dw-checked"></i>
                                    </span>
                                @endif
                            </td>
                            <td class="font-12">
                                @if(function_exists('jdate'))
                                    {{ jdate($user->created_at)->format('Y/m/d') }}
                                @else
                                    {{ $user->created_at?->format('Y-m-d') }}
                                @endif
                            </td>
                            <td class="text-center">
                                <div class="dropdown">
                                    <a class="btn btn-link font-24 p-0 line-height-1 no-arrow dropdown-toggle"
                                       href="#" role="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                        <i class="dw dw-more"></i>
                                    </a>
                                    <div class="dropdown-menu dropdown-menu-right dropdown-menu-icon-list">
                                        <a class="dropdown-item" href="{{ route('admin.users.edit', $user->id) }}">
                                            <i class="dw dw-edit2"></i> ویرایش
                                        </a>

                                        @if(!$user->hasVerifiedEmail())
                                            <form method="POST"
                                                  action="{{ route('admin.users.manualVerify', $user->id) }}"
                                                  onsubmit="if (typeof updateConfirmationStatus === 'function') { updateConfirmationStatus(event, this.action, 'آیا از تأیید دستی ایمیل این کاربر اطمینان دارید؟', 'تأیید شد'); return false; }">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="dropdown-item">
                                                    <i class="dw dw-check"></i> تأیید ایمیل
                                                </button>
                                            </form>
                                        @endif

                                        @if(!$isSuperAdmin)
                                            <form method="POST"
                                                  action="{{ route('admin.users.destroy', $user->id) }}"
                                                  onsubmit="if (typeof deleteItem === 'function') { deleteItem(event, this.action); return false; }">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="dropdown-item text-danger">
                                                    <i class="dw dw-delete-3"></i> حذف
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">کاربری در سیستم یافت نشد.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="d-flex justify-content-center mt-20">
            {{ $users->links() }}
        </div>
    </div>
@endsection
