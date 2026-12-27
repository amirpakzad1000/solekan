
<div class="tab-pane fade" id="plan_tab">
    <div class="card my-3">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">پکیج‌ها و پلن‌های قیمت‌گذاری</h5>
            <button type="button" class="btn btn-primary btn-sm" onclick="openPlanModal()">
                <i class="fa fa-plus"></i> افزودن پلن جدید
            </button>
        </div>
        <div class="card-body">
            <!-- جدولی که پلن‌های افزوده شده در آن نمایش داده می‌شود -->
            <table class="table table-bordered table-striped" id="plans_table">
                <thead>
                <tr>
                    <th>عنوان پلن (فارسی)</th>
                    <th>قیمت اصلی</th>
                    <th>دوره پرداخت</th>
                    <th>ویژه؟</th>
                    <th>عملیات</th>
                </tr>
                </thead>
                <tbody>
                <!-- ردیف‌ها توسط جاوااسکریپت اینجا اضافه می‌شوند -->
                <tr id="no_plan_row"><td colspan="5" class="text-center text-muted">هنوز پلنی اضافه نشده است.</td></tr>
                </tbody>
            </table>

            @php
                $initialPlans = [];
                if(isset($service) && $service->plans) {
                    foreach($service->plans as $plan) {
                        $planData = [
                            'id' => (string) $plan->id,
                            'price' => $plan->price,
                            'discounted_price' => $plan->discounted_price,
                            'billing_cycle' => $plan->billing_cycle,
                            'is_contact_for_price' => (bool)$plan->is_contact_for_price,
                            'is_recommended' => (bool)$plan->is_recommended,
                            'is_active' => (bool)$plan->is_active,
                            'translations' => []
                        ];
                        foreach($plan->translations as $translation) {
                            // تبدیل ویژگی‌ها (features) از دیتابیس به آرایه (اگر به صورت رشته JSON ذخیره شده باشد)
                            $features = is_string($translation->features) ? json_decode($translation->features, true) : ($translation->features ?? []);

                            $planData['translations'][$translation->locale] = [
                                'title' => $translation->title,
                                'description' => $translation->description,
                                'button_text' => $translation->button_text,
                                'features' => $features,
                            ];
                        }
                        $initialPlans[] = $planData;
                    }
                }
            @endphp
            @php
                $oldPlansJson = old('service_plans_json');
                $plansJson = is_string($oldPlansJson) && is_array(json_decode($oldPlansJson))
                    ? $oldPlansJson
                    : json_encode($initialPlans);
            @endphp
            <input type="hidden" name="service_plans_version" value="2">
            <input type="hidden" name="service_plans_json" id="service_plans_json"
                   value="{{ $plansJson ?: '[]' }}">

        </div>
    </div>
</div>

