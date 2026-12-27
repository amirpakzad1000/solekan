@extends(config('form.admin_layout') ?? (config('form.host_layouts', false) && view()->exists('Dashboard::master') ? 'Dashboard::master' : 'form::layouts.admin'))
@section('title', __('form::admin.form') . ': ' . $form->name)

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h3 class="card-title">{{ __('form::admin.form') }}: {{ $form->name }}</h3>
                    <div class="btn-group">
                        <a href="{{ route('admin.forms.edit', $form) }}" class="btn btn-primary btn-custom-r">
                            <i class="fa fa-edit"></i> {{ __('form::admin.edit') }}
                        </a>
                        <a href="{{ route('admin.forms.submissions', $form) }}" class="btn btn-info btn-custom-l">
                            <i class="fa fa-inbox"></i> {{ __('form::admin.submissions') }}
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6 pb-10">
                            <h5 class="text-center mb-10">{{ __('form::admin.form_details') }}</h5>
                            <table class="table table-sm">
                                <tr>
                                    <td><strong>{{ __('form::admin.form_name') }}:</strong></td>
                                    <td>{{ $form->name }}</td>
                                </tr>
                                <tr>
                                    <td><strong>{{ __('form::admin.form_slug') }}:</strong></td>
                                    <td><code>{{ $form->slug }}</code></td>
                                </tr>
                                <tr>
                                    <td><strong>{{ __('form::admin.is_active') }}:</strong></td>
                                    <td>
                                        @if($form->is_active)
                                            <span class="badge bg-success">{{ __('form::admin.yes') }}</span>
                                        @else
                                            <span class="badge bg-danger">{{ __('form::admin.no') }}</span>
                                        @endif
                                    </td>
                                </tr>
                                <tr>
                                    <td><strong>{{ __('form::admin.fields') }}:</strong></td>
                                    <td><span class="badge bg-info">{{ $form->fields->count() }}</span></td>
                                </tr>
                                <tr>
                                    <td><strong>{{ __('form::admin.submissions') }}:</strong></td>
                                    <td><span class="badge bg-success">{{ $form->submissions_count }}</span></td>
                                </tr>
                                <tr>
                                    <td><strong>{{ __('form::admin.created_at') }}:</strong></td>
                                    <td>{{ $form->created_at->format('Y-m-d H:i:s') }}</td>
                                </tr>
                            </table>
                        </div>
                        <div class="col-md-6 pb-10">
                            <h5 class="text-center mb-10">{{ __('form::admin.form_settings') }}</h5>
                            @if($form->settings)
                                <pre class="bg-light p-3 rounded"><code>{{ json_encode($form->settings, JSON_PRETTY_PRINT) }}</code></pre>
                            @else
                                <p class="text-muted">{{ __('form::admin.no_settings') }}</p>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <!-- Form Fields -->
            <div class="card mt-4">
                <div class="card-header">
                    <h3 class="card-title text-right">{{ __('form::admin.fields') }} ({{ $form->fields->count() }})</h3>
                </div>
                <div class="card-body">
                    @if($form->fields->count() > 0)
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>{{ __('form::admin.field_name') }}</th>
                                        <th>{{ __('form::admin.field_type') }}</th>
                                        <th>{{ __('form::admin.field_label') }}</th>
                                        <th>{{ __('form::admin.is_required') }}</th>
                                        <th>{{ __('form::admin.field_order') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($form->fields as $field)
                                        <tr>
                                            <td><code>{{ $field->name }}</code></td>
                                            <td><span class="badge bg-secondary">{{ $field->type }}</span></td>
                                            <td>{{ $field->label }}</td>
                                            <td>
                                                @if($field->is_required)
                                                    <span class="badge bg-success">{{ __('form::admin.yes') }}</span>
                                                @else
                                                    <span class="badge bg-secondary">{{ __('form::admin.no') }}</span>
                                                @endif
                                            </td>
                                            <td>{{ $field->order }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <p class="text-muted">{{ __('form::admin.no_fields_found') }}</p>
                    @endif
                </div>
            </div>

            <!-- Recent Submissions -->
            <div class="card mt-4">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h3 class="card-title text-center">{{ __('form::admin.recent_submissions') }}</h3>
                    <a href="{{ route('admin.forms.submissions', $form) }}" class="btn btn-sm btn-outline-primary">
                        {{ __('form::admin.view_all') }}
                    </a>
                </div>
                <div class="card-body">
                    @if($form->submissions->count() > 0)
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
                                    @foreach($form->submissions as $submission)
                                        <tr>
                                            <td>{{ $submission->created_at->format('Y-m-d H:i:s') }}</td>
                                            <td>
                                                @if($submission->user)
                                                    {{ $submission->user->name }}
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
                                                <a href="{{ route('admin.forms.submissions.show', [$form, $submission]) }}"
                                                   class="btn btn-sm btn-outline-primary">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <p class="text-muted text-right">{{ __('form::admin.no_submissions') }}</p>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

