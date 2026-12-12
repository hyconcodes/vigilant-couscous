<?php

namespace App\Rules;

use App\Actions\Auth\GenerateUsername;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class NotReservedUsername implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (GenerateUsername::isReserved((string) $value)) {
            $fail('That username is reserved. Please choose another one.');
        }
    }
}
