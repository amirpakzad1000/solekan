@extends('Media::layouts.admin')

@section('title', 'Media Management')

@section('content')
<div class="container mx-auto px-4 py-8">
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-3xl font-bold text-gray-900">Media Management</h1>
        <button type="button" 
                x-on:click="openUploadModal()"
                class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-md transition-colors">
            Upload Media
        </button>
    </div>

    <!-- Media Upload Component -->
    <div class="bg-white rounded-lg shadow p-6 mb-6">
        <h2 class="text-lg font-medium text-gray-900 mb-4">Upload New Media</h2>
        <div class="border-2 border-dashed border-gray-300 rounded-lg p-8 text-center">
            <p class="text-gray-500 mb-4">
                کامپوننت آپلود رسانه به دلیل مشکلات فنی حذف شد.
            </p>
            <p class="text-sm text-gray-400">
                برای آپلود رسانه از رابط مدیریت رسانه استفاده کنید.
            </p>
        </div>
    </div>

    <!-- Media Gallery -->
    <div class="bg-white rounded-lg shadow">
        <div class="p-6 border-b border-gray-200">
            <h2 class="text-lg font-medium text-gray-900">Media Library</h2>
        </div>
        <div class="p-6">
            <div class="border-2 border-dashed border-gray-300 rounded-lg p-8 text-center">
                <p class="text-gray-500 mb-4">
                    کامپوننت گالری رسانه به دلیل مشکلات فنی حذف شد.
                </p>
                <p class="text-sm text-gray-400">
                    برای نمایش رسانه‌ها از کامپوننت‌های استاندارد پروژه استفاده کنید.
                </p>
            </div>
        </div>
    </div>
</div>
@endsection


