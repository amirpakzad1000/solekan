<?php



namespace Studiobarg\Service\Http\Requests;



use Illuminate\Foundation\Http\FormRequest;

use Illuminate\Validation\Rule;
use Studiobarg\Service\Presentation\Support\ServiceSectionPresentation;

use Studiobarg\Service\Domain\ValueObjects\ServiceStatus;
use Studiobarg\Service\Presentation\Http\Requests\Concerns\ServiceFormRequestTrait;



class UpdateServiceRequest extends FormRequest

{
    use ServiceFormRequestTrait;

    public function authorize(): bool

    {

        $service = $this->route('service');
        $serviceModel = $service instanceof \Studiobarg\Service\Infrastructure\Models\ServiceModel
            ? $service
            : (\Studiobarg\Service\Infrastructure\Models\ServiceModel::find($service) ?? new \Studiobarg\Service\Infrastructure\Models\ServiceModel());

        return $this->user()?->can('update', $serviceModel) ?? false;

    }





    /**

     * آماده‌سازی داده‌ها قبل از اعتبارسنجی

     */

    protected function prepareForValidation(): void

    {

        $this->prepareServiceInputs();

    }



    public function rules(): array

    {

        $service = $this->route('service');



        // ۱. ریختن قوانین اولیه در متغیر $rules

        $rules = [

            // ─── Core ─────────────────────────────────────────

            'category_id' => ['required', 'exists:categories,id'],

            'status' => ['nullable', 'in:published,draft'],



            // ─── Translations (معماری جدید) ───────────────────

            'translations' => ['required', 'array'],

            'translations.*.title' => ['required', 'string', 'max:255'],

            'translations.*.slug' => ['nullable', 'string', 'max:255', 'regex:/^[\p{L}\p{N}]+(?:-[\p{L}\p{N}]+)*$/u'],

            'translations.*.short_description' => ['nullable', 'string', 'max:255'],

            'translations.*.description' => ['required', 'string'],



            // ─── Media ────────────────────────────────────────

            'icon'              => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,svg', 'max:5120'],

            'icon_id'           => ['nullable', 'string'],

            'featured_image'    => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],

            'featured_image_id' => ['nullable', 'string'],

            'banner'            => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],

            'banner_id'         => ['nullable', 'string'],

            'demo_video'        => ['nullable', 'file', 'mimes:mp4,webm,mov,quicktime', 'max:102400'],

            'gallery'        => ['nullable', 'array'],

            'gallery.*'      => ['file', 'mimes:jpg,jpeg,png,webp,mp4,pdf', 'max:10240'],

            'gallery_ids'    => ['nullable', 'array'],

            'gallery_ids.*'  => ['string'],



            // ─── SEO (معماری جدید چند زبانه) ───────────

            'seo' => ['nullable', 'array'],

            'seo.fa.meta_title' => ['nullable', 'string', 'max:60'],

            'seo.fa.meta_description' => ['nullable', 'string', 'max:160'],

            'seo.fa.slug' => ['nullable', 'string', 'max:255', 'regex:/^[\p{L}\p{N}]+(?:-[\p{L}\p{N}]+)*$/u'],

            'seo.fa.canonical' => ['nullable', 'url'],

            'seo.fa.robots' => ['nullable', 'string', 'max:50'],

            'seo.fa.meta_keywords' => ['nullable'],



            'seo.en.meta_title' => ['nullable', 'string', 'max:60'],

            'seo.en.meta_description' => ['nullable', 'string', 'max:160'],

            'seo.en.slug' => ['nullable', 'string', 'max:255', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/i'],

            'seo.en.canonical' => ['nullable', 'url'],

            'seo.en.robots' => ['nullable', 'string', 'max:50'],

            'seo.en.meta_keywords' => ['nullable'],



            'seo.fa.schema_type' => ['nullable', 'string'],

            'seo.fa.og' => ['nullable', 'array'],

            'seo.fa.twitter' => ['nullable', 'array'],

            'seo.fa.structured_data' => ['nullable', 'array'],

            'seo.fa.sitemap_priority' => ['nullable', 'numeric', 'between:0,1'],

            'seo.fa.sitemap_changefreq' => ['nullable', 'string'],



            // ─── Plans ───────────────────────────────────

            'plans' => ['nullable', 'array'],

            'plans.*.price' => ['required', 'numeric'],

            'plans.*.billing_cycle' => ['nullable', 'string'],

            'plans.*.translations.*.title' => ['required', 'string'],

            'plans.*.translations.*.features' => ['nullable', 'array'],

        ];

