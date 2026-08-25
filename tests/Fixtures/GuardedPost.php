<?php

namespace Xplodman\FilamentApproval\Tests\Fixtures;

use Illuminate\Database\Eloquent\Model;

/**
 * A model using the `$guarded = []` (fully mass-assignable) convention,
 * the convention that exposed the fillable-filtering bug this refactor
 * fixes (see Support\AttributeFilter).
 */
class GuardedPost extends Model
{
    protected $table = 'posts';

    protected $guarded = [];

    protected $casts = [
        'published' => 'boolean',
        'published_at' => 'datetime',
    ];
}
