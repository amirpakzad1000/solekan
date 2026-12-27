@extends('admin.layouts.app')
@section('title', 'کاربران')
@section('content')
<div class="solekan-page">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
        <div>
            <nav aria-label="مسیر صفحه"><ol class="breadcrumb mb-0"><li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">پیشخوان</a></li><li class="breadcrumb-item active" aria-current="page">کاربران</li></ol></nav>
        </div>
        <a href="{{ route('admin.users.create') }}" class="btn btn-primary"><i class="bi bi-person-plus"></i> افزودن کاربر</a>
    </div>
    <section class="section">
        <div class="card mb-5 mb-xl-8">
            <div class="card-header border-0 pt-6">
                <h4 class="card-title mb-0">لیست کاربران</h4>
                <div class="card-toolbar text-muted fs-7">{{ number_format($users->total()) }} کاربر</div>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table align-middle table-row-dashed fs-6 gy-5">
                        <thead><tr class="text-gray-400 fw-bolder fs-7 text-uppercase gs-0"><th scope="col">کاربر</th><th scope="col">موبایل</th><th scope="col">نقش‌ها</th><th scope="col">وضعیت</th><th scope="col">ایمیل</th><th scope="col">عملیات</th></tr></thead>
                        <tbody>
                        @forelse($users as $user)
                            @php
                                $isSelf = (string) auth()->id() === (string) $user->id;
                                $isOwner = $user->roles->contains('name', config('user.super_admin_role', 'super admin'));
                            @endphp
                            <tr>
                                <td><div class="d-flex align-items-center gap-3">
                                    <span class="symbol symbol-circle symbol-40px" aria-hidden="true"><span class="symbol-label bg-light-primary text-primary fw-bold">{{ mb_substr($user->name, 0, 1) }}</span></span>
                                    <div><div class="fw-semibold">{{ $user->name }}</div><small class="text-muted" dir="ltr">{{ $user->email }}</small></div>
                                </div></td>
                                <td dir="ltr">{{ $user->mobile ?: '—' }}</td>
                                <td><div class="d-flex gap-1 flex-wrap">@forelse($user->roles as $role)<span class="badge badge-light-primary">{{ $role->name }}</span>@empty<span class="text-muted">بدون نقش</span>@endforelse</div></td>
                                <td>@include('User::Admin.status', ['value' => $user->status])</td>
                                <td><span @class(['badge', 'badge-light-success' => $user->email_verified_at, 'badge-light-secondary' => !$user->email_verified_at])>{{ $user->email_verified_at ? 'تأیید شده' : 'تأیید نشده' }}</span></td>
                                <td><div class="solekan-table-actions">
                                    @if($isSelf)
                                        <a href="{{ route('admin.users.profile') }}" class="btn btn-sm btn-light-primary">پروفایل من</a>
                                    @else
                                        <a href="{{ route('admin.users.edit', $user->id) }}" class="btn btn-sm btn-light-primary" title="ویرایش"><i class="bi bi-pencil-square"></i><span class="visually-hidden">ویرایش {{ $user->name }}</span></a>
                                        @unless($user->email_verified_at)
                                            <form method="POST" action="{{ route('admin.users.manualVerify', $user->id) }}" data-confirm="ایمیل این کاربر را تأیید می‌کنید؟">@csrf @method('PATCH')<button class="btn btn-sm btn-light-success" type="submit" title="تأیید ایمیل"><i class="bi bi-check-circle"></i><span class="visually-hidden">تأیید ایمیل</span></button></form>
                                        @endunless
                                        @unless($isOwner)
                                            <form method="POST" action="{{ route('admin.users.destroy', $user->id) }}" data-confirm="آیا از حذف این کاربر مطمئن هستید؟ این عملیات قابل بازگشت نیست.">@csrf @method('DELETE')<button class="btn btn-sm btn-light-danger" type="submit" title="حذف"><i class="bi bi-trash"></i><span class="visually-hidden">حذف {{ $user->name }}</span></button></form>
                                        @endunless
                                    @endif
                                </div></td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-5">کاربری برای نمایش وجود ندارد.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
                {{ $users->links('pagination::bootstrap-5') }}
            </div>
        </div>
    </section>
</div>
@endsection
