<?php

use Xplodman\FilamentApproval\Actions\SubmitApprovalRequest;
use Xplodman\FilamentApproval\Enums\ApprovalStatusEnum;
use Xplodman\FilamentApproval\Enums\ApprovalTypeEnum;
use Xplodman\FilamentApproval\Models\ApprovalRequest;
use Xplodman\FilamentApproval\Tests\Fixtures\Post;
use Xplodman\FilamentApproval\Tests\Fixtures\User;

it('creates a pending approval request carrying the given payload', function () {
    $user = User::create(['name' => 'Requester', 'email' => 'r@example.com']);
    $this->actingAs($user);

    $record = app(SubmitApprovalRequest::class)->handle(
        type: ApprovalTypeEnum::CREATE,
        approvableType: Post::class,
        approvableId: null,
        attributes: ['title' => 'Hello'],
        originalData: [],
        resourceClass: null,
    );

    expect($record)->toBeInstanceOf(ApprovalRequest::class)
        ->and($record->status)->toBe(ApprovalStatusEnum::PENDING)
        ->and($record->request_type)->toBe(ApprovalTypeEnum::CREATE)
        ->and($record->requester_id)->toBe($user->id)
        ->and($record->attributes)->toBe(['title' => 'Hello']);
});
