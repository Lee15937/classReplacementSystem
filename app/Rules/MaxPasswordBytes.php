<?php
/** @author Edison Wong Ka Wang (25WMR09826) - User & Enrollment Module */
namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class MaxPasswordBytes implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        // Bcrypt's limit is bytes, not Unicode characters.
        if (is_string($value) && strlen($value) > 72) {
            $fail('The password must not exceed 72 bytes. Accented characters and emoji may use more than one byte.');
        }
    }
}
