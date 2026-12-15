<?php

/** TelUFound - Validates Telkom University email domains. */

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class CampusEmail implements ValidationRule
{
    /**
     * Run the validation rule.
     *
     * @param  Closure(string): void  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $email = strtolower(trim((string) $value));
        $domain = strrchr($email, '@');

        if ($domain === false || ! in_array(ltrim($domain, '@'), config('telufound.campus_domains'), true)) {
            $fail(__('Gunakan alamat email kampus Telkom University.'));
        }
    }
}
