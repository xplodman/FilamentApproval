<?php

use Xplodman\FilamentApproval\Support\AttributeFilter;
use Xplodman\FilamentApproval\Tests\Fixtures\GuardedPost;
use Xplodman\FilamentApproval\Tests\Fixtures\Post;

it('keeps only explicitly fillable attributes for a $fillable model', function () {
    $filtered = AttributeFilter::forModel(new Post, [
        'title' => 'Hello',
        'body' => 'World',
        'secret' => 'nope',
    ]);

    expect($filtered)->toBe(['title' => 'Hello', 'body' => 'World']);
});

it('keeps every attribute for a $guarded = [] model', function () {
    // This is the case that used to silently produce empty records: getFillable()
    // returns [] for a guarded=[] model, so filtering by it dropped everything.
    $filtered = AttributeFilter::forModel(new GuardedPost, [
        'title' => 'Hello',
        'body' => 'World',
    ]);

    expect($filtered)->toBe(['title' => 'Hello', 'body' => 'World']);
});
