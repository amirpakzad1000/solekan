<?php

declare(strict_types=1);

namespace Studiobarg\User\Presentation\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Send OTP For Register Request
 * 
 * Validates mobile and name for registration OTP sending
 */
class SendOtpForRegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $rules = [
            'mobile' => ['required', 'string', 'regex:/^09\d{9}$/'],
            'email' => ['nullable', 'email', 'max:255'],
            'user_type' => ['sometimes', 'nullable', 'in:independent,agency'],
            'name' => ['required', 'string', 'min:2', 'max:255'],
        ];

        // City and neighborhood are required when user_type is set
        if ($this->filled('user_type')) {
            $rules['city_id'] = ['required', 'string'];
            $rules['neighborhood_id'] = ['required', 'string'];
        }
        
        // Additional validation for agency type
        if ($this->input('user_type') === 'agency') {
            $rules['agency_contact_phone'] = ['required', 'string', 'regex:/^0\d{10}$/'];
            $rules['business_name'] = ['required', 'string', 'min:2', 'max:255'];
            $rules['email'] = ['required', 'email', 'max:255']; // Email required for agency
        }
        
        return $rules;
    }

    public function messages(): array
    {
        return [
            'mobile.required' => 'شماره موبایل الزامی است.',
            'mobile.regex' => 'فرمت شماره موبایل صحیح نیست. (مثال: 09123456789)',
            'name.required' => 'نام و نام خانوادگی الزامی است.',
            'name.min' => 'نام باید حداقل 2 کاراکتر باشد.',
            'name.max' => 'نام نمی‌تواند بیشتر از 255 کاراکتر باشد.',
            'first_name.required' => 'نام الزامی است.',
            'first_name.min' => 'نام باید حداقل 2 کاراکتر باشد.',
            'first_name.max' => 'نام نمی‌تواند بیشتر از 50 کاراکتر باشد.',
            'last_name.required' => 'نام خانوادگی الزامی است.',
            'last_name.min' => 'نام خانوادگی باید حداقل 2 کاراکتر باشد.',
            'last_name.max' => 'نام خانوادگی نمی‌تواند بیشتر از 50 کاراکتر باشد.',
            'email.email' => 'فرمت ایمیل صحیح نیست.',
            'email.required' => 'ایمیل برای ثبت نام آژانس الزامی است.',
            'user_type.required' => 'نوع حساب کاربری الزامی است.',
            'user_type.in' => 'نوع حساب کاربری نامعتبر است.',
            'city_id.required' => 'انتخاب شهر الزامی است.',
            'neighborhood_id.required' => 'انتخاب محله الزامی است.',
            'agency_contact_phone.required' => 'تلفن تماس آژانس الزامی است.',
            'agency_contact_phone.regex' => 'فرمت تلفن تماس صحیح نیست.',
            'business_name.required' => 'نام آژانس الزامی است.',
            'business_name.min' => 'نام آژانس باید حداقل 2 کاراکتر باشد.',
            'business_name.max' => 'نام آژانس نمی‌تواند بیشتر از 255 کاراکتر باشد.',
        ];
    }
    
    /**
     * Prepare the data for validation.
     * Combine first_name and last_name into name if name is not provided.
     */
    protected function prepareForValidation(): void
    {
        if (!$this->has('name') && $this->has('first_name') && $this->has('last_name')) {
            $this->merge([
                'name' => trim($this->input('first_name') . ' ' . $this->input('last_name'))
            ]);
        }
    }
}