        $rules = array_merge($rules, $this->heroValidationRules(), $this->planJsonValidationRules());
        $currentService = $this->route('service') ?? $this->route('id');
        $currentServiceId = $currentService instanceof \Studiobarg\Service\Infrastructure\Models\ServiceModel
            ? (string) $currentService->id : (string) $currentService;
        $rules['plans.*.id'] = ['nullable', 'integer', 'min:1', 'distinct', Rule::exists('service_plans', 'id')->where('service_id', $currentServiceId)];
        // Legacy browser forms omit stable plan IDs. Reject rather than recreate plans silently.
        $rules['service_plans_version'] = ['required_with:service_plans_json', Rule::in(['2'])];



        /***************************** SECTION RULE **********************************/

        // ۲. اضافه کردن قوانین سکشن به همان آرایه $rules

        $rules = array_merge($rules, $this->sectionEditorValidationRules());
        $rules['sections'] = ['nullable', 'array'];
        $rules['sections_revision'] = ['required_with:sections_editor_count', 'nullable', 'string', 'size:64', 'regex:/^[a-f0-9]{64}$/'];

        $sectionServiceId = $service instanceof \Studiobarg\Service\Infrastructure\Models\ServiceModel ? (string) $service->id : (string) $service;
        $rules['sections.*.id'] = ['nullable', 'string', 'distinct', Rule::exists('service_sections', 'id')->where('service_id', $sectionServiceId)];

        $rules = array_merge($rules, \Studiobarg\Service\Presentation\Http\Requests\Concerns\ServiceSectionRules::full());

        return $rules;

    }



    public function messages(): array

    {

        return [

            'price.numeric' => 'قیمت باید عددی باشد.',



            'category_id.required' => 'انتخاب دسته‌بندی الزامی است.',

            'category_id.exists' => 'دسته‌بندی انتخاب‌شده معتبر نیست.',



            'translations.*.slug.regex' => 'فرمت نامک معتبر نیست (فقط حروف انگلیسی، اعداد و خط تیره).',

            'seo.fa.slug.regex' => 'فرمت نامک فارسی در سئو معتبر نیست.',

            'seo.en.slug.regex' => 'فرمت نامک انگلیسی در سئو معتبر نیست.',



            'gallery.max' => 'حداکثر ۲۰ فایل برای گالری می‌توانید بارگذاری کنید.',

            'documents.max' => 'حداکثر ۱۰ فایل برای مستندات می‌توانید بارگذاری کنید.',



            'seo.meta_title_fa.max' => 'حداکثر طول Meta Title فارسی ۶۰ کاراکتر است.',

            'seo.meta_title_en.max' => 'حداکثر طول Meta Title انگلیسی ۶۰ کاراکتر است.',

            'seo.meta_description_fa.max' => 'حداکثر طول Meta Description فارسی ۱۶۰ کاراکتر است.',

            'seo.meta_description_en.max' => 'حداکثر طول Meta Description انگلیسی ۱۶۰ کاراکتر است.',

        ];

    }



    public function attributes(): array

    {

        return [

            'translations.fa.title' => 'عنوان فارسی',

            'translations.fa.slug' => 'نامک فارسی',

            'translations.fa.short_description' => 'توضیحات کوتاه فارسی',

            'translations.fa.description' => 'توضیحات فارسی',



            'translations.en.title' => 'عنوان انگلیسی',

            'translations.en.slug' => 'نامک انگلیسی',

            'translations.en.short_description' => 'توضیحات کوتاه انگلیسی',

            'translations.en.description' => 'توضیحات انگلیسی',



            'price' => 'قیمت',

            'category_id' => 'دسته‌بندی',

            'status' => 'وضعیت',



            'image' => 'تصویر شاخص',

            'gallery' => 'فایل‌های گالری',

            'documents' => 'فایل‌های مستندات',



            'seo.meta_title_fa' => 'Meta Title فارسی',

            'seo.meta_title_en' => 'Meta Title انگلیسی',

            'seo.meta_description_fa' => 'Meta Description فارسی',

            'seo.meta_description_en' => 'Meta Description انگلیسی',

            'seo.meta_keywords_fa' => 'Meta Keywords فارسی',

            'seo.meta_keywords_en' => 'Meta Keywords انگلیسی',

            'seo.slug_fa' => 'Slug فارسی',

            'seo.slug_en' => 'Slug انگلیسی',

            'seo.canonical_fa' => 'Canonical فارسی',

            'seo.canonical_en' => 'Canonical انگلیسی',

        ];

    }

}

