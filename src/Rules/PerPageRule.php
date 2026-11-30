<?php

namespace MenaEhab\InertiaToolkit\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

class PerPageRule implements ValidationRule
{
    /**
     * Run the validation rule.
     *
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $perPages = config('inertia-toolkit.per_page_options', [10, 25, 50, 100]);

        if (! in_array($value, $perPages)) {
            $fail(__('validation.in', ['attribute' => $attribute, 'values' => implode(', ', $perPages)]));
        }
    }
}
