<?php

/** TelUFound - Registration request validation. */

namespace App\Http\Requests;

use App\Rules\CampusEmail;
use Illuminate\Foundation\Http\FormRequest;

class RegisterRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:3', 'max:100'],
            'email' => ['bail', 'required', 'string', 'max:120', 'email:rfc,dns', new CampusEmail, 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:32', 'regex:/^[0-9+() .-]+$/'],
            'instagram_username' => ['nullable', 'string', 'max:30', 'regex:/^[A-Za-z0-9._]+$/'],
            'line_id' => ['nullable', 'string', 'max:32', 'regex:/^[A-Za-z0-9._@-]+$/'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $normalized = [];
        foreach (['instagram_username', 'line_id'] as $field) {
            $value = $this->input($field);
            if (is_string($value)) {
                $normalized[$field] = ltrim(trim($value), '@');
            }
        }

        $this->merge($normalized);
    }
}
