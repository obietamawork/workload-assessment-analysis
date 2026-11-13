<?php

namespace App\Services\Import;

final readonly class SheetValidationResult
{
    /**
     * @param  list<ActivityRow>  $rows  Empty whenever there are errors.
     * @param  list<string>  $errors
     * @param  list<string>  $warnings
     */
    public function __construct(
        public array $rows,
        public array $errors,
        public array $warnings,
    ) {}

    public function isValid(): bool
    {
        return $this->errors === [];
    }
}
