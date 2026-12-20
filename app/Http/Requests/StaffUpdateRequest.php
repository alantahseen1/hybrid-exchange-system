<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StaffUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'full_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($this->route('staff'))],
            'role_id' => ['required', 'integer', Rule::exists('roles', 'id')->whereIn('name', ['Employee', 'Office Owner'])],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ];
    }

    /**
     * @return array<int, \Closure(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $staff = $this->route('staff');

                if ($staff->is(Auth::guard('web')->user())) {
                    if ($this->input('status') === 'inactive') {
                        $validator->errors()->add('status', __('You cannot deactivate your own account.'));
                    }

                    if ((int) $this->input('role_id') !== (int) $staff->role_id) {
                        $validator->errors()->add('role_id', __('You cannot change your own role.'));
                    }
                }
            },
        ];
    }
}
