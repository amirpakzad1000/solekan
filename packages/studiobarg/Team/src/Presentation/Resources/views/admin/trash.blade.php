@extends(config('team.presentation.admin_layout', 'team::layouts.standalone'))

@section('title', __('team::team.admin.trash_title'))

@section('content')
    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    <div class="pd-20 card-box mb-30">
        <div class="clearfix mb-20">
            <div class="pull-left"><h4 class="text-blue h4">{{ __('team::team.admin.trash_title') }}</h4></div>
            <div class="pull-right"><a href="{{ route('admin.team.index') }}" class="btn btn-secondary">بازگشت</a></div>
        </div>

        <div class="table-responsive">
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th>نام</th>
                        <th>سمت</th>
                        <th>تاریخ حذف</th>
                        <th>عملیات</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($members as $member)
                        <tr>
                            <td>{{ $member->name }}</td>
                            <td>{{ $member->position }}</td>
                            <td>{{ $member->deleted_at }}</td>
                            <td>
                                <form action="{{ route('admin.team.restore', $member->id) }}" method="POST" class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-success">بازیابی</button>
                                </form>
                                <form action="{{ route('admin.team.force-delete', $member->id) }}" method="POST" class="d-inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('حذف دائم انجام شود؟')">حذف دائم</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center">موردی در سطل زباله نیست.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $members->links() }}
    </div>
@endsection
