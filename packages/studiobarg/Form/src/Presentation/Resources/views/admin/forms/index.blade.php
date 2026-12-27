@extends(config('form.admin_layout') ?? (config('form.host_layouts', false) && view()->exists('Dashboard::master') ? 'Dashboard::master' : 'form::layouts.admin'))

@section('title', __('form::admin.forms'))

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h3 class="card-title">{{ __('form::admin.forms') }}</h3>
                    <a href="{{ route('admin.forms.create') }}" class="btn btn-primary">
                        <i class="fa fa-plus"></i> {{ __('form::admin.create_form') }}
                    </a>
                </div>
                <div class="card-body">
                    @if(session('success'))
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            {{ session('success') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    @endif

                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>{{ __('form::admin.form_name') }}</th>
                                    <th>{{ __('form::admin.form_slug') }}</th>
                                    <th>{{ __('form::admin.fields') }}</th>
                                    <th>{{ __('form::admin.submissions') }}</th>
                                    <th>{{ __('form::admin.is_active') }}</th>
                                    <th>{{ __('form::admin.actions') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($forms as $form)
                                    <tr>
                                        <td>
                                            <strong>{{ $form->name }}</strong>
                                        </td>
                                        <td>
                                            <code>{{ $form->slug }}</code>
                                        </td>
                                        <td>
                                            <span class="badge bg-info">{{ $form->fields_count }}</span>
                                        </td>
                                        <td>
                                            <span class="badge bg-success">{{ $form->submissions_count }}</span>
                                        </td>
                                        <td>
                                            @if($form->is_active)
                                                <span class="badge bg-success">{{ __('form::admin.yes') }}</span>
                                            @else
                                                <span class="badge bg-danger">{{ __('form::admin.no') }}</span>
                                            @endif
                                        </td>
                                        <td>
                                            <div class="btn-group" role="group">
                                                <a href="{{ route('admin.forms.show', $form) }}"
                                                   class="btn btn-sm btn-outline-primary btn-custom-r"
                                                   title="{{ __('form::admin.view') }}">
                                                    <i class="fa fa-eye"></i>
                                                </a>
                                                <a href="{{ route('admin.forms.edit', $form) }}"
                                                   class="btn btn-sm btn-outline-secondary"
                                                   title="{{ __('form::admin.edit') }}">
                                                    <i class="fa fa-edit"></i>
                                                </a>
                                                <a href="{{ route('admin.forms.submissions', $form) }}"
                                                   class="btn btn-sm btn-outline-info"
                                                   title="{{ __('form::admin.submissions') }}">
                                                    <i class="fa fa-inbox"></i>
                                                </a>
                                                <form action="{{ route('admin.forms.destroy', $form) }}"
                                                      method="POST"
                                                      class="d-inline"
                                                      onsubmit="return confirm('{{ __('form::admin.confirm_delete_form') }}')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit"
                                                            class="btn btn-sm btn-outline-danger btn-custom-l"
                                                            title="{{ __('form::admin.delete') }}">
                                                        <i class="fa fa-trash"></i>
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="text-center">
                                            <p class="text-muted">{{ __('form::admin.no_forms_found') }}</p>
                                            <a href="{{ route('admin.forms.create') }}" class="btn btn-primary">
                                                {{ __('form::admin.create_form') }}
                                            </a>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    {{ $forms->links() }}
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

