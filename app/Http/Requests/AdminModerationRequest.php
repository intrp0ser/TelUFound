<?php

/** TelUFound - Admin moderation request validation. */

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AdminModerationRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'note' => ['nullable', 'string', 'max:2000'],
            'is_hidden' => ['nullable', 'boolean'],
            'status' => ['nullable', 'in:terbuka,ditangani,selesai'],
        ];
    }
}
