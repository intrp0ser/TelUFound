<?php

/** TelUFound - New lost or found report validation. */

namespace App\Http\Requests;

use App\Enums\Category;
use App\Enums\ItemType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreItemRequest extends FormRequest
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
            'type' => ['required', Rule::enum(ItemType::class)],
            'category' => ['required', Rule::enum(Category::class)],
            'title' => ['required', 'string', 'min:4', 'max:150'],
            'description' => ['required', 'string', 'min:10', 'max:5000'],
            'primary_color' => ['nullable', 'string', 'max:60'],
            'location' => ['required', Rule::in(config('telufound.locations'))],
            'location_detail' => ['nullable', 'string', 'max:255'],
            'occurred_at' => ['required', 'date', 'before_or_equal:now'],
            'storage_location' => [Rule::requiredIf($this->input('type') === ItemType::Found->value), 'nullable', 'string', 'max:2000'],
            'images' => ['required', 'array', 'min:1', 'max:'.config('telufound.media.max_files')],
            'images.*' => ['file', 'max:'.(int) (config('telufound.media.max_bytes') / 1024)],
            'redactions' => ['nullable', 'array', 'max:'.config('telufound.media.max_files')],
            'redactions.*' => ['array', 'max:'.config('telufound.media.max_redactions_per_image')],
            'redactions.*.*.x' => ['required', 'numeric', 'min:0'],
            'redactions.*.*.y' => ['required', 'numeric', 'min:0'],
            'redactions.*.*.width' => ['required', 'numeric', 'gt:0'],
            'redactions.*.*.height' => ['required', 'numeric', 'gt:0'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $rawRedactions = $this->input('redactions');

        if (is_string($rawRedactions) && $rawRedactions !== '') {
            $decoded = json_decode($rawRedactions, true);
            $this->merge(['redactions' => is_array($decoded) ? $decoded : []]);
        }
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'images.*' => __('Foto gagal diunggah. Pastikan ukuran maksimal 5 MB dan batas PHP upload_max_filesize minimal 6 MB.'),
            'redactions.max' => __('Terlalu banyak kelompok area sensor.'),
            'redactions.*.max' => __('Maksimal :max area sensor per foto.', [
                'max' => (int) config('telufound.media.max_redactions_per_image'),
            ]),
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            $this->validateIdentityCardRedactions($validator);
        }];
    }

    protected function validateIdentityCardRedactions(Validator $validator): void
    {
        if ($this->input('category') !== Category::IdentityCard->value) {
            return;
        }

        $images = $this->file('images', []);
        if (! is_array($images) || $images === []) {
            return;
        }

        $redactions = $this->input('redactions', []);
        if (! is_array($redactions)) {
            $redactions = [];
        }

        foreach (array_keys($images) as $index) {
            if (empty($redactions[$index])) {
                $validator->errors()->add('redactions', __('Setiap foto kartu identitas wajib memiliki minimal satu area sensor.'));

                return;
            }
        }

        $minimumFraction = (float) config('telufound.media.min_redaction_fraction', 0.02);

        foreach (array_keys($images) as $index) {
            $image = $images[$index];
            $dimensions = $image instanceof UploadedFile ? @getimagesize($image->getRealPath()) : false;

            if ($dimensions === false) {
                $validator->errors()->add("redactions.{$index}", __('Foto tidak dapat dibaca untuk memvalidasi area sensor.'));

                continue;
            }

            $boxes = $redactions[$index] ?? [];
            if (! is_array($boxes)) {
                $validator->errors()->add("redactions.{$index}", __('Area sensor tidak valid.'));

                continue;
            }

            [$width, $height] = $dimensions;
            $covered = 0.0;
            $valid = true;

            foreach ($boxes as $box) {
                if (! is_array($box)) {
                    $valid = false;
                    break;
                }

                $x = (float) ($box['x'] ?? 0);
                $y = (float) ($box['y'] ?? 0);
                $boxWidth = (float) ($box['width'] ?? 0);
                $boxHeight = (float) ($box['height'] ?? 0);

                if ($boxWidth <= 0 || $boxHeight <= 0 || $x < 0 || $y < 0 || $x + $boxWidth > $width || $y + $boxHeight > $height) {
                    $valid = false;
                    break;
                }

                $covered += $boxWidth * $boxHeight;
            }

            if (! $valid || $covered < ($width * $height * $minimumFraction)) {
                $validator->errors()->add("redactions.{$index}", __('Area sensor harus berada di dalam foto dan menutup minimal :percent% area.', [
                    'percent' => (int) round($minimumFraction * 100),
                ]));
            }
        }
    }
}
