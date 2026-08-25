<?php

use Xplodman\FilamentApproval\Support\ApprovalGate;
use Xplodman\FilamentApproval\Tests\Fixtures\User;

it('allows everyone when a permission key is not configured', function () {
    config()->set('filamentapproval.permissions.approve', null);

    expect(ApprovalGate::canApprove(new User))->toBeTrue();
});

it('denies a user missing the configured permission', function () {
    config()->set('filamentapproval.permissions.approve', 'approve_approval::request');

    expect(ApprovalGate::canApprove(new User))->toBeFalse();
});

it('allows a user granted the configured permission', function () {
    config()->set('filamentapproval.permissions.approve', 'approve_approval::request');

    $user = (new User)->allowAbility('approve_approval::request');

    expect(ApprovalGate::canApprove($user))->toBeTrue();
});

it('checks bypass and reject independently from approve', function () {
    config()->set('filamentapproval.permissions.approve', 'approve_approval::request');
    config()->set('filamentapproval.permissions.reject', null);
    config()->set('filamentapproval.permissions.bypass', 'bypass_approval::request');

    $user = new User;

    expect(ApprovalGate::canApprove($user))->toBeFalse()
        ->and(ApprovalGate::canReject($user))->toBeTrue()
        ->and(ApprovalGate::canBypass($user))->toBeFalse();
});
