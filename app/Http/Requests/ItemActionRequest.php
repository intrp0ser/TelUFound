<?php

/** TelUFound - Owner lifecycle-action validation. */

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ItemActionRequest extends FormRequest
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
            'action' => ['required', 'in:tutup,selesai'],
        ];
    }
}
