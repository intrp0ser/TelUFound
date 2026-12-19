<?php

/** TelUFound - Validates social contact handles editable from the dashboard. */

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateContactRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->is_active === true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'instagram_username' => ['nullable', 'required_without:line_id', 'string', 'max:30', 'regex:/^[A-Za-z0-9._]+$/'],
            'line_id' => ['nullable', 'required_without:instagram_username', 'string', 'max:32', 'regex:/^[A-Za-z0-9._@-]+$/'],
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
        foreach (['instagram_username', 'line_id'] as $field) {
            $value = $this->input($field);
            if (is_string($value)) {
                $normalized[$field] = ltrim(trim($value), '@');
            }
        }

        $this->merge($normalized);
    }
}
