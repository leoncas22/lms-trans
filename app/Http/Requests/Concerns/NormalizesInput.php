<?php

namespace App\Http\Requests\Concerns;

use Illuminate\Support\Str;

/** Addresses are compared in lower case and codes in upper case, so they are stored that way. */
trait NormalizesInput
{
    private function lowercase(string ...$fields): void
    {
        $this->normalize($fields, Str::lower(...));
    }

    private function uppercase(string ...$fields): void
    {
        $this->normalize($fields, Str::upper(...));
    }

    /**
     * @param  array<string>  $fields
     */
    private function normalize(array $fields, callable $change): void
    {
        foreach ($fields as $field) {
            if (is_string($this->input($field))) {
                $this->merge([$field => $change($this->input($field))]);
            }
        }
    }

    /**
     * ASCII only: the database treats accented letters as equal, so another address could look like a match.
     *
     * @return list<string>
     */
    private function emailRules(): array
    {
        return ['string', 'ascii', 'email:rfc', 'max:254'];
    }
}
