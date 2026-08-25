<?php

use Xplodman\FilamentApproval\Actions\RejectApprovalRequest;
use Xplodman\FilamentApproval\Enums\ApprovalStatusEnum;
use Xplodman\FilamentApproval\Enums\ApprovalTypeEnum;
use Xplodman\FilamentApproval\Models\ApprovalRequest;
use Xplodman\FilamentApproval\Tests\Fixtures\Post;
use Xplodman\FilamentApproval\Tests\Fixtures\User;

beforeEach(function () {
    $this->actingAs(User::create(['name' => 'Rejecter', 'email' => 'rj@example.com']));
});

it('rejects a pending request with a reason', function () {
    $approval = ApprovalRequest::create([
        'request_type' => ApprovalTypeEnum::EDIT,
        'requester_id' => 1,
        'approvable_type' => Post::class,
        'approvable_id' => 1,
        'attributes' => ['title' => 'New'],
        'status' => ApprovalStatusEnum::PENDING,
    ]);

    $result = app(RejectApprovalRequest::class)->handle($approval, 'Not needed');

    expect($result->status)->toBe(ApprovalStatusEnum::REJECTED)
        ->and($result->decided_reason)->toBe('Not needed')
        ->and($result->decided_by_id)->toBe(auth()->id());
});

it('refuses to reject a request that is not pending', function () {
    $approval = ApprovalRequest::create([
        'request_type' => ApprovalTypeEnum::EDIT,
        'requester_id' => 1,
        'approvable_type' => Post::class,
        'approvable_id' => 1,
        'attributes' => ['title' => 'New'],
        'status' => ApprovalStatusEnum::APPROVED,
    ]);

    app(RejectApprovalRequest::class)->handle($approval, 'Too late');
})->throws(RuntimeException::class, 'Only pending requests can be rejected.');
