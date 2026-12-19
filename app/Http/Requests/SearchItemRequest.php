<?php

namespace App\Http\Requests;

use App\Enums\Category;
use App\Enums\ItemStatus;
use App\Enums\ItemType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SearchItemRequest extends FormRequest
{
    protected $redirectRoute = 'items.index';

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', Rule::enum(Category::class)],
            'location' => ['nullable', 'string', Rule::in(config('telufound.locations'))],
            'type' => ['nullable', Rule::enum(ItemType::class)],
            'status' => ['nullable', Rule::enum(ItemStatus::class)],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'until' => ['nullable', 'date_format:Y-m-d', Rule::when($this->filled('from'), 'after_or_equal:from')],
            'sort' => ['nullable', 'in:terbaru,terlama,judul'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'until.after_or_equal' => __('Tanggal akhir tidak boleh mendahului tanggal awal.'),
        ];
    }
}
