<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class PasswordByteLimit implements ValidationRule
{
    public function __construct(private readonly bool $allowLegacy = false) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        // Bcrypt only uses the first 72 bytes of a password.
        if (!is_string($value) || strlen($value) <= 72) {
            return;
        }

        // Older versions accepted up to 32 characters, even if they took more than 72 bytes.
        if ($this->allowLegacy && mb_strlen($value, 'UTF-8') <= 32) {
            return;
        }

        $fail('Password must be at most 72 bytes. Some characters use more than one byte.');
    }
}
