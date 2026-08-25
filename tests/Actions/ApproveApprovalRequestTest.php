<?php

use Xplodman\FilamentApproval\Actions\ApproveApprovalRequest;
use Xplodman\FilamentApproval\Enums\ApprovalStatusEnum;
use Xplodman\FilamentApproval\Enums\ApprovalTypeEnum;
use Xplodman\FilamentApproval\Models\ApprovalRequest;
use Xplodman\FilamentApproval\Tests\Fixtures\GuardedPost;
use Xplodman\FilamentApproval\Tests\Fixtures\Post;
use Xplodman\FilamentApproval\Tests\Fixtures\User;

beforeEach(function () {
    $this->actingAs(User::create(['name' => 'Approver', 'email' => 'a@example.com']));
});

it('creates the real record on approving a create request', function () {
    $approval = ApprovalRequest::create([
        'request_type' => ApprovalTypeEnum::CREATE,
        'requester_id' => 1,
        'approvable_type' => Post::class,
        'attributes' => ['title' => 'Draft', 'body' => 'Body'],
        'status' => ApprovalStatusEnum::PENDING,
    ]);

    $result = app(ApproveApprovalRequest::class)->handle($approval, []);

    expect($result->status)->toBe(ApprovalStatusEnum::APPROVED)
        ->and($result->approvable_id)->not->toBeNull();

    $post = Post::find($result->approvable_id);
    expect($post->title)->toBe('Draft')
        ->and($post->body)->toBe('Body');
});

it('does not silently create an empty record for a $guarded=[] model (regression)', function () {
    $approval = ApprovalRequest::create([
        'request_type' => ApprovalTypeEnum::CREATE,
        'requester_id' => 1,
        'approvable_type' => GuardedPost::class,
        'attributes' => ['title' => 'Draft', 'body' => 'Body'],
        'status' => ApprovalStatusEnum::PENDING,
    ]);

    $result = app(ApproveApprovalRequest::class)->handle($approval, []);

    $post = GuardedPost::find($result->approvable_id);
    expect($post->title)->toBe('Draft')
        ->and($post->body)->toBe('Body');
});

it('updates the real record on approving an edit request', function () {
    $post = Post::create(['title' => 'Old', 'body' => 'Body']);

    $approval = ApprovalRequest::create([
        'request_type' => ApprovalTypeEnum::EDIT,
        'requester_id' => 1,
        'approvable_type' => Post::class,
        'approvable_id' => $post->id,
        'attributes' => ['title' => 'New'],
        'original_data' => $post->getAttributes(),
        'status' => ApprovalStatusEnum::PENDING,
    ]);

    app(ApproveApprovalRequest::class)->handle($approval, ['title' => 'New']);

    expect($post->fresh()->title)->toBe('New');
});

it('deletes the real record on approving a delete request', function () {
    $post = Post::create(['title' => 'Bye', 'body' => 'Body']);

    $approval = ApprovalRequest::create([
        'request_type' => ApprovalTypeEnum::DELETE,
        'requester_id' => 1,
        'approvable_type' => Post::class,
        'approvable_id' => $post->id,
        'original_data' => $post->getAttributes(),
        'status' => ApprovalStatusEnum::PENDING,
    ]);

    app(ApproveApprovalRequest::class)->handle($approval, []);

    expect(Post::find($post->id))->toBeNull();
});

it('marks the request approved with a decider and timestamp', function () {
    $post = Post::create(['title' => 'Old', 'body' => 'Body']);

    $approval = ApprovalRequest::create([
        'request_type' => ApprovalTypeEnum::EDIT,
        'requester_id' => 1,
        'approvable_type' => Post::class,
        'approvable_id' => $post->id,
        'attributes' => ['title' => 'New'],
        'status' => ApprovalStatusEnum::PENDING,
    ]);

    $result = app(ApproveApprovalRequest::class)->handle($approval, ['title' => 'New']);

    expect($result->status)->toBe(ApprovalStatusEnum::APPROVED)
        ->and($result->decided_by_id)->toBe(auth()->id())
        ->and($result->decided_at)->not->toBeNull();
});
