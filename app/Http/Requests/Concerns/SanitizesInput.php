<?php

declare(strict_types = 1);

namespace App\Http\Requests\Concerns;

trait SanitizesInput
{
    public function validated($key = null, $default = null): mixed
    {
        $validated = parent::validated($key, $default);

        return is_array($validated) ? $this->sanitizeArray($validated) : $this->sanitizeValue($validated);
    }

    protected function sanitizeArray(array $data): array
    {
        foreach ($data as $field => $value) {
            if (in_array($field, $this->unsanitizedFields(), true)) {
                continue;
            }

            $data[$field] = $this->sanitizeValue($value);
        }

        return $data;
    }

    protected function sanitizeValue(mixed $value): mixed
    {
        return is_string($value) ? trim(strip_tags($value)) : $value;
    }

    protected function unsanitizedFields(): array
    {
        return ['password'];
    }
}