<!-- مودال مدیریت پلن -->
<div class="modal fade" id="planModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-xl" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="planModalLabel">افزودن / ویرایش پلن</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <!-- تب‌های داخل مودال برای تفکیک اطلاعات عمومی و ترجمه‌ها -->
                <ul class="nav nav-pills mb-3" id="plan-modal-tabs" role="tablist">
                    <li class="nav-item">
                        <a class="nav-link active" data-toggle="pill" href="#plan_general">اطلاعات عمومی (قیمت و تنظیمات)</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" data-toggle="pill" href="#plan_fa">محتوای فارسی (ویژگی‌ها)</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" data-toggle="pill" href="#plan_en">محتوای انگلیسی</a>
                    </li>
                </ul>

                <div class="tab-content">
                    <!-- تب اطلاعات عمومی -->
                    <div class="tab-pane fade show active" id="plan_general">
                        <div class="row">
                            <input type="hidden" id="plan_index" value=""> <!-- برای تشخیص ویرایش یا افزودن -->
                            <div class="col-md-4 form-group">
                                <label>قیمت اصلی (تومان/دلار)</label>
                                <input type="number" class="form-control" id="plan_price" value="0">
                            </div>
                            <div class="col-md-4 form-group">
                                <label>قیمت با تخفیف (اختیاری)</label>
                                <input type="number" class="form-control" id="plan_discounted_price">
                            </div>
                            <div class="col-md-4 form-group">
                                <label>دوره پرداخت</label>
                                <select class="form-control" id="plan_billing_cycle">
                                    <option value="monthly">ماهانه</option>
                                    <option value="yearly">سالانه</option>
                                    <option value="one_time">یک‌بار پرداخت</option>
                                    <option value="project">پروژه‌ای</option>
                                </select>
                            </div>
                            <div class="col-md-4 form-group mt-4">
                                <div class="custom-control custom-switch">
                                    <input type="checkbox" class="custom-control-input" id="plan_is_contact_for_price">
                                    <label class="custom-control-label" for="plan_is_contact_for_price">تماس برای قیمت؟</label>
                                </div>
                            </div>
                            <div class="col-md-4 form-group mt-4">
                                <div class="custom-control custom-switch">
                                    <input type="checkbox" class="custom-control-input" id="plan_is_recommended">
                                    <label class="custom-control-label" for="plan_is_recommended">پلن پیشنهادی (ویژه)؟</label>
                                </div>
                            </div>
                            <div class="col-md-4 form-group mt-4">
                                <div class="custom-control custom-switch">
                                    <input type="checkbox" class="custom-control-input" id="plan_is_active" checked>
                                    <label class="custom-control-label" for="plan_is_active">فعال باشد؟</label>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- تب فارسی -->
                    <div class="tab-pane fade" id="plan_fa">
                        <div class="row">
                            <div class="col-md-6 form-group">
                                <label>عنوان پلن (فارسی) *</label>
                                <input type="text" class="form-control" id="plan_fa_title" placeholder="مثال: سئو پیشرفته">
                            </div>
                            <div class="col-md-6 form-group">
                                <label>متن دکمه (اختیاری)</label>
                                <input type="text" class="form-control" id="plan_fa_button_text" placeholder="مثال: شروع همکاری">
                            </div>
                            <div class="col-md-12 form-group">
                                <label>توضیح کوتاه</label>
                                <textarea class="form-control" id="plan_fa_description" rows="2"></textarea>
                            </div>
                        </div>
                        <hr>
                        <h6>ویژگی‌های پلن (فارسی)</h6>
                        <p class="small text-muted">برای امکانات مشترک، یک شناسه انگلیسی یکسان مانند page_count در همه پلن‌ها و زبان‌ها وارد کنید. عنوان ظاهری می‌تواند متفاوت باشد.</p>
                        <table class="table table-sm" id="features_fa_table">
                            <thead>
                            <tr>
                                <th>عنوان ویژگی (مثال: تولید محتوا)</th>
                                <th>مقدار (مثال: ۱۰ مقاله در ماه / یا تیک ✔️)</th>
                                <th>شناسه ثابت (اختیاری)</th>
                                <th width="50">حذف</th>
                            </tr>
                            </thead>
                            <tbody id="features_fa_tbody">
                            <!-- ردیف‌های ویژگی اینجا اضافه میشوند -->
                            </tbody>
                        </table>
                        <button type="button" class="btn btn-sm btn-outline-success" onclick="addFeatureRow('fa')">+ افزودن ویژگی فارسی</button>
                    </div>

                    <!-- تب انگلیسی -->
                    <div class="tab-pane fade" id="plan_en">
                        <!-- دقیقا مشابه فارسی با آیدی های en -->
                        <div class="row">
                            <div class="col-md-6 form-group">
                                <label>Plan Title (English) *</label>
                                <input type="text" class="form-control" id="plan_en_title" placeholder="e.g. Advanced SEO">
                            </div>
                            <div class="col-md-6 form-group">
                                <label>Button Text</label>
                                <input type="text" class="form-control" id="plan_en_button_text" placeholder="e.g. Get Started">
                            </div>
                            <div class="col-md-12 form-group">
                                <label>Short Description</label>
                                <textarea class="form-control" id="plan_en_description" rows="2"></textarea>
                            </div>
                        </div>
                        <hr>
                        <h6>Plan Features (English)</h6>
                        <p class="small text-muted">Use the same optional machine key (e.g. page_count) for the corresponding feature in every plan and language.</p>
                        <table class="table table-sm" id="features_en_table">
                            <thead>
                            <tr>
                                <th>Feature Name (e.g. Content Creation)</th>
                                <th>Value (e.g. 10 Posts/month)</th>
                                <th>Feature key (optional)</th>
                                <th width="50">Remove</th>
                            </tr>
                            </thead>
                            <tbody id="features_en_tbody">
                            </tbody>
                        </table>
                        <button type="button" class="btn btn-sm btn-outline-success" onclick="addFeatureRow('en')">+ Add Feature</button>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">انصراف</button>
                <button type="button" class="btn btn-primary" onclick="savePlanToTable()">تایید و افزودن به لیست</button>
            </div>
        </div>
    </div>
</div>