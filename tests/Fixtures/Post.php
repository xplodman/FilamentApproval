<?php

namespace Xplodman\FilamentApproval\Tests\Fixtures;

use Illuminate\Database\Eloquent\Model;

/**
 * A model using the explicit-$fillable convention.
 */
class Post extends Model
{
    protected $table = 'posts';

    protected $fillable = ['title', 'body', 'published', 'published_at'];

    protected $casts = [
        'published' => 'boolean',
        'published_at' => 'datetime',
    ];
}
