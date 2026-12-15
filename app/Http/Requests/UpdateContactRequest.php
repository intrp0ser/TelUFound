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
            'phone' => ['nullable', 'string', 'max:32', 'regex:/^[0-9+() .-]+$/'],
            'instagram_username' => ['nullable', 'string', 'max:30', 'regex:/^[A-Za-z0-9._]+$/'],
            'line_id' => ['nullable', 'string', 'max:32', 'regex:/^[A-Za-z0-9._@-]+$/'],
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
