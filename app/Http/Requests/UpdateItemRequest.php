<?php

/** TelUFound - Existing report update validation. */

namespace App\Http\Requests;

use App\Enums\Category;
use App\Models\Item;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateItemRequest extends StoreItemRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'images' => ['nullable', 'array', 'max:'.config('telufound.media.max_files')],
            'images.*' => ['file', 'max:'.(int) (config('telufound.media.max_bytes') / 1024)],
            'type' => ['prohibited'],
            'category' => ['required', Rule::enum(Category::class)],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            $this->validateIdentityCardRedactions($validator);

            if ($this->input('category') !== Category::IdentityCard->value) {
                return;
            }

            $item = $this->route('item');
            if (! $item instanceof Item || $item->category === Category::IdentityCard) {
                return;
            }

            if ($item->images->contains(fn ($image): bool => empty($image->redactions))) {
                $validator->errors()->add('category', __('Foto lama belum memiliki area sensor. Sistem tidak menyimpan versi asli, jadi kategori tidak dapat diubah menjadi Kartu Identitas.'));
            }
        }];
    }
}
