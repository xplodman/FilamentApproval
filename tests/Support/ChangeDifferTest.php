<?php

use Xplodman\FilamentApproval\Support\ChangeDiffer;

it('does not flag a change when a scalar is only string-vs-int', function () {
    $differ = new ChangeDiffer(['views' => 'integer']);

    expect($differ->hasChanges(['views' => 5], ['views' => '5']))->toBeFalse();
});

it('does not flag a change when a boolean is only bool-vs-string-vs-int', function () {
    $differ = new ChangeDiffer(['published' => 'boolean']);

    expect($differ->hasChanges(['published' => true], ['published' => '1']))->toBeFalse();
    expect($differ->hasChanges(['published' => false], ['published' => 0]))->toBeFalse();
});

it('flags a real scalar change', function () {
    $differ = new ChangeDiffer;

    expect($differ->hasChanges(['title' => 'A'], ['title' => 'B']))->toBeTrue();
});

it('ignores id/created_at/updated_at noise', function () {
    $differ = new ChangeDiffer;

    $changes = $differ->diff(
        ['id' => 1, 'created_at' => 'x', 'updated_at' => 'y', 'title' => 'Same'],
        ['id' => 2, 'created_at' => 'z', 'updated_at' => 'w', 'title' => 'Same'],
    );

    expect($changes)->toBe([]);
});

it('treats differently-ordered equal arrays as unchanged', function () {
    $differ = new ChangeDiffer;

    expect($differ->hasChanges(['tags' => ['a', 'b']], ['tags' => ['b', 'a']]))->toBeFalse();
});

it('normalizes datetime strings for comparison regardless of format', function () {
    $differ = new ChangeDiffer(['published_at' => 'datetime']);

    expect($differ->hasChanges(
        ['published_at' => '2024-01-01 00:00:00'],
        ['published_at' => '2024-01-01T00:00:00+00:00'],
    ))->toBeFalse();
});

it('reports a diff payload with from/to for changed keys only', function () {
    $differ = new ChangeDiffer;

    $changes = $differ->diff(['title' => 'A', 'body' => 'Same'], ['title' => 'B', 'body' => 'Same']);

    expect($changes)->toBe(['title' => ['from' => 'A', 'to' => 'B']]);
});
