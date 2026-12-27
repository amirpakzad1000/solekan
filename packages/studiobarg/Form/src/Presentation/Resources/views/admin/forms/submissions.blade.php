@extends(config('form.admin_layout') ?? (config('form.host_layouts', false) && view()->exists('Dashboard::master') ? 'Dashboard::master' : 'form::layouts.admin'))

@section('title', __('form::admin.submissions') . ' - ' . $form->name)

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h3 class="card-title">{{ __('form::admin.submissions') }} - {{ $form->name }}</h3>
                    <a href="{{ route('admin.forms.show', $form) }}" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> {{ __('form::admin.back') }}
                    </a>
                </div>
                <div class="card-body">
                    @if(session('success'))
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            {{ session('success') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    @endif

                    @if($submissions->count() > 0)
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>{{ __('form::admin.submitted_at') }}</th>
                                        <th>{{ __('form::admin.submitted_by') }}</th>
                                        <th>{{ __('form::admin.is_read') }}</th>
                                        <th>{{ __('form::admin.actions') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($submissions as $submission)
                                        <tr class="{{ !$submission->is_read ? 'table-warning' : '' }}">
                                            <td>{{ $submission->created_at->format('Y-m-d H:i:s') }}</td>
                                            <td>
                                                @if($submission->user)
                                                    {{ $submission->user->name }} ({{ $submission->user->email }})
                                                @else
                                                    {{ __('form::admin.guest_user') }}
                                                @endif
                                            </td>
                                            <td>
                                                @if($submission->is_read)
                                                    <span class="badge bg-success">{{ __('form::admin.yes') }}</span>
                                                @else
                                                    <span class="badge bg-warning">{{ __('form::admin.no') }}</span>
                                                @endif
                                            </td>
                                            <td>
                                                <div class="btn-group" role="group">
                                                    <a href="{{ route('admin.forms.submissions.show', [$form, $submission]) }}"
                                                       class="btn btn-sm btn-outline-primary"
                                                       title="{{ __('form::admin.view') }}">
                                                        <i class="fas fa-eye"></i>
                                                    </a>
                                                    <form action="{{ route('admin.forms.submissions.toggle-read', [$form, $submission]) }}"
                                                          method="POST"
                                                          class="d-inline">
                                                        @csrf
                                                        @method('PATCH')
                                                        <button type="submit"
                                                                class="btn btn-sm btn-outline-{{ $submission->is_read ? 'warning' : 'success' }}"
                                                                title="{{ $submission->is_read ? __('form::admin.mark_as_unread') : __('form::admin.mark_as_read') }}">
                                                            <i class="fas fa-{{ $submission->is_read ? 'envelope-open' : 'envelope' }}"></i>
                                                        </button>
                                                    </form>
                                                    <form action="{{ route('admin.forms.submissions.destroy', [$form, $submission]) }}"
                                                          method="POST"
                                                          class="d-inline"
                                                          onsubmit="return confirm('{{ __('form::admin.confirm_delete_submission') }}')">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit"
                                                                class="btn btn-sm btn-outline-danger"
                                                                title="{{ __('form::admin.delete') }}">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        {{ $submissions->links() }}
                    @else
                        <div class="text-center py-5">
                            <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                            <h5 class="text-muted">{{ __('form::admin.no_submissions') }}</h5>
                            <p class="text-muted">{{ __('form::admin.no_submissions_description') }}</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

