<?php

use Xplodman\FilamentApproval\Enums\ApprovalStatusEnum;
use Xplodman\FilamentApproval\Enums\ApprovalTypeEnum;
use Xplodman\FilamentApproval\Models\ApprovalRequest;
use Xplodman\FilamentApproval\Services\ApprovableResolver;
use Xplodman\FilamentApproval\Tests\Fixtures\Post;

it('builds a transient model filled with attributes for a create request', function () {
    $approval = ApprovalRequest::create([
        'request_type' => ApprovalTypeEnum::CREATE,
        'requester_id' => 1,
        'approvable_type' => Post::class,
        'attributes' => ['title' => 'Draft'],
        'status' => ApprovalStatusEnum::PENDING,
    ]);

    $instance = (new ApprovableResolver($approval))->modelInstance();

    expect($instance)->toBeInstanceOf(Post::class)
        ->and($instance->exists)->toBeFalse()
        ->and($instance->title)->toBe('Draft');
});

it('resolves the persisted model for an edit request when it exists', function () {
    $post = Post::create(['title' => 'Original', 'body' => 'Body']);

    $approval = ApprovalRequest::create([
        'request_type' => ApprovalTypeEnum::EDIT,
        'requester_id' => 1,
        'approvable_type' => Post::class,
        'approvable_id' => $post->id,
        'attributes' => ['title' => 'Proposed'],
        'status' => ApprovalStatusEnum::PENDING,
    ]);

    $instance = (new ApprovableResolver($approval))->modelInstance();

    expect($instance->is($post))->toBeTrue();
});

it('falls back to original_data for a delete request when the record is gone', function () {
    $approval = ApprovalRequest::create([
        'request_type' => ApprovalTypeEnum::DELETE,
        'requester_id' => 1,
        'approvable_type' => Post::class,
        'approvable_id' => 9999,
        'original_data' => ['title' => 'Gone'],
        'status' => ApprovalStatusEnum::PENDING,
    ]);

    $instance = (new ApprovableResolver($approval))->modelInstance();

    expect($instance->exists)->toBeFalse()
        ->and($instance->title)->toBe('Gone');
});

it('prefers an explicit resource_class over auto-discovery', function () {
    $approval = ApprovalRequest::create([
        'request_type' => ApprovalTypeEnum::CREATE,
        'requester_id' => 1,
        'approvable_type' => Post::class,
        'attributes' => [],
        'resource_class' => 'App\Filament\Resources\PostResource',
        'status' => ApprovalStatusEnum::PENDING,
    ]);

    expect((new ApprovableResolver($approval))->resourceClass())->toBe('App\Filament\Resources\PostResource');
});
