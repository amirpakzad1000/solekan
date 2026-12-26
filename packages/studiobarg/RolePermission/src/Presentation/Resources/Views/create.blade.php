<div class="card-box pd-20 mb-30">
    <h5 class="h5 mb-20 text-center font-weight-bold">افزودن نقش کاربری جدید</h5>
    <form method="POST" action="{{ route('role-permissions.store') }}">
        @csrf
        <div class="form-group mb-20">
            <label class="font-weight-bold">نام نقش کاربری <span class="text-danger">*</span></label>
            <input class="form-control" name="name" type="text" required value="{{ old('name') }}" placeholder="مثال: editor" />
            @error('name')
                <div class="alert alert-danger mt-10 py-1 px-2 font-12">{{ $message }}</div>
            @enderror
        </div>

        <div class="form-group mb-20">
            <label class="font-weight-bold mb-15 d-block">مجوزهای دسترسی <span class="text-danger">*</span></label>
            @error('permissions')
                <div class="alert alert-danger mb-15 py-1 px-2 font-12">{{ $message }}</div>
            @enderror

            @foreach($viewModel->getGroupedPermissions() as $groupKey => $group)
                <div class="card border-light mb-15">
                    <div class="card-header bg-light py-2 px-3 font-weight-bold font-14">
                        <i class="icon-copy {{ $group['icon'] }} text-primary mr-1"></i>
                        {{ $group['title'] }}
                        <span class="badge badge-secondary badge-pill float-left font-12">{{ count($group['permissions']) }}</span>
                    </div>
                    <div class="card-body py-2 px-3">
                        @foreach($group['permissions'] as $permission)
                            <div class="custom-control custom-checkbox mb-5">
                                <input type="checkbox"
                                       name="permissions[]"
                                       value="{{ $permission->name }}"
                                       @checked($viewModel->hasPermission($permission->name))
                                       class="custom-control-input"
                                       id="create_perm_{{ $permission->id }}">
                                <label class="custom-control-label font-13" for="create_perm_{{ $permission->id }}">
                                    {{ $viewModel->getPermissionLabel($permission) }}
                                </label>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>

        <button class="btn btn-primary btn-block" type="submit">
            <i class="icon-copy dw dw-diskette mr-1"></i> ذخیره نقش کاربری
        </button>
    </form>
</div>
