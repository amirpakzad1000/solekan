<div class="mt-4">

    <h4 class="mb-3">بخش‌های سرویس</h4>

    {{-- جدول سکشن‌ها --}}
    <table class="table table-bordered text-center">
        <thead>
        <tr>
            <th>ترتیب</th>
            <th>عنوان</th>
            <th>نوع</th>
            <th>وضعیت</th>
            <th>عملیات</th>
        </tr>
        </thead>
        <tbody>
        @foreach($service->sections as $section)
            <tr>
                <td>{{ $section->order }}</td>
                <td>{{ $section->title }}</td>
                <td>{{ $section->type }}</td>
                <td>
                    @if($section->status)
                        <span class="badge badge-success">فعال</span>
                    @else
                        <span class="badge badge-secondary">غیرفعال</span>
                    @endif
                </td>
                <td>
                    @php
                        $sectionData = [
                            "id" => $section->id,

                            "title_fa" => $section->title_fa,
                            "title_en" => $section->title_en,

                            "description_fa" => $section->description_fa,
                            "description_en" => $section->description_en,

                            "content_fa" => $section->content_fa,
                            "content_en" => $section->content_en,

                            "type" => $section->type,
                            "order" => $section->order,
                            "status" => $section->status,

                            "image_url" => $section->image_url,
                            "update_url" => route("admin.services.sections.update", [$service, $section])
                        ];
                    @endphp


                    <button class="btn btn-sm btn-primary js-open-section-modal"
                            data-mode="edit"
                            data-section='@json($sectionData)'>
                        ویرایش
                    </button>
            </tr>
        @endforeach
        </tbody>
    </table>


    <div class="d-flex align-items-center mb-3 mt-4">
        <h5 class="mb-0 ml-3">افزودن بخش جدید</h5>

        <button class="btn btn-success js-open-section-modal"
                type="button"
                data-mode="create">
            افزودن بخش
        </button>
    </div>
</div>
