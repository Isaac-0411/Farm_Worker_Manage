<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UpdateWorkerRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        $name = $this->input('name');
        $role = $this->input('role');
        $email = $this->input('email');
        $phone = $this->input('phone');

        $this->merge([
            'name' => is_string($name) ? Str::squish($name) : $name,
            'role' => is_string($role) ? Str::squish($role) : $role,
            'email' => is_string($email) ? Str::lower(trim($email)) : $email,
            'phone' => is_string($phone) ? trim($phone) : $phone,
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['bail', 'required', 'string', 'max:255'],
            'role' => ['bail', 'required', 'string', 'max:100'],
            'email' => [
                'bail',
                'nullable',
                'string',
                'email',
                'max:255',
                Rule::unique('workers', 'email')->ignore($this->route('worker')),
            ],
            'phone' => ['bail', 'required', 'string', 'max:30', 'regex:/^\+?[0-9\s().-]*[0-9][0-9\s().-]*(?:\s*(?:x|ext\.?|#)\s*[0-9]+)?$/i'],
            'is_active' => ['required', 'boolean'],
        ];
    }

    /**
     * Get the validation messages that apply to the request.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'phone.regex' => 'Enter a phone number using digits, spaces, +, parentheses, or hyphens, with an optional extension.',
        ];
    }
}
