<?php

namespace Studiobarg\RolePermission\Presentation\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Studiobarg\RolePermission\Application\Rules\RoleValidationRules;

class RoleUpdateRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return auth()->check();
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    protected function prepareForValidation(): void
    {
        $permissions = $this->input('permissions');
        if (is_array($permissions) && !array_is_list($permissions)) {
            $this->merge(['permissions' => array_keys($permissions)]);
        }
    }

    public function rules(): array
    {
        $roleId = (string) $this->route('role_permission');
        
        return RoleValidationRules::update($roleId);
    }
}

