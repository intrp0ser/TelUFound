<?php

/** TelUFound - Claim acceptance or rejection validation. */

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class DecideClaimRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->is_active === true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'accepted' => ['required', 'boolean'],
            'note' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
