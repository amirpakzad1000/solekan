<div class="table-responsive mb-3">

    <table class="table table-bordered">

        <thead>
        <tr>
            <th>#</th>
            <th>عنوان</th>
            <th>نوع</th>
            <th>ترتیب</th>
            <th>وضعیت</th>
            <th>عملیات</th>
        </tr>
        </thead>

        <tbody>

        @forelse($service->sections as $section)

            <tr>

                <td>{{ $section->id }}</td>

                <td>{{ $section->title }}</td>

                <td>{{ $section->type }}</td>

                <td>{{ $section->order }}</td>

                <td>

<span class="badge badge-{{ $section->status ? 'success':'secondary' }}">

{{ $section->status ? 'فعال':'غیرفعال' }}

</span>

                </td>

                <td>

                    <button
                            class="btn btn-sm btn-outline-primary js-open-section-modal"
                            data-mode="edit"
                                data-section='@json([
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
                                    "image_url" => $section->getFirstMediaUrl("section_image"),
                                    "update_url" => route("admin.services.sections.update", [$service, $section])
                                ])'
                            type="button">

                        ویرایش
                    </button>


                </td>

            </tr>

        @empty

            <tr>
                <td colspan="6" class="text-center text-muted">
                    بخشی ثبت نشده
                </td>
            </tr>

        @endforelse

        </tbody>

    </table>

</div>
