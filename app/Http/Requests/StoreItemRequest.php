<?php

/** TelUFound - New lost or found report validation. */

namespace App\Http\Requests;

use App\Enums\Category;
use App\Enums\ItemType;
use App\Services\Media\RedactionCoverage;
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
        $isFound = ($this->route('item')?->type->value ?? $this->input('type')) === ItemType::Found->value;

        return [
            'type' => ['required', Rule::enum(ItemType::class)],
            'category' => ['required', Rule::enum(Category::class)],
            'title' => ['required', 'string', 'min:4', 'max:150'],
            'description' => ['required', 'string', 'min:10', 'max:5000'],
            'primary_color' => ['nullable', 'string', 'max:60'],
            'location' => ['required', Rule::in(config('telufound.locations'))],
            'location_detail' => ['nullable', 'string', 'max:255'],
            'occurred_at' => ['required', 'date', 'before_or_equal:now'],
            'storage_location' => [Rule::excludeIf(! $isFound), 'required', 'string', 'max:2000'],
            'images' => ['required', 'array', 'min:1', 'max:'.config('telufound.media.max_files')],
            'images.*' => ['file', 'max:'.(int) (config('telufound.media.max_bytes') / 1024)],
            'redactions' => ['nullable', 'array', 'max:'.config('telufound.media.max_files')],
            'redactions.*' => ['array', 'max:'.config('telufound.media.max_redactions_per_image')],
            'redactions.*.*' => ['array:x,y,width,height'],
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
            if (is_array($decoded)) {
                $this->merge(['redactions' => $decoded]);
            }
        }
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'images.*' => __('Foto gagal diunggah. Pastikan ukuran maksimal 5 MB dan batas PHP upload_max_filesize minimal 6 MB.'),
            'redactions.array' => __('Data area sensor tidak valid. Periksa kembali foto.'),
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
        if ($validator->errors()->isNotEmpty() || $this->input('category') !== Category::IdentityCard->value) {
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

            [$width, $height] = $dimensions;
            if ($dimensions[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
                $orientation = @exif_read_data($image->getRealPath(), 'IFD0')['Orientation'] ?? 1;
                if (in_array($orientation, [5, 6, 7, 8], true)) {
                    [$width, $height] = [$height, $width];
                }
            }

            $covered = (new RedactionCoverage)->area($redactions[$index], $width, $height);
            if ($covered <= 0 || $covered < ($width * $height * $minimumFraction)) {
                $validator->errors()->add("redactions.{$index}", __('Area sensor harus berada di dalam foto dan menutup minimal :percent% area.', [
                    'percent' => (int) round($minimumFraction * 100),
                ]));
            }
        }
    }
}
