<?php

namespace App\Support\Audit;

use Illuminate\Database\Eloquent\Model;

/** The difference a save is about to make, as an audit entry stores it. Call it before saving. */
final class FieldChanges
{
    /**
     * @param  list<string>  $fields
     * @return array<string, array{before: mixed, after: mixed}>
     */
    public static function of(Model $model, array $fields): array
    {
        $changes = [];

        foreach ($fields as $field) {
            if ($model->isDirty($field)) {
                $changes[$field] = ['before' => $model->getRawOriginal($field), 'after' => $model->getAttributes()[$field]];
            }
        }

        return $changes;
    }
}
