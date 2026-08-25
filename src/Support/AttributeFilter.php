<?php

namespace Xplodman\FilamentApproval\Support;

use Illuminate\Database\Eloquent\Model;

/**
 * Filters a raw attribute payload down to what a model actually allows to be
 * mass-assigned, respecting both `$fillable` and `$guarded` (including
 * `$guarded = []`, which `getFillable()` alone reports as "nothing fillable").
 */
class AttributeFilter
{
    public static function forModel(Model $model, array $data): array
    {
        return array_filter(
            $data,
            fn (string $key): bool => $model->isFillable($key),
            ARRAY_FILTER_USE_KEY
        );
    }
}
