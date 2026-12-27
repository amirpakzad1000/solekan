@extends(config('form.admin_layout') ?? (config('form.host_layouts', false) && view()->exists('Dashboard::master') ? 'Dashboard::master' : 'form::layouts.admin'))

@section('title', __('form::admin.submission_details'))

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h3 class="card-title">{{ __('form::admin.submission_details') }}</h3>
                    <div class="btn-group">
                        <a href="{{ route('admin.forms.submissions', $form) }}" class="btn btn-secondary">
                            <i class="fas fa-arrow-left"></i> {{ __('form::admin.back') }}
                        </a>
                        <form action="{{ route('admin.forms.submissions.toggle-read', [$form, $submission]) }}"
                              method="POST"
                              class="d-inline">
                            @csrf
                            @method('PATCH')
                            <button type="submit"
                                    class="btn btn-{{ $submission->is_read ? 'warning' : 'success' }}">
                                <i class="fas fa-{{ $submission->is_read ? 'envelope-open' : 'envelope' }}"></i>
                                {{ $submission->is_read ? __('form::admin.mark_as_unread') : __('form::admin.mark_as_read') }}
                            </button>
                        </form>
                    </div>
                </div>
                <div class="card-body">
                    @if(session('success'))
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            {{ session('success') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    @endif

                    <div class="row">
                        <div class="col-md-6">
                            <h5>{{ __('form::admin.submission_info') }}</h5>
                            <table class="table table-sm">
                                <tr>
                                    <td><strong>{{ __('form::admin.form_name') }}:</strong></td>
                                    <td>{{ $form->name }}</td>
                                </tr>
                                <tr>
                                    <td><strong>{{ __('form::admin.submitted_at') }}:</strong></td>
                                    <td>{{ $submission->created_at->format('Y-m-d H:i:s') }}</td>
                                </tr>
                                <tr>
                                    <td><strong>{{ __('form::admin.submitted_by') }}:</strong></td>
                                    <td>
                                        @if($submission->user)
                                            {{ $submission->user->name }} ({{ $submission->user->email }})
                                        @else
                                            {{ __('form::admin.guest_user') }}
                                        @endif
                                    </td>
                                </tr>
                                @if($submission->ip_address)
                                    <tr>
                                        <td><strong>{{ __('form::admin.ip_address') }}:</strong></td>
                                        <td>{{ $submission->ip_address }}</td>
                                    </tr>
                                @endif
                                <tr>
                                    <td><strong>{{ __('form::admin.is_read') }}:</strong></td>
                                    <td>
                                        @if($submission->is_read)
                                            <span class="badge bg-success">{{ __('form::admin.yes') }}</span>
                                            @if($submission->read_at)
                                                <small class="text-muted">({{ $submission->read_at->format('Y-m-d H:i:s') }})</small>
                                            @endif
                                        @else
                                            <span class="badge bg-warning">{{ __('form::admin.no') }}</span>
                                        @endif
                                    </td>
                                </tr>
                            </table>
                        </div>
                        <div class="col-md-6">
                            <h5>{{ __('form::admin.actions') }}</h5>
                            <div class="d-grid gap-2">
                                <form action="{{ route('admin.forms.submissions.toggle-read', [$form, $submission]) }}"
                                      method="POST">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit"
                                            class="btn btn-{{ $submission->is_read ? 'warning' : 'success' }} w-100">
                                        <i class="fas fa-{{ $submission->is_read ? 'envelope-open' : 'envelope' }}"></i>
                                        {{ $submission->is_read ? __('form::admin.mark_as_unread') : __('form::admin.mark_as_read') }}
                                    </button>
                                </form>
                                <form action="{{ route('admin.forms.submissions.destroy', [$form, $submission]) }}"
                                      method="POST"
                                      onsubmit="return confirm('{{ __('form::admin.confirm_delete_submission') }}')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-danger w-100">
                                        <i class="fas fa-trash"></i> {{ __('form::admin.delete') }}
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>

                    <hr>

                    <h5>{{ __('form::admin.submission_data') }}</h5>
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>{{ __('form::admin.field_label') }}</th>
                                    <th>{{ __('form::admin.field_value') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($submission->getFormattedData() as $label => $value)
                                    <tr>
                                        <td><strong>{{ $label }}</strong></td>
                                        <td>
                                            @if(is_array($value))
                                                {{ implode(', ', $value) }}
                                            @elseif($value !== null && $value !== '')
                                                {{ $value }}
                                            @else
                                                <span class="text-muted">{{ __('form::admin.no_value') }}</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    @if($submission->data)
                        <h6 class="mt-4">{{ __('form::admin.raw_data') }}</h6>
                        <pre class="bg-light p-3 rounded"><code>{{ json_encode($submission->getDisplayData(), JSON_PRETTY_PRINT) }}</code></pre>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

