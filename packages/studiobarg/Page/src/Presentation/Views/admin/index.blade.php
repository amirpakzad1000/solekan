@extends('Dashboard::master')
@section('breadcrumb')
    <div class="page-header">
        <div class="row">
            <div class="col-md-6 col-sm-12">
                <nav aria-label="breadcrumb" role="navigation">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item">
                            <a href="{{ route('dashboard') }}">پیشخوان</a>
                        </li>
                        <li class="breadcrumb-item active" aria-current="page">
                            مدیریت صفحات
                        </li>
                    </ol>
                </nav>
            </div>
        </div>
    </div>
@endsection

@section('content')
    <div class="pd-20 card-box mb-30">
        <div class="clearfix mb-20">
            <div class="pull-right">
                <a href="{{ route('admin.pages.create') }}" class="btn btn-primary">
                    <i class="fa fa-plus"></i> افزودن صفحه جدید
                </a>
            </div>
            <h4 class="text-blue h4">مدیریت صفحات</h4>
        </div>

        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                {{ session('success') }}
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
        @endif

        <div class="table-responsive">
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th>عنوان</th>
                        <th>نامک</th>
                        <th>تاریخ ایجاد</th>
                        <th>عملیات</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($pages as $page)
                        <tr>
                            <td>{{ $page->title }}</td>
                            <td>
                                <code>{{ $page->slug }}</code>
                            </td>
                            <td>{{ $page->created_at->format('Y/m/d H:i') }}</td>
                            <td>
                                <div class="btn-group" role="group">
                                    <a href="{{ route('pages.show', ['locale' => app()->getLocale(), 'slug' => $page->slug]) }}" 
                                       class="btn btn-sm btn-info" 
                                       target="_blank">
                                        <i class="fa fa-eye"></i> مشاهده
                                    </a>
                                    <a href="{{ route('admin.pages.show', $page->id) }}" 
                                       class="btn btn-sm btn-secondary">
                                        <i class="fa fa-info"></i> جزئیات
                                    </a>
                                    <a href="{{ route('admin.pages.edit', $page->id) }}" 
                                       class="btn btn-sm btn-warning">
                                        <i class="fa fa-edit"></i> ویرایش
                                    </a>
                                    <form action="{{ route('admin.pages.destroy', $page->id) }}" 
                                          method="POST" 
                                          style="display: inline-block;"
                                          onsubmit="return confirm('آیا مطمئن هستید؟')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-danger">
                                            <i class="fa fa-trash"></i> حذف
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center">هیچ صفحه‌ای یافت نشد</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($pages->hasPages())
            <div class="d-flex justify-content-center">
                {{ $pages->links() }}
            </div>
        @endif
    </div>
@endsection


