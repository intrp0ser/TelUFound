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
            'email' => ['bail', 'required', 'string', 'max:120', new CampusEmail, 'email:rfc,dns', 'unique:users,email'],
            'instagram_username' => ['nullable', 'required_without:line_id', 'string', 'max:30', 'regex:/^[A-Za-z0-9._]+$/'],
            'line_id' => ['nullable', 'required_without:instagram_username', 'string', 'max:32', 'regex:/^[A-Za-z0-9._@-]+$/'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'instagram_username.required_without' => __('Isi minimal salah satu media sosial: Instagram atau Line.'),
            'line_id.required_without' => __('Isi minimal salah satu media sosial: Instagram atau Line.'),
        ];
    }

    protected function prepareForValidation(): void
    {
        $normalized = [];
        if (is_string($this->input('email'))) {
            $normalized['email'] = strtolower(trim($this->input('email')));
        }
        foreach (['instagram_username', 'line_id'] as $field) {
            $value = $this->input($field);
            if (is_string($value)) {
                $normalized[$field] = ltrim(trim($value), '@');
            }
        }

        $this->merge($normalized);
    }
}
